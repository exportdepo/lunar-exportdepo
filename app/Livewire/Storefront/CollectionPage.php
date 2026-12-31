<?php

namespace App\Livewire\Storefront;

use App\Enums\CollectionDisplayMode;
use App\Livewire\Storefront\Concerns\InteractsWithCart;
use App\Livewire\Storefront\Concerns\InteractsWithProductFilters;
use App\Livewire\Storefront\Concerns\InteractsWithWishlist;
use App\Models\StorefrontCollectionSetting;
use App\Support\ProductCardStripResolver;
use App\Support\StorefrontPricing;
use App\Support\StorefrontRatings;
use App\Support\StorefrontSearch;
use App\Support\StorefrontSectionLoader;
use App\Support\WishlistManager;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Lunar\Models\Attribute;
use Lunar\Models\Collection;
use Lunar\Models\Product;

#[Layout('layouts.storefront')]
class CollectionPage extends Component
{
    use InteractsWithCart;
    use InteractsWithProductFilters;
    use InteractsWithWishlist;

    public string $slug;

    public array $collection = [];

    public array $products = [];

    /** Koleksiyon hub görünümü için bölümler (display_mode === 'hub'). */
    public array $hubSections = [];

    public string $displayMode = 'plp';

    /** Hızlı filtre çubuğu görünürlüğü (StorefrontCollectionSetting'ten okunur). */
    public bool $showQuickFilters = true;

    #[Url(as: 'q', except: '')]
    public string $searchTerm = '';

    #[Url(as: 'category', except: null)]
    public ?int $selectedCategoryId = null;

    public array $categories = [];

    public array $brands = [];

    /** Etiket filtre seçenekleri (key, id, value). */
    public array $tags = [];

    public array $options = [];

    /** Filterable öznitelik seçenekleri (handle, ad, values). */
    public array $attributeFilterOptions = [];

    public function mount(string $slug): void
    {
        $this->slug = $slug;
        $collection = Collection::with([
            'media',
            'urls',
            'products.media',
            'products.variants.prices.currency',
            'products.urls',
            'products.variants.values.option',
            'products.tags',
        ])
            ->whereHas('urls', fn ($query) => $query->where('slug', $slug))
            ->first();

        if (! $collection) {
            throw (new ModelNotFoundException)->setModel(Collection::class, [$slug]);
        }

        $image = $collection->media->first();

        $this->collection = [
            'name' => (string) ($collection->translateAttribute('name') ?? ''),
            'description' => (string) ($collection->translateAttribute('description') ?? ''),
            'image_url' => $image?->getUrl(),
        ];

        $this->displayMode = StorefrontCollectionSetting::displayModeFor($collection->id)->value;
        $this->showQuickFilters = StorefrontCollectionSetting::where('collection_id', $collection->id)
            ->value('show_quick_filters') ?? true;

        if ($this->displayMode === CollectionDisplayMode::Hub->value) {
            $this->hubSections = StorefrontSectionLoader::forCollection($collection->id, app()->getLocale());
        }

        $this->loadCategories($collection);
        $this->loadBrands($collection);
        $this->loadTags($collection);
        $this->loadOptions($collection);
        $this->loadAttributeFilterOptions($collection);
        $this->loadProducts($collection);

        $this->wishlistIds = WishlistManager::ids();
    }

    protected function loadCategories(Collection $collection): void
    {
        $this->categories = $collection->products()
            ->where('status', 'published')
            ->with('collections')
            ->get()
            ->flatMap(fn ($product) => $product->collections)
            ->unique('id')
            ->reject(fn ($cat) => $cat->id === $collection->id)
            ->values()
            ->map(fn ($cat) => [
                'id' => $cat->id,
                'name' => (string) ($cat->translateAttribute('name') ?? ''),
            ])
            ->all();
    }

    /**
     * Koleksiyon ürünlerindeki Lunar markalarını (lunar_brands → brand_id)
     * toplar; çoklu seçim filtresi için her markaya slug anahtar üretir.
     */
    protected function loadBrands(Collection $collection): void
    {
        $brands = $collection->products()
            ->where('status', 'published')
            ->with('brand')
            ->get()
            ->map(fn ($product) => $product->brand)
            ->filter()
            ->unique('id')
            ->values();

        $list = [];
        $usedKeys = [];
        foreach ($brands as $brand) {
            $base = Str::slug($brand->name ?? '') ?: 'marka';
            $key = $base;
            $counter = 2;
            while (isset($usedKeys[$key])) {
                $key = $base.'-'.$counter++;
            }
            $usedKeys[$key] = true;

            $list[] = [
                'key' => $key,
                'id' => (int) $brand->id,
                'name' => (string) ($brand->name ?? ''),
            ];
        }

        $this->brands = $list;
    }

