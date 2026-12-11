<?php

namespace App\Livewire\Storefront;

use App\Livewire\Storefront\Concerns\InteractsWithCart;
use App\Livewire\Storefront\Concerns\InteractsWithWishlist;
use App\Support\StorefrontPricing;
use App\Support\StorefrontRatings;
use App\Support\StorefrontSearch;
use App\Support\WishlistManager;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use Lunar\Models\Attribute;
use Lunar\Models\Product;

#[Layout('layouts.storefront')]
class ProductsPage extends Component
{
    use InteractsWithCart;
    use InteractsWithWishlist;
    use WithPagination;

    public int $perPage = 12;

    #[Url(as: 'q', except: '')]
    public string $searchTerm = '';

    #[Url(as: 'category', except: null)]
    public ?int $selectedCategoryId = null;

    #[Url(as: 'brand', except: [])]
    public array $brandFilters = [];

    #[Url(as: 'options', except: [])]
    public array $optionFilters = [];

    #[Url(as: 'attrs', except: [])]
    public array $attributeFilters = [];

    #[Url(as: 'tags', except: [])]
    public array $tagFilters = [];

    public array $categories = [];

    public array $brands = [];

    public array $tags = [];

    public array $options = [];

    public array $attributeFilterOptions = [];

    #[Url(as: 'sort', except: 'default')]
    public string $sortBy = 'default';

    public function mount(): void
    {
        $this->loadCategories();
        $this->reloadFacetOptions();
        $this->wishlistIds = WishlistManager::ids();
    }

    /**
     * Yayınlanmış ürünler için temel sorguyu döndürür.
     * $selectedCategoryId doluysa koleksiyon filtresini uygular.
     */
    protected function categoryScopedProductsQuery(): Builder
    {
        $query = Product::query()->where('status', 'published');

        if ($this->selectedCategoryId) {
            $query->whereHas('collections', fn ($q) => $q->where('lunar_collections.id', $this->selectedCategoryId));
        }

        return $query;
    }

    protected function loadCategories(): void
    {
        $this->categories = Product::query()
            ->where('status', 'published')
            ->with('collections')
            ->get()
            ->flatMap(fn ($product) => $product->collections)
            ->unique('id')
            ->values()
            ->map(fn ($cat) => [
                'id' => $cat->id,
                'name' => (string) ($cat->translateAttribute('name') ?? ''),
            ])
            ->filter(fn ($cat) => $cat['name'] !== '')
            ->values()
            ->all();
    }

