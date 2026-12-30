<?php

namespace App\Livewire\Storefront\Concerns;

use App\Models\StorefrontCollectionSetting;
use App\Support\StorefrontPricing;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;
use Livewire\Attributes\Url;
use Lunar\Models\Attribute;
use Lunar\Models\Product;

/**
 * Ortak ürün filtreleme davranışları.
 *
 * CollectionPage ve ProductsPage tarafından paylaşılır;
 * tekrarlayan normalizasyon, sıralama ve hızlı filtre mantığını tek yerden yönetir.
 */
trait InteractsWithProductFilters
{
    /** Hızlı filtreler (in_stock, free_shipping, fast_shipping, high_rated, campaign). */
    #[Url(as: 'quick', except: [])]
    public array $quickFilters = [];

    /** Çoklu marka filtresi (OR): [brand_key => true, ...]. */
    #[Url(as: 'brand', except: [])]
    public array $brandFilters = [];

    /** Çoklu varyant seçeneği filtresi: [group_key => [value_key => true, ...]]. */
    #[Url(as: 'options', except: [])]
    public array $optionFilters = [];

    /** Ürün seviyesinde filterable öznitelik filtresi: handle => değer. */
    #[Url(as: 'attrs', except: [])]
    public array $attributeFilters = [];

    /** Çoklu etiket filtresi (OR): [tag_key => true, ...]. */
    #[Url(as: 'tags', except: [])]
    public array $tagFilters = [];

    /** Sıralama: default, newest, price_asc, price_desc. */
    #[Url(as: 'sort', except: 'default')]
    public string $sortBy = 'default';

    /**
     * Belirli bir hızlı filtreyi açar/kapatır ve sayfa yenilemesini tetikler.
     *
     * Geçerli anahtarlar: 'in_stock', 'free_shipping', 'fast_shipping', 'high_rated', 'campaign'.
     * Açık ise kaldırır, kapalı ise true yapar, normalize eder ve
     * ilgili sayfa yenileme/resetPage kancasını çağırır.
     */
    public function toggleQuickFilter(string $key): void
    {
        $validKeys = ['in_stock', 'free_shipping', 'fast_shipping', 'high_rated', 'campaign'];

        if (! in_array($key, $validKeys, true)) {
            return;
        }

        $this->quickFilters = $this->normalizeQuickFilters($this->quickFilters);

        if (isset($this->quickFilters[$key])) {
            unset($this->quickFilters[$key]);
        } else {
            $this->quickFilters[$key] = true;
        }

        $this->afterQuickFilterToggle();
    }

    /**
     * Hızlı filtre değişikliğinden sonra sayfa yenileme kancası.
     * CollectionPage → loadProducts(), ProductsPage → resetPage() çağırır.
     */
    protected function afterQuickFilterToggle(): void
    {
        if (method_exists($this, 'loadProducts')) {
            $this->loadProducts();
        } elseif (method_exists($this, 'resetPage')) {
            $this->resetPage();
        }
    }

    /**
     * Tüm hızlı filtreleri temizler ve sayfa yenilemesini tetikler.
     */
    public function clearQuickFilters(): void
    {
        $this->quickFilters = [];
        $this->afterQuickFilterToggle();
    }

    /**
     * Kanonik biçim: [group_key => [value_key => true, ...]].
     * Checkbox (assoc: value_key => true/false) ve liste (URL: [key, ...])
     * formlarını destekler; falsey girişleri atar.
     */
    protected function normalizeOptionFilters(array $filters): array
    {
        $normalized = [];
        foreach ($filters as $groupKey => $values) {
            $keys = [];

            if (is_array($values)) {
                if (array_is_list($values)) {
                    foreach ($values as $valueKey) {
                        if (filled($valueKey)) {
                            $keys[(string) $valueKey] = true;
                        }
                    }
                } else {
                    foreach ($values as $valueKey => $checked) {
                        if ($checked !== false && $checked !== null && $checked !== '') {
                            $keys[(string) $valueKey] = true;
                        }
                    }
                }
            } elseif (filled($values)) {
                $keys[(string) $values] = true;
            }

            if ($keys !== []) {
                $normalized[(string) $groupKey] = $keys;
            }
        }

        return $normalized;
    }

    /**
     * Kanonik biçim: [brand_key => true, ...]; falsey girişleri atar.
     */
    protected function normalizeBrandFilters(array $filters): array
    {
        $normalized = [];
        foreach ($filters as $brandKey => $checked) {
            if ($checked !== false && $checked !== null && $checked !== '') {
                $normalized[(string) $brandKey] = true;
            }
        }

        return $normalized;
    }

    /**
     * Kanonik biçim: [tag_key => true, ...]; falsey girişleri atar.
     */
    protected function normalizeTagFilters(array $filters): array
    {
        $normalized = [];
        foreach ($filters as $tagKey => $checked) {
            if ($checked !== false && $checked !== null && $checked !== '') {
                $normalized[(string) $tagKey] = true;
            }
        }

        return $normalized;
    }

    /**
     * Hızlı filtreleri kanonik biçime getirir; yalnızca geçerli anahtarları korur.
     */
    protected function normalizeQuickFilters(array $filters): array
    {
        $validKeys = ['in_stock', 'free_shipping', 'fast_shipping', 'high_rated', 'campaign'];
        $normalized = [];

        foreach ($filters as $key => $checked) {
            if (in_array($key, $validKeys, true) && $checked !== false && $checked !== null && $checked !== '') {
                $normalized[(string) $key] = true;
            }
        }

        return $normalized;
    }