    /**
     * Koleksiyon ürünlerindeki etiketleri (lunar_tags, morph taggables) toplar;
     * çoklu seçim filtresi için değer slug'ından anahtar üretir, alfabetik sıralar.
     */
    protected function loadTags(Collection $collection): void
    {
        $tags = $collection->products()
            ->where('status', 'published')
            ->with('tags')
            ->get()
            ->flatMap(fn ($product) => $product->tags)
            ->unique('id')
            ->values()
            ->sortBy('value');

        $list = [];
        $usedKeys = [];
        foreach ($tags as $tag) {
            $base = Str::slug($tag->value ?? '') ?: 'etiket';
            $key = $base;
            $counter = 2;
            while (isset($usedKeys[$key])) {
                $key = $base.'-'.$counter++;
            }
            $usedKeys[$key] = true;

            $list[] = [
                'key' => $key,
                'id' => (int) $tag->id,
                'value' => (string) ($tag->value ?? ''),
            ];
        }

        $this->tags = $list;
    }

    /**
     * Varyant seçeneklerini (Renk, Beden, Model …) Lunar ProductOption yapısından
     * toplar ve aynı ada sahip option'ları tek grupta birleştirir. Seeder/panel
     * ürün başına ayrı "Renk"/"Beden" tanımı yarattığından gruplama isim bazlıdır;
     * değerler etikete göre deduplanır ve aynı etiketli tüm value ID'leri taşınır.
     */
    protected function loadOptions(Collection $collection): void
    {
        $optionIdsByName = [];
        $valueIdsByLabel = [];
        $positionByLabel = [];

        $variantValues = $collection->products()
            ->where('status', 'published')
            ->with('variants.values.option')
            ->get()
            ->flatMap(fn ($product) => $product->variants)
            ->flatMap(fn ($variant) => $variant->values);

        foreach ($variantValues as $value) {
            if (! $value->option) {
                continue;
            }

            $groupName = (string) ($value->option->translate('name') ?? 'Özellik');
            $label = (string) ($value->translate('name') ?? '');

            if ($label === '') {
                continue;
            }

            $optionIdsByName[$groupName][(int) $value->product_option_id] = true;
            $valueIdsByLabel[$groupName][$label][(int) $value->id] = (int) $value->id;

            $position = (int) ($value->position ?? 0);
            $positionByLabel[$groupName][$label] = min($positionByLabel[$groupName][$label] ?? $position, $position);
        }

        $groups = [];
        $usedGroupKeys = [];
        foreach ($valueIdsByLabel as $groupName => $labels) {
            $groupBase = Str::slug($groupName) ?: 'ozellik';
            $groupKey = $groupBase;
            $groupCounter = 2;
            while (isset($usedGroupKeys[$groupKey])) {
                $groupKey = $groupBase.'-'.$groupCounter++;
            }
            $usedGroupKeys[$groupKey] = true;

            $values = [];
            $usedValueKeys = [];
            foreach (collect($labels)->keys()->sortBy(fn ($label) => $positionByLabel[$groupName][$label])->all() as $label) {
                $valueBase = Str::slug($label) ?: 'deger';
                $valueKey = $valueBase;
                $valueCounter = 2;
                while (isset($usedValueKeys[$valueKey])) {
                    $valueKey = $valueBase.'-'.$valueCounter++;
                }
                $usedValueKeys[$valueKey] = true;

                $values[] = [
                    'key' => $valueKey,
                    'label' => (string) $label,
                    'value_ids' => array_values($labels[$label]),
                ];
            }

            $groups[] = [
                'key' => $groupKey,
                'name' => (string) $groupName,
                'option_ids' => array_keys($optionIdsByName[$groupName]),
                'values' => $values,
            ];
        }

        $this->options = $groups;
    }