    protected function loadBrands(): void
    {
        $brands = $this->categoryScopedProductsQuery()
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

    protected function loadTags(): void
    {
        $tags = $this->categoryScopedProductsQuery()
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

    protected function loadOptions(): void
    {
        $optionIdsByName = [];
        $valueIdsByLabel = [];
        $positionByLabel = [];

        $variantValues = $this->categoryScopedProductsQuery()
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

    protected function loadAttributeFilterOptions(): void
    {
        $attributes = Attribute::query()
            ->where('attribute_type', 'product')
            ->where('filterable', true)
            ->get(['id', 'handle', 'name']);

        if ($attributes->isEmpty()) {
            $this->attributeFilterOptions = [];

            return;
        }

        $valuesByHandle = [];
        foreach ($this->categoryScopedProductsQuery()->get() as $product) {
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

    /**
     * Kategori kapsamında tüm facet seçeneklerini (marka, etiket, varyant, öznitelik) yeniden yükler.
     */
    protected function reloadFacetOptions(): void
    {
        $this->loadBrands();
        $this->loadTags();
        $this->loadOptions();
        $this->loadAttributeFilterOptions();
    }

    /**
     * Yeni kategoride artık bulunmayan eski filtre seçimlerini temizler.
     */
    protected function pruneUnavailableFilters(): void
    {
        // optionFilters: mevcut olmayan grup/değer anahtarlarını sil
        $validOptionGroups = collect($this->options)->pluck('key')->all();
        $this->optionFilters = collect($this->optionFilters)
            ->filter(fn ($values, $groupKey) => in_array($groupKey, $validOptionGroups, true))
            ->map(function ($values) {
                $group = collect($this->options)->firstWhere('key', $values);
                if (! $group) {
                    return [];
                }
                $validValueKeys = collect($group['values'])->pluck('key')->all();

                return collect($values)
                    ->filter(fn ($checked, $valueKey) => in_array($valueKey, $validValueKeys, true))
                    ->all();
            })
            ->filter(fn ($values) => $values !== [])
            ->all();

        // brandFilters: mevcut olmayan marka anahtarlarını sil
        $validBrandKeys = collect($this->brands)->pluck('key')->all();
        $this->brandFilters = collect($this->brandFilters)
            ->filter(fn ($checked, $key) => in_array($key, $validBrandKeys, true))
            ->all();

        // tagFilters: mevcut olmayan etiket anahtarlarını sil
        $validTagKeys = collect($this->tags)->pluck('key')->all();
        $this->tagFilters = collect($this->tagFilters)
            ->filter(fn ($checked, $key) => in_array($key, $validTagKeys, true))
            ->all();

        // attributeFilters: mevcut olmayan handle/değerleri sil
        $validAttributes = collect($this->attributeFilterOptions)
            ->mapWithKeys(fn ($attr) => [$attr['handle'] => collect($attr['values'])->all()])
            ->all();

        $this->attributeFilters = collect($this->attributeFilters)
            ->filter(fn ($value, $handle) => isset($validAttributes[$handle]) && in_array($value, $validAttributes[$handle], true))
            ->all();
    }

    protected function filteredProducts(): Collection
    {
        $this->optionFilters = $this->normalizeOptionFilters($this->optionFilters);
        $this->brandFilters = $this->normalizeBrandFilters($this->brandFilters);
        $this->tagFilters = $this->normalizeTagFilters($this->tagFilters);

        $query = Product::query()
            ->where('status', 'published')
            ->with(['media', 'variants.prices', 'variants.values', 'urls', 'tags']);

        if ($this->selectedCategoryId) {
            $query->whereHas('collections', fn ($q) => $q->where('lunar_collections.id', $this->selectedCategoryId));
        }

        $brandIds = collect($this->brands)
            ->filter(fn (array $brand): bool => isset($this->brandFilters[$brand['key']]))
            ->pluck('id')
            ->values()
            ->all();
        if ($brandIds !== []) {
            $query->whereIn('brand_id', $brandIds);
        }

        $tagIds = collect($this->tags)
            ->filter(fn (array $tag): bool => isset($this->tagFilters[$tag['key']]))
            ->pluck('id')
            ->values()
            ->all();
        if ($tagIds !== []) {
            $query->whereHas('tags', fn ($q) => $q->whereIn('lunar_tags.id', $tagIds));
        }

        foreach ($this->optionFilters as $groupKey => $selectedValueKeys) {
            $group = collect($this->options)->firstWhere('key', (string) $groupKey);
            if (! $group) {
                continue;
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

        return match ($this->sortBy) {
            'price_asc' => $products->sortBy(fn (Product $product): float => $product->variants->first()
                ? (float) (StorefrontPricing::forVariantInclTax($product->variants->first()) ?? PHP_FLOAT_MAX)
                : PHP_FLOAT_MAX)->values(),
            'price_desc' => $products->sortByDesc(fn (Product $product): float => $product->variants->first()
                ? (float) (StorefrontPricing::forVariantInclTax($product->variants->first()) ?? 0)
                : -1)->values(),
            'newest' => $products->sortByDesc('created_at')->values(),
            default => $products->values(),
        };
    }

    public function updatedSearchTerm(): void
    {
        $this->resetPage();
    }

    public function updatedSelectedCategoryId(): void
    {
        $this->reloadFacetOptions();
        $this->pruneUnavailableFilters();
        $this->resetPage();
    }

    public function updatedBrandFilters(): void
    {
        $this->resetPage();
    }

    public function updatedTagFilters(): void
    {
        $this->resetPage();
    }

    public function updatedSortBy(): void
    {
        if (! in_array($this->sortBy, ['default', 'newest', 'price_asc', 'price_desc'], true)) {
            $this->sortBy = 'default';
        }
        $this->resetPage();
    }

    public function updatedOptionFilters(mixed $value, ?string $key = null): void
    {
        $this->resetPage();
    }

    public function updatedAttributeFilters(mixed $value, ?string $key = null): void
    {
        if ($key === null) {
            $this->attributeFilters = array_filter(is_array($value) ? $value : [], fn ($v): bool => filled($v));
        } elseif (! filled($this->attributeFilters[$key] ?? null)) {
            unset($this->attributeFilters[$key]);
        }
        $this->resetPage();
    }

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

    public function clearFilters(): void
    {
        $this->searchTerm = '';
        $this->selectedCategoryId = null;
        $this->brandFilters = [];
        $this->tagFilters = [];
        $this->optionFilters = [];
        $this->attributeFilters = [];
        $this->reloadFacetOptions();
        $this->resetPage();
    }

    public function render()
    {
        $allProducts = $this->filteredProducts();
        $total = $allProducts->count();
        $page = max(1, (int) $this->getPage());
        $slice = $allProducts->forPage($page, $this->perPage);
        $ratings = StorefrontRatings::forProducts($slice->modelKeys());

        $mappedItems = $slice
            ->map(function (Product $product) use ($ratings): array {
                $variant = $product->variants->first();
                $price = $variant ? StorefrontPricing::forVariantInclTax($variant) : null;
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
                    'tags' => $product->tags->pluck('value')->all(),
                    'rating' => $ratings[$product->id]['rating'] ?? null,
                    'reviews_count' => $ratings[$product->id]['reviews_count'] ?? 0,
                ];
            })
            ->values()
            ->all();

        $paginator = new LengthAwarePaginator(
            $mappedItems,
            $total,
            $this->perPage,
            $page,
            ['path' => url('/urunler'), 'pageName' => 'page']
        );

        return view('livewire.storefront.products-page', [
            'products' => $mappedItems,
            'paginator' => $paginator,
        ])->layoutData([
            'title' => 'Ürünler',
            'description' => 'ExportDepo kataloğundaki tüm ürünleri keşfedin, filtreleyin ve karşılaştırın.',
        ]);
    }
}