    /**
     * Seçili hızlı filtreleri ürün koleksiyonuna AND mantığıyla uygular.
     *
     *   - in_stock: ilk varyantın stoğu null veya > 0
     *   - free_shipping: ürün etiketleri 'ucretsiz-kargo' veya 'kargo-bedava' içerir
     *   - fast_shipping: ürün etiketleri 'yarin-kargoda' veya 'hizli-teslimat' içerir
     *   - high_rated: $ratings[$product->id]['rating'] >= 4.0 (ve reviews_count > 0)
     *   - campaign: ürün etiketleri 'kampanya', 'kupon', 'flas' veya 'en-cok-satan' içerir
     */
    protected function applyQuickFilters(Collection $products, array $ratings): Collection
    {
        $quickFilters = $this->normalizeQuickFilters($this->quickFilters);

        if ($quickFilters === []) {
            return $products;
        }

        return $products->filter(function ($product) use ($quickFilters, $ratings) {
            $tags = $product->tags
                ->pluck('value')
                ->map(fn ($t) => Str::slug($t))
                ->all();

            foreach ($quickFilters as $key => $enabled) {
                if (! $enabled) {
                    continue;
                }

                $match = match ($key) {
                    'in_stock' => $this->hasStock($product),
                    'free_shipping' => in_array('ucretsiz-kargo', $tags, true) || in_array('kargo-bedava', $tags, true),
                    'fast_shipping' => in_array('yarin-kargoda', $tags, true) || in_array('hizli-teslimat', $tags, true),
                    'high_rated' => $this->isHighRated($product, $ratings),
                    'campaign' => in_array('kampanya', $tags, true)
                        || in_array('kupon', $tags, true)
                        || in_array('flas', $tags, true)
                        || in_array('en-cok-satan', $tags, true),
                    default => true,
                };

                if (! $match) {
                    return false;
                }
            }

            return true;
        });
    }

    /**
     * Ürünün stoğu var mı kontrol eder (ilk varyantın stoğu null veya > 0).
     */
    protected function hasStock($product): bool
    {
        $variant = $product->variants->first();

        return $variant === null || $variant->stock === null || (int) $variant->stock > 0;
    }

    /**
     * Ürün yüksek puanlı mı kontrol eder (rating >= 4.0 ve reviews_count > 0).
     */
    protected function isHighRated($product, array $ratings): bool
    {
        $ratingData = $ratings[$product->id] ?? null;

        return $ratingData !== null
            && isset($ratingData['rating'])
            && (float) $ratingData['rating'] >= 4.0
            && ($ratingData['reviews_count'] ?? 0) > 0;
    }

    /**
     * Sıralama seçeneğine göre ürün koleksiyonunu sıralar.
     *
     * @param  Collection<int, Product>  $products
     * @return Collection<int, Product>
     */
    protected function sortProducts(Collection $products, string $sortBy): Collection
    {
        return match ($sortBy) {
            'price_asc' => $products->sortBy(function ($product): float {
                $variant = $product->variants->first();
                $price = $variant ? StorefrontPricing::forVariantInclTax($variant) : null;

                return $price !== null ? (float) $price : PHP_FLOAT_MAX;
            })->values(),
            'price_desc' => $products->sortByDesc(function ($product): float {
                $variant = $product->variants->first();
                $price = $variant ? StorefrontPricing::forVariantInclTax($variant) : null;

                return $price !== null ? (float) $price : -1;
            })->values(),
            'newest' => $products->sortByDesc('created_at')->values(),
            default => $products->values(),
        };
    }

    /**
     * Koleksiyona izin verilen filterable öznitelikleri çözümler.
     *
     * StorefrontCollectionSetting::filterableAttributeIdsFor($collectionId) doluysa
     * yalnızca o ID'lerdeki (attribute_type='product', filterable=true),
     * boş/null ise tüm filterable Lunar Attribute kayıtlarını döndürür.
     */
    protected function resolveAllowedFilterableAttributes(?int $collectionId): Collection
    {
        if ($collectionId !== null) {
            $allowedIds = StorefrontCollectionSetting::filterableAttributeIdsFor($collectionId);

            if ($allowedIds !== null && $allowedIds !== []) {
                return Attribute::query()
                    ->where('attribute_type', 'product')
                    ->where('filterable', true)
                    ->whereIn('id', $allowedIds)
                    ->get(['id', 'handle', 'name']);
            }
        }

        return Attribute::query()
            ->where('attribute_type', 'product')
            ->where('filterable', true)
            ->get(['id', 'handle', 'name']);
    }

    /**
     * Tüm filtre alanlarını normalize eder (loadProducts/filteredProducts başında çağrılmalı).
     */
    protected function normalizeAllFilters(): void
    {
        $this->optionFilters = $this->normalizeOptionFilters($this->optionFilters);
        $this->brandFilters = $this->normalizeBrandFilters($this->brandFilters);
        $this->tagFilters = $this->normalizeTagFilters($this->tagFilters);
        $this->quickFilters = $this->normalizeQuickFilters($this->quickFilters);
    }

    /**
     * Sıralama değerini doğrular; bilinmeyen değer 'default'a düşer.
     */
    protected function validateSortBy(): void
    {
        if (! in_array($this->sortBy, ['default', 'newest', 'price_asc', 'price_desc'], true)) {
            $this->sortBy = 'default';
        }
    }
}
