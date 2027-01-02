<?php

namespace App\Support;

use App\Enums\StorefrontSectionType;
use App\Models\StorefrontSection;
use Illuminate\Support\Carbon;
use Lunar\Models\Collection;
use Lunar\Models\Product;

/**
 * Ana sayfa ve koleksiyon hub'ları için vitrin bölümlerini yükleyen servis.
 *
 * Aktif ve sıralı StorefrontSection kayıtlarını, ilişkili ürün/koleksiyon
 * verileriyle birlikte derler ve Blade bileşenlerinin direkt tüketeceği
 * dizisel çıktı üretir.
 */
class StorefrontSectionLoader
{
    /**
     * Ana sayfa bölümlerini döner.
     *
     * @return array<int, array{
     *     type: string,
     *     title: string|null,
     *     subtitle: string|null,
     *     cta_label: string|null,
     *     cta_url: string|null,
     *     ends_at: string|null,
     *     config: array,
     *     items: list<array>,
     *     products: list<array>,
     * }>
     */
    public static function forHome(): array
    {
        return StorefrontSection::query()
            ->forHome()
            ->active()
            ->ordered()
            ->with([
                'collection',
                'items.product.media',
                'items.product.variants.prices.currency',
                'items.product.urls',
                'items.product.tags',
                'items.linkedCollection.media',
                'items.linkedCollection.urls',
            ])
            ->get()
            ->map(fn (StorefrontSection $section): array => static::serialize($section))
            ->values()
            ->all();
    }

    /**
     * Belirli bir koleksiyona ait hub bölümlerini döner.
     *
     * @return array<int, array{
     *     type: string,
     *     title: string|null,
     *     subtitle: string|null,
     *     cta_label: string|null,
     *     cta_url: string|null,
     *     ends_at: string|null,
     *     config: array,
     *     items: list<array>,
     *     products: list<array>,
     * }>
     */
    public static function forCollection(int $collectionId): array
    {
        return StorefrontSection::query()
            ->forCollection($collectionId)
            ->active()
            ->ordered()
            ->with([
                'collection',
                'items.product.media',
                'items.product.variants.prices.currency',
                'items.product.urls',
                'items.product.tags',
                'items.linkedCollection.media',
                'items.linkedCollection.urls',
            ])
            ->get()
            ->map(fn (StorefrontSection $section): array => static::serialize($section))
            ->values()
            ->all();
    }

    protected static function serialize(StorefrontSection $section): array
    {
        $data = $section->toStorefrontArray();

        $items = $section->items
            ->filter(fn ($item) => $item->is_active)
            ->sortBy('sort_order')
            ->map(fn ($item): array => $item->toStorefrontArray())
            ->values()
            ->all();

        $products = [];
        if ($data['type'] === StorefrontSectionType::ProductCarousel->value) {
            $products = static::resolveCarouselProducts($section);
        }

        return [
            'type' => $data['type'],
            'title' => $data['title'],
            'subtitle' => $data['subtitle'],
            'cta_label' => $data['cta_label'],
            'cta_url' => $data['cta_url'],
            'ends_at' => $section->ends_at?->toIso8601String(),
            'config' => $data['config'],
            'items' => $items,
            'products' => $products,
        ];
    }

    /**
     * ProductCarousel bölümü için config['source'] / config['limit'] bazlı
     * yayınlanmış ürünleri çözer ve fiyat, değerlendirme ve şeritleri zenginleştirir.
     *
     * @return list<array>
     */
    protected static function resolveCarouselProducts(StorefrontSection $section): array
    {
        $config = $section->config ?? [];
        // config['source'] boşsa ve collection_id doluysa varsayılan 'collection' kullan;
        // aksi halde 'manual' (geriye dönük uyumluluk).
        $source = $config['source'] ?? ($section->collection_id ? 'collection' : 'manual');
        $limit = max(1, (int) ($config['limit'] ?? 12));

        $products = match ($source) {
            'manual' => static::manualProducts($section),
            'featured' => static::featuredProducts($limit),
            'newest' => static::newestProducts($limit),
            'collection' => static::collectionProducts($section, $limit),
            'flash' => static::flashProducts($section, $limit),
            default => static::featuredProducts($limit),
        };

        return static::enrichProducts($products, $source === 'flash' ? $section->ends_at : null);
    }

    protected static function manualProducts(StorefrontSection $section): array
    {
        return $section->items
            ->filter(fn ($item) => $item->is_active && $item->product?->status === 'published')
            ->sortBy('sort_order')
            ->map(fn ($item) => $item->product)
            ->filter()
            ->values()
            ->all();
    }

    protected static function featuredProducts(int $limit): array
    {
        return Product::query()
            ->where('status', 'published')
            ->orderByDesc('id')
            ->limit($limit)
            ->get()
            ->values()
            ->all();
    }

    protected static function newestProducts(int $limit): array
    {
        return Product::query()
            ->where('status', 'published')
            ->orderByDesc('created_at')
            ->limit($limit)
            ->get()
            ->values()
            ->all();
    }

    protected static function collectionProducts(StorefrontSection $section, int $limit): array
    {
        if (! $section->collection_id) {
            return [];
        }

        // Eager-loaded collection relationship'ı kullan; yoksa yeni sorgu başlat.
        $collection = $section->relationLoaded('collection') && $section->collection?->id === $section->collection_id
            ? $section->collection
            : Collection::query()->find($section->collection_id);

        if (! $collection) {
            return [];
        }

        return $collection->products()
            ->where('status', 'published')
            ->limit($limit)
            ->get()
            ->values()
            ->all();
    }

    protected static function flashProducts(StorefrontSection $section, int $limit): array
    {
        if ($section->collection_id) {
            return static::collectionProducts($section, $limit);
        }

        return static::newestProducts($limit);
    }

    /**
     * Ürün modellerini vitrin kartı dizisine dönüştürür (fiyat, puan ve şerit dahil).
     *
     * @param  list<Product>  $products
     * @return list<array>
     */
    protected static function enrichProducts(array $products, ?Carbon $flashEndsAt = null): array
    {
        if ($products === []) {
            return [];
        }

        $ratings = StorefrontRatings::forProducts(array_column($products, 'id'));
        $stripResolver = new ProductCardStripResolver;

        return array_map(function (Product $product) use ($ratings, $flashEndsAt, $stripResolver): array {
            $variant = $product->variants->first();
            $price = $variant ? StorefrontPricing::forVariantInclTax($variant) : null;
            $comparePrice = $variant ? StorefrontPricing::comparePriceForVariantInclTax($variant) : null;
            $image = $product->media->first();
            $url = $product->urls->first();

            $productData = [
                'id' => $product->id,
                'name' => (string) ($product->translateAttribute('name') ?? ''),
                'description' => (string) ($product->translateAttribute('description') ?? ''),
                'url' => $url?->slug,
                'image_url' => $image?->getUrl(),
                'stock' => $variant?->stock,
                'price' => $price,
                'compare_price' => $comparePrice,
                'tags' => $product->tags->pluck('value')->all(),
                'flash_ends_at' => $flashEndsAt,
            ];

            $productData['rating'] = $ratings[$product->id]['rating'] ?? null;
            $productData['reviews_count'] = $ratings[$product->id]['reviews_count'] ?? 0;
            $productData['strip'] = $stripResolver->resolve($productData);

            return $productData;
        }, $products);
    }
}
