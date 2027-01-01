# Phase 3 Implementation Plan: Category PLP Upgrade

## Tasks

### 1. Create InteractsWithProductFilters Trait ✅
- File: `app/Livewire/Storefront/Concerns/InteractsWithProductFilters.php`
- Extract common filter logic from CollectionPage and ProductsPage
- Add `#[Url(as: 'quick', except: [])] public array $quickFilters = [];`
- Implement `toggleQuickFilter(string $key): void`
- Implement normalization methods: `normalizeOptionFilters()`, `normalizeBrandFilters()`, `normalizeTagFilters()`, `normalizeQuickFilters()`
- Implement `applyQuickFilters(Collection $products, array $ratings): Collection`
- Implement `sortProducts(Collection $products, string $sortBy): Collection`
- Implement `resolveAllowedFilterableAttributes(?int $collectionId): Collection`

### 2. Update CollectionPage.php ✅
- Use `InteractsWithProductFilters` trait
- Remove duplicate normalization/sort methods
- Add `public bool $showQuickFilters = true;`
- Read `show_quick_filters` from `StorefrontCollectionSetting` in mount()
- Update `loadAttributeFilterOptions()` to use `resolveAllowedFilterableAttributes($collection->id)`
- Update `loadProducts()` to use `applyQuickFilters()`
- Update `clearFilters()` to reset `$this->quickFilters = []`

### 3. Update ProductsPage.php ✅
- Use `InteractsWithProductFilters` trait
- Remove duplicate normalization/sort methods
- Update `loadAttributeFilterOptions()` to use `resolveAllowedFilterableAttributes($this->selectedCategoryId)`
- Update `filteredProducts()` to use `applyQuickFilters()`
- Update `clearFilters()` to reset `$this->quickFilters = []`
- Add `strip` field to product mapping in `render()` using `ProductCardStripResolver::resolve()`

### 4. Create Quick Filters Blade Component ✅
- File: `resources/views/components/storefront/quick-filters.blade.php`
- Horizontal scrollable pill strip with 5 buttons
- Each button: h-8, rounded-full, px-3, text-xs sm:text-sm, motion-fast
- Inline 16x16px SVG icons + translated text
- Active state: aria-pressed="true", colored glass highlight
- Inactive state: aria-pressed="false", liquid-glass surface
- wire:click="toggleQuickFilter('{{ $key }}')"

### 5. Add Translations ✅
- `lang/tr/storefront.php` - add `quick_filters.*` keys
- `lang/en/storefront.php` - add `quick_filters.*` keys

### 6. Update Blade Views ✅
- `collection-page.blade.php`: Add `<x-storefront.quick-filters :active-filters="$quickFilters" />` when `$showQuickFilters === true`
- Update `$activeFilterCount` to include quickFilters count
- Add quick filter chips to active filter chips area
- `products-page.blade.php`: Add quick filters component
- Update `$activeFilterCount` to include quickFilters count
- Add quick filter chips to active filter chips area

### 7. Write Tests ✅
- File: `tests/Feature/Storefront/StorefrontPhaseThreePlpFiltersTest.php`
- Test StorefrontCollectionSetting.filterable_attribute_ids filtering
- Test show_quick_filters toggle
- Test toggleQuickFilter() for all 5 filter types
- Test clearFilters() clears quickFilters
- Test ProductsPage category-scoped filterable_attribute_ids

### 8. Verification ✅
- ✅ `npm run build` - Build successful
- ✅ `vendor/bin/pint --dirty` - Code style passes
- ✅ `php artisan test --filter=StorefrontPhaseThreePlpFiltersTest` - All 15 Phase 3 tests pass
- ✅ `php artisan test --filter=CollectionPageTest` - All 23 tests pass (no regressions)
- ✅ `php artisan test --filter=ProductsPageTest` - All 13 tests pass (no regressions)