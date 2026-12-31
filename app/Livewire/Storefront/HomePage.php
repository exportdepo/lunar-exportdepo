<?php

namespace App\Livewire\Storefront;

use App\Livewire\Storefront\Concerns\InteractsWithCart;
use App\Livewire\Storefront\Concerns\InteractsWithWishlist;
use App\Models\HeroSlide;
use App\Support\ProductCardStripResolver;
use App\Support\StorefrontPricing;
use App\Support\StorefrontRatings;
use App\Support\StorefrontSearch;
use App\Support\StorefrontSectionLoader;
use App\Support\WishlistManager;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Lunar\Models\Collection;
use Lunar\Models\Product;

#[Layout('layouts.storefront')]
class HomePage extends Component
{
    use InteractsWithCart;
    use InteractsWithWishlist;

    /** @var array<int, array<string, mixed>> */
    public array $heroSlides = [];

    public array $products = [];

    public array $collections = [];

    /** Aktif ana sayfa vitrin bölümleri (arama yokken gösterilir). */
    public array $homeSections = [];

    /**
     * Header arama çubuğundan (`?q=`) gelen global arama terimi.
     * Ürün adı ve açıklamasında büyük/küçük harf duyarsız filtreleme yapar.
     */
    #[Url]
    public string $q = '';

    public function mount()
    {
        // #[Url] attribute should handle this, but ensure fallback for SSR initial render
        if ($this->q === '' && request()->has('q')) {
            $this->q = (string) request()->query('q');
        }

        // Yalnızca arama terimi boşken hero slaytlarını ve vitrin bölümlerini yükle (gereksiz sorguyu önle)
        if (trim($this->q) === '') {
            $this->heroSlides = HeroSlide::query()
                ->active()
                ->ordered()
                ->with(['product.media', 'product.urls.language', 'product.variants.prices.currency'])
                ->get()
                ->filter(fn (HeroSlide $slide): bool => $slide->isDisplayable())
                ->map(fn (HeroSlide $slide): array => $slide->toStorefrontArray(app()->getLocale()))
                ->values()
                ->all();

            $this->homeSections = StorefrontSectionLoader::forHome(app()->getLocale());
        }

        $products = Product::with([
            'media',
            'variants.prices.currency',
            'urls',
            'tags',
        ])
            ->where('status', 'published')
            ->get();

        $this->products = $products->map(function (Product $product): array {
            $variant = $product->variants->first();
            $price = $variant ? StorefrontPricing::forVariantInclTax($variant) : null;
            $comparePrice = $variant ? StorefrontPricing::comparePriceForVariantInclTax($variant) : null;
            $image = $product->media->first();
            $url = $product->urls->first();

            return [
                'id' => $product->id,
                'name' => (string) ($product->translateAttribute('name') ?? ''),
                'description' => (string) ($product->translateAttribute('description') ?? ''),
                'url' => $url?->slug,
                'image_url' => $image?->getUrl(),
                'stock' => $variant?->stock,
                'price' => $price,
                'compare_price' => $comparePrice,
                'tags' => $product->tags->pluck('value')->all(),
            ];
        })->all();

        $this->applySearchFilter();

        $ratings = StorefrontRatings::forProducts(array_column($this->products, 'id'));
        foreach ($this->products as $index => $product) {
            $this->products[$index]['rating'] = $ratings[$product['id']]['rating'] ?? null;
            $this->products[$index]['reviews_count'] = $ratings[$product['id']]['reviews_count'] ?? 0;
            $this->products[$index]['strip'] = (new ProductCardStripResolver)->resolve($product, app()->getLocale());
        }

        $collections = Collection::with(['media', 'urls'])
            ->orderBy('created_at')
            ->get();

        $this->collections = $collections->map(function (Collection $collection): array {
            $image = $collection->media->first();
            $url = $collection->urls->first();

            return [
                'id' => $collection->id,
                'name' => (string) ($collection->translateAttribute('name') ?? ''),
                'description' => (string) ($collection->translateAttribute('description') ?? ''),
                'url' => $url?->slug,
                'image_url' => $image?->getUrl(),
            ];
        })->all();

        $this->wishlistIds = WishlistManager::ids();
    }

    /**
     * Header araması: ürün adı ve açıklamasında Türkçe-duyarlı filtreleme.
     */
    private function applySearchFilter(): void
    {
        if (trim($this->q) === '') {
            return;
        }

        $this->products = array_values(array_filter(
            $this->products,
            fn (array $product): bool => StorefrontSearch::matches(
                ($product['name'] ?? '').' '.($product['description'] ?? ''),
                $this->q
            )
        ));
    }

    public function render()
    {
        return view('livewire.storefront.home-page');
    }
}