    /**
     * Lunar `filterable` ürün özniteliklerini (attribute_type=product) ve
     * koleksiyon ürünlerindeki distinct değerleri toplar.
     *
     * StorefrontCollectionSetting.filterable_attribute_ids doluysa
     * yalnızca o ID'lerdeki öznitelikleri, boşsa tüm filterable öznitelikleri kullanır.
     *
     * Not: attribute_data Lunar FieldType JSON'u tuttuğu için SQL LIKE
     * güvenilir değildir; seçenek toplama ve filtreleme PHP'de yapılır.
     */
    protected function loadAttributeFilterOptions(Collection $collection): void
    {
        $attributes = $this->resolveAllowedFilterableAttributes($collection->id);

        if ($attributes->isEmpty()) {
            $this->attributeFilterOptions = [];

            return;
        }

        $valuesByHandle = [];
        foreach ($collection->products()->where('status', 'published')->get() as $product) {
            foreach ($attributes as $attribute) {
                $value = $product->translateAttribute($attribute->handle);
                if (is_string($value) && $value !== '') {
                    $valuesByHandle[$attribute->handle][$value] = $value;
                }
            }
        }

        $this->attributeFilterOptions = $attributes
            ->map(fn (Attribute $attribute): array => [
                'handle' => (string) $attribute->handle,
                'name' => (string) ($attribute->translate('name') ?? $attribute->handle),
                'values' => array_values($valuesByHandle[$attribute->handle] ?? []),
            ])
            ->filter(fn (array $option): bool => $option['values'] !== [])
            ->values()
            ->all();
    }

    protected function loadProducts(?Collection $collection = null): void
    {
        if (! $collection) {
            $collection = Collection::whereHas('urls', fn ($query) => $query->where('slug', $this->slug))->first();
        }

        // Tüm filtreleri normalize et (trait metodu).
        $this->normalizeAllFilters();
        $this->validateSortBy();

        $query = $collection->products()
            ->where('status', 'published')
            ->with(['media', 'variants.prices', 'variants.values', 'urls', 'tags']);

        if ($this->selectedCategoryId) {
            $query->whereHas('collections', fn ($q) => $q->where('lunar_collections.id', $this->selectedCategoryId));
        }

        // Çoklu marka filtresi: seçilen markaların ürünleri (OR); bilinmeyen
        // anahtarlar (eski ID tabanlı URL) sessizce yok sayılır.
        $brandIds = collect($this->brands)
            ->filter(fn (array $brand): bool => isset($this->brandFilters[$brand['key']]))
            ->pluck('id')
            ->values()
            ->all();
        if ($brandIds !== []) {
            $query->whereIn('brand_id', $brandIds);
        }

        // Çoklu etiket filtresi: seçilen etiketlerden herhangi birine sahip ürünler (OR);
        // bilinmeyen anahtarlar sessizce yok sayılır.
        $tagIds = collect($this->tags)
            ->filter(fn (array $tag): bool => isset($this->tagFilters[$tag['key']]))
            ->pluck('id')
            ->values()
            ->all();
        if ($tagIds !== []) {
            $query->whereHas('tags', fn ($q) => $q->whereIn('lunar_tags.id', $tagIds));
        }

        // Çoklu seçenek filtresi: birleştirilmiş gruplar (Renk, Beden …) arası AND;
        // grup içindeki seçimler aynı etiketli tüm value ID'lerine açılıp whereIn ile OR.
        foreach ($this->optionFilters as $groupKey => $selectedValueKeys) {
            $group = collect($this->options)->firstWhere('key', (string) $groupKey);
            if (! $group) {
                continue; // Bilinmeyen anahtar (eski ID tabanlı URL) sessizce yok sayılır.
            }

            $ids = [];
            foreach (array_keys((array) $selectedValueKeys) as $valueKey) {
                $value = collect($group['values'])->firstWhere('key', (string) $valueKey);
                if ($value) {
                    $ids = array_merge($ids, $value['value_ids']);
                }
            }

            if ($ids === []) {
                continue;
            }

            $query->whereHas('variants.values', function ($q) use ($group, $ids) {
                $q->whereIn('lunar_product_option_values.product_option_id', $group['option_ids'])
                    ->whereIn('lunar_product_option_values.id', $ids);
            });
        }

        $products = $query->get();

        // Not: attribute_data Lunar FieldType'ları JSON olarak saklar; SQLite'ta
        // Türkçe karakterler \uXXXX kaçışıyla tutulduğu için SQL LIKE güvenilir
        // eşleşme sağlamaz. Bu yüzden arama PHP tarafında yapılır.
        if ($this->searchTerm !== '') {
            $products = $products->filter(fn (Product $product): bool => StorefrontSearch::matches(
                (string) ($product->translateAttribute('name') ?? '').' '.
                (string) ($product->translateAttribute('description') ?? ''),
                $this->searchTerm
            ));
        }

        foreach ($this->attributeFilters as $handle => $value) {
            if (! filled($value)) {
                continue;
            }
            $products = $products->filter(
                fn (Product $product): bool => (string) ($product->translateAttribute((string) $handle) ?? '') === (string) $value
            );
        }

        // Sıralama (trait metodu).
        $products = $this->sortProducts($products, $this->sortBy);

        // Hızlı filtreler (trait metodu) - rating verisi için önceden çek.
        $ratings = StorefrontRatings::forProducts($products->modelKeys());
        $products = $this->applyQuickFilters($products, $ratings);

        $this->products = $products
            ->map(function (Product $product) use ($ratings): array {
                $variant = $product->variants->first();
                $price = $variant ? StorefrontPricing::forVariantInclTax($variant) : null;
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
                    'tags' => $product->tags->pluck('value')->all(),
                    'rating' => $ratings[$product->id]['rating'] ?? null,
                    'reviews_count' => $ratings[$product->id]['reviews_count'] ?? 0,
                ];

                $productData['strip'] = (new ProductCardStripResolver)->resolve($productData, app()->getLocale());

                return $productData;
            })
            ->values()
            ->all();
    }

    public function updatedSearchTerm(): void
    {
        $this->loadProducts();
    }

    public function updatedSelectedCategoryId(): void
    {
        $this->loadProducts();
    }

    public function updatedBrandFilters(): void
    {
        // Normalize loadProducts() başındaki hunide yapılır; burada yalnızca yeniden listeleme.
        $this->loadProducts();
    }

    public function updatedTagFilters(): void
    {
        // Normalize loadProducts() başındaki hunide yapılır; burada yalnızca yeniden listeleme.
        $this->loadProducts();
    }

    public function updatedSortBy(): void
    {
        if (! in_array($this->sortBy, ['default', 'newest', 'price_asc', 'price_desc'], true)) {
            $this->sortBy = 'default';
        }
        $this->loadProducts();
    }

    public function updatedOptionFilters(mixed $value, ?string $key = null): void
    {
        // Normalize loadProducts() başındaki hunide yapılır; burada yalnızca yeniden listeleme.
        $this->loadProducts();
    }

    public function updatedAttributeFilters(mixed $value, ?string $key = null): void
    {
        if ($key === null) {
            $this->attributeFilters = array_filter(is_array($value) ? $value : [], fn ($v): bool => filled($v));
        } elseif (! filled($this->attributeFilters[$key] ?? null)) {
            unset($this->attributeFilters[$key]);
        }
        $this->loadProducts();
    }

    public function clearFilters(): void
    {
        $this->searchTerm = '';
        $this->selectedCategoryId = null;
        $this->brandFilters = [];
        $this->tagFilters = [];
        $this->optionFilters = [];
        $this->attributeFilters = [];
        $this->quickFilters = [];
        $this->loadProducts();
    }

    public function render()
    {
        // FAQ bileşeni için dinamik verileri hesapla
        $faqData = $this->calculateFaqData();

        return view('livewire.storefront.collection-page', [
            'faqData' => $faqData,
        ])->layoutData([
            'title' => (string) ($this->collection['name'] ?? 'Koleksiyon'),
            'description' => Str::limit((string) ($this->collection['description'] ?? ''), 150),
        ]);
    }

    /**
     * FAQ bileşeni için gerçek koleksiyon/ürün verilerini hesaplar.
     */
    protected function calculateFaqData(): array
    {
        // Koleksiyondaki ürünler (filtrelenmiş this->products kullan)
        $products = collect($this->products);
        $productCount = $products->count();

        // Fiyat aralığı (kuruş cinsinden, KDV dahil)
        $prices = $products
            ->map(fn ($p) => $p['price'] ?? null)
            ->filter()
            ->values();
        $minPrice = $prices->isNotEmpty() ? (int) $prices->min() : null;
        $maxPrice = $prices->isNotEmpty() ? (int) $prices->max() : null;

        // İlk 5 ürün adı (örnek olarak)
        $sampleProducts = $products
            ->take(5)
            ->pluck('name')
            ->filter()
            ->values()
            ->all();

        // Alt kategori isimleri (koleksiyonun alt kategorileri)
        $categoryNames = collect($this->categories)
            ->pluck('name')
            ->filter()
            ->values()
            ->all();

        return [
            'title' => (string) ($this->collection['name'] ?? 'Koleksiyon'),
            'description' => (string) ($this->collection['description'] ?? ''),
            'productCount' => $productCount,
            'minPrice' => $minPrice,
            'maxPrice' => $maxPrice,
            'sampleProducts' => $sampleProducts,
            'categoryNames' => $categoryNames,
        ];
    }
}
