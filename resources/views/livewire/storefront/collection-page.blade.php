{{--
    Kategori listeleme sayfası (PLP) — Phase 4b.

    Akış: kompakt koleksiyon başlığı -> sol sticky filtre sütunu + sağ ürün ızgarası.
    Filtreler (arama, kategori, varyant özellik/değer) mevcut Livewire API'leri
    (wire:model + clearFilters) ile çalışır; ürünler ortak `product-grid` partial'ı
    üzerinden Phase 2 ürün kartlarıyla çizilir.
    Mobilde filtreler Alpine paneliyle açılır/kapanır.
--}}
<div x-data="{ mobileFiltersOpen: false, mobileSortOpen: false }" @keydown.escape.window="mobileFiltersOpen = false; mobileSortOpen = false">
    {{-- Koleksiyon başlık şeridi --}}
    <section>
        <div class="anim-fade-up mx-auto max-w-7xl px-4 py-10 sm:px-6 sm:py-14 lg:px-8">
            {{-- Breadcrumb (WCAG 2.4.8) - TAŞINDI: artık sonuçlar sütununda --}}

            <div class="mt-4 grid gap-6 md:grid-cols-[minmax(0,1fr)_16rem] md:items-center">
                <div>
                    <p class="mb-2 text-sm font-semibold uppercase tracking-widest text-indigo-600 dark:text-indigo-400">Koleksiyon</p>
                    <h1 class="text-3xl font-extrabold tracking-tight sm:text-4xl text-optical-lg text-slate-900 dark:text-white">{{ $collection['name'] }}</h1>
                    <p class="mt-3 max-w-2xl text-slate-600 dark:text-slate-300">{{ $collection['description'] }}</p>
                </div>

                @if ($collection['image_url'])
                    <img src="{{ $collection['image_url'] }}"
                         alt="{{ $collection['name'] }}"
                         loading="lazy"
                         decoding="async"
                         width="800"
                         height="600"
                         class="aspect-4/3 w-full rounded-2xl object-cover shadow-2xl">
                @endif
            </div>
        </div>
    </section>

    {{-- Aktif filtre sayısını hesapla (başlık satırında rozet için) --}}
    @php
        $activeOptionFilterCount = 0;
        foreach ($optionFilters as $activeValues) {
            foreach ((array) $activeValues as $activeChecked) {
                if ($activeChecked !== false && $activeChecked !== null && $activeChecked !== '') {
                    $activeOptionFilterCount++;
                }
            }
        }
        $activeBrandFilterCount = 0;
        foreach ($brandFilters as $activeChecked) {
            if ($activeChecked !== false && $activeChecked !== null && $activeChecked !== '') {
                $activeBrandFilterCount++;
            }
        }
        $activeTagFilterCount = 0;
        foreach ($tagFilters as $activeChecked) {
            if ($activeChecked !== false && $activeChecked !== null && $activeChecked !== '') {
                $activeTagFilterCount++;
            }
        }
        $activeFilterCount = (int) filled($searchTerm) + (int) (bool) $selectedCategoryId + $activeBrandFilterCount + $activeTagFilterCount + $activeOptionFilterCount + count(array_filter($attributeFilters));
    @endphp

    <div class="stagger-in mx-auto max-w-7xl px-4 pt-10 pb-4 sm:py-10 sm:px-6 lg:px-8">

        <div class="grid gap-8 lg:grid-cols-[15rem_minmax(0,1fr)]">
            {{-- Sol: filtre sütunu (sadece masaüstü) --}}
            <aside id="plp-filters" class="hidden lg:block lg:sticky lg:top-32 lg:self-start">
                <div class="liquid-glass-card p-5">
                    <div class="mb-4 flex items-center justify-between">
                        <h2 class="font-bold text-slate-900 dark:text-white text-optical-base">{{ __('storefront.filters.label') }}</h2>
                        <button type="button"
                                wire:click="clearFilters"
                                class="text-xs font-semibold text-indigo-600 transition-colors hover:text-indigo-700 dark:text-indigo-400 dark:hover:text-indigo-300 motion-fast active:scale-95">
                            {{ __('storefront.filters.clear') }}
                        </button>
                    </div>

                    {{-- Arama --}}
                    <div class="mb-5">
                        <div class="relative liquid-glass-card overflow-hidden transition-all focus-within:ring-2 focus-within:ring-indigo-500/40">
                            <input id="plp-search"
                                   type="text"
                                   wire:model.live.debounce.300ms="searchTerm"
                                   placeholder="{{ __('storefront.filters.search_placeholder') }}"
                                   aria-label="{{ __('storefront.filters.search_aria') }}"
                                   class="block w-full border-0 bg-transparent py-2.5 pl-10 pr-4 text-sm text-slate-900 placeholder:text-slate-500 focus:border-0 focus:outline-none focus:ring-0 dark:text-slate-100 dark:placeholder:text-slate-400" />
                            <svg xmlns="http://www.w3.org/2000/svg" class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-500 dark:text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
                            </svg>
                        </div>
                    </div>

                    {{-- Kategori --}}
                    @if (!empty($categories))
                        <details class="group mb-4 overflow-hidden liquid-glass-card transition-all" open>
                            <summary class="flex cursor-pointer select-none items-center justify-between px-3.5 py-2.5 text-sm font-bold text-slate-900 transition-colors hover:bg-white/40 hover:text-indigo-600 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-indigo-500/40 dark:text-white dark:hover:bg-white/5 dark:hover:text-indigo-400 [&::-webkit-details-marker]:hidden">
                                <h3 class="text-optical-sm">{{ __('storefront.filters.categories') }}</h3>
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 shrink-0 text-slate-500 dark:text-slate-400 transition-transform group-open:rotate-180" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                                </svg>
                            </summary>
                            <fieldset class="space-y-2 border-t border-white/50 px-3.5 py-3 dark:border-white/10 max-h-56 overflow-y-auto filter-scroll">
                                <legend class="sr-only">{{ __('storefront.filters.categories') }}</legend>
                                <label for="plp-category-all" class="flex cursor-pointer items-center gap-2.5 rounded-lg px-1 py-0.5 text-sm text-slate-700 transition-colors hover:text-indigo-600 dark:text-slate-300 dark:hover:text-indigo-400">
                                    <input type="radio"
                                           id="plp-category-all"
                                           wire:model.live="selectedCategoryId"
                                           value=""
                                           class="h-4 w-4 border-slate-300 text-indigo-600 focus:ring-indigo-500 dark:border-slate-500 dark:bg-slate-800" />
                                    <span>{{ __('storefront.filters.all_categories') }}</span>
                                </label>
                                @foreach ($categories as $category)
                                    <label for="plp-category-{{ $category['id'] }}" class="flex cursor-pointer items-center gap-2.5 rounded-lg px-1 py-0.5 text-sm text-slate-700 transition-colors hover:text-indigo-600 dark:text-slate-300 dark:hover:text-indigo-400">
                                        <input type="radio"
                                               id="plp-category-{{ $category['id'] }}"
                                               wire:model.live="selectedCategoryId"
                                               value="{{ $category['id'] }}"
                                               class="h-4 w-4 border-slate-300 text-indigo-600 focus:ring-indigo-500 dark:border-slate-500 dark:bg-slate-800" />
                                        <span>{{ $category['name'] }}</span>
                                    </label>
                                @endforeach
                            </fieldset>
                        </details>
                    @endif

                    {{-- Marka — koleksiyon ürünlerindeki markalar; çoklu seçim (OR),
                         varyant gruplarıyla aynı başlangıçta kapalı accordion --}}
                    @if (!empty($brands))
                        <details class="group mb-4 overflow-hidden liquid-glass-card transition-all" open>
                            <summary class="flex cursor-pointer select-none items-center justify-between px-3.5 py-2.5 text-sm font-bold text-slate-900 transition-colors hover:bg-white/40 hover:text-indigo-600 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-indigo-500/40 dark:text-white dark:hover:bg-white/5 dark:hover:text-indigo-400 [&::-webkit-details-marker]:hidden">
                                <h3 class="text-optical-sm">{{ __('storefront.filters.brands') }}</h3>
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 shrink-0 text-slate-500 dark:text-slate-400 transition-transform group-open:rotate-180" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                                </svg>
                            </summary>
                            <div class="space-y-2 border-t border-white/50 px-3.5 py-3 dark:border-white/10 max-h-56 overflow-y-auto filter-scroll">
                                @foreach ($brands as $brand)
                                    <label for="plp-brand-{{ $brand['key'] }}" class="flex cursor-pointer items-center gap-2.5 rounded-lg px-1 py-0.5 text-sm text-slate-700 transition-colors hover:text-indigo-600 dark:text-slate-300 dark:hover:text-indigo-400">
                                        <input type="checkbox"
                                               id="plp-brand-{{ $brand['key'] }}"
                                               wire:model.live="brandFilters.{{ $brand['key'] }}"
                                               class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 dark:border-slate-500 dark:bg-slate-800" />
                                        <span>{{ $brand['name'] }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </details>
                    @endif

                    {{-- Etiketler — koleksiyon ürünlerindeki etiketler; çoklu seçim (OR),
                         varyant gruplarıyla aynı başlangıçta kapalı accordion --}}
                    @if (!empty($tags))
                        <details class="group mb-4 overflow-hidden liquid-glass-card transition-all">
                            <summary class="flex cursor-pointer select-none items-center justify-between px-3.5 py-2.5 text-sm font-bold text-slate-900 transition-colors hover:bg-white/40 hover:text-indigo-600 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-indigo-500/40 dark:text-white dark:hover:bg-white/5 dark:hover:text-indigo-400 [&::-webkit-details-marker]:hidden">
                                <h3 class="text-optical-sm">{{ __('storefront.filters.tags') }}</h3>
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 shrink-0 text-slate-500 dark:text-slate-400 transition-transform group-open:rotate-180" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                                </svg>
                            </summary>
                            <div class="space-y-2 border-t border-white/50 px-3.5 py-3 dark:border-white/10 max-h-56 overflow-y-auto filter-scroll">
                                @foreach ($tags as $tag)
                                    <label for="plp-tag-{{ $tag['key'] }}" class="flex cursor-pointer items-center gap-2.5 rounded-lg px-1 py-0.5 text-sm text-slate-700 transition-colors hover:text-indigo-600 dark:text-slate-300 dark:hover:text-indigo-400">
                                        <input type="checkbox"
                                               id="plp-tag-{{ $tag['key'] }}"
                                               wire:model.live="tagFilters.{{ $tag['key'] }}"
                                               class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 dark:border-slate-500 dark:bg-slate-800" />
                                        <span>{{ $tag['value'] }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </details>
                    @endif

                    {{-- Varyant seçenekleri (Renk, Beden …) — aynı ada sahip option'lar tek grupta
                         birleşir; her grup başlangıçta kapalı açılır menüdür (accordion).
                         Koleksiyonda hiç değeri olmayan grup zaten listelenmez. --}}
                    @foreach ($options as $option)
                        <details wire:key="plp-option-group-{{ $option['key'] }}" class="group liquid-glass-card mb-4 overflow-hidden transition-all">
                            <summary class="flex cursor-pointer select-none items-center justify-between px-4 py-3 text-sm font-bold text-slate-900 transition-colors hover:bg-white/40 hover:text-indigo-600 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-indigo-500/40 dark:text-white dark:hover:bg-white/5 dark:hover:text-indigo-400 [&::-webkit-details-marker]:hidden">
                                <h3 class="text-optical-sm">{{ $option['name'] }}</h3>
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 shrink-0 text-slate-500 dark:text-slate-400 transition-transform group-open:rotate-180" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                                </svg>
                            </summary>
                            <div class="space-y-2 border-t border-white/50 px-4 py-3 dark:border-white/10 max-h-56 overflow-y-auto filter-scroll">
                                @foreach ($option['values'] as $value)
                                    <label for="plp-option-{{ $option['key'] }}-{{ $value['key'] }}"
                                           class="flex cursor-pointer items-center gap-2.5 rounded-lg px-1 py-0.5 text-sm text-slate-700 transition-colors hover:text-indigo-600 dark:text-slate-300 dark:hover:text-indigo-400">
                                        <input type="checkbox"
                                               id="plp-option-{{ $option['key'] }}-{{ $value['key'] }}"
                                               wire:model.live="optionFilters.{{ $option['key'] }}.{{ $value['key'] }}"
                                               class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 dark:border-slate-500 dark:bg-slate-800" />
                                        <span>{{ $value['label'] }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </details>
                    @endforeach

                    {{-- Filterable ürün öznitelikleri --}}
                    @if (!empty($attributeFilterOptions))
                        <div class="mb-5">
                            <h3 class="mb-1.5 text-sm font-medium text-slate-700 dark:text-slate-300 text-optical-sm">{{ __('storefront.filters.attributes') }}</h3>
                            @foreach ($attributeFilterOptions as $attributeOption)
                                <label for="plp-attr-{{ $attributeOption['handle'] }}" class="mb-1 block text-xs font-semibold text-slate-500 dark:text-slate-400">{{ $attributeOption['name'] }}</label>
                                <div class="liquid-glass-card mb-3">
                                    <select id="plp-attr-{{ $attributeOption['handle'] }}"
                                            wire:model.live="attributeFilters.{{ $attributeOption['handle'] }}"
                                            class="block w-full py-2.5 px-3.5 text-sm text-slate-900 transition-colors placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500/40 dark:text-slate-100 last:mb-0">
                                        <option value="">{{ __('storefront.filters.all_categories') }}</option>
                                        @foreach ($attributeOption['values'] as $attributeValue)
                                            <option value="{{ $attributeValue }}">{{ $attributeValue }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </aside>

            {{-- Sağ: sonuçlar --}}
            <div class="min-w-0">
                {{-- Breadcrumb + Başlık satırı: Ekmek kırıntısı + Koleksiyon ürünleri + sayısı + mobil ikon butonlar + masaüstü sıralama --}}
                <div class="mb-6">
                    {{-- Ekmek Kırıntısı (Breadcrumb) - WCAG 2.4.8 --}}
                    <nav aria-label="{{ __('storefront.breadcrumb.aria_label') }}" class="mb-4">
                        <ol class="flex flex-wrap items-center gap-x-2 gap-y-1 text-sm" role="list">
                            <li class="inline-flex items-center gap-2">
                                <a href="{{ url('/') }}" wire:navigate class="inline-flex items-center gap-1.5 text-slate-600 transition-colors hover:text-slate-900 dark:text-slate-300 dark:hover:text-white">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                                    </svg>
                                    <span>{{ __('storefront.breadcrumb.home') }}</span>
                                </a>
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 shrink-0 text-slate-400 dark:text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" /></svg>
                            </li>
                            <li class="inline-flex items-center gap-2">
                                <a href="{{ url('/koleksiyonlar') }}" wire:navigate class="text-slate-600 transition-colors hover:text-slate-900 dark:text-slate-300 dark:hover:text-white">{{ __('storefront.breadcrumb.collections') }}</a>
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 shrink-0 text-slate-400 dark:text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" /></svg>
                            </li>
                            <li aria-current="page" class="min-w-0 truncate font-medium text-slate-900 dark:text-white">{{ $collection['name'] }}</li>
                        </ol>
                    </nav>

                    {{-- Başlık satırı --}}
                    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
                        <div class="flex items-baseline flex-wrap gap-2">
                            <h2 class="text-2xl font-bold text-slate-900 dark:text-white text-optical-base">{{ __('storefront.collection.products_title', ['name' => $collection['name']]) }}</h2>
                            <span class="font-normal text-base sm:text-lg text-slate-500 dark:text-slate-400">{{ __('storefront.collection.count_inline', ['count' => count($products)]) }}</span>
                        </div>

                        {{-- Mobil: Filtreler ve Sıralama ikon butonları --}}
                        <div class="ml-auto flex shrink-0 items-center gap-2 lg:hidden">
                            {{-- Filtreler İkon Butonu --}}
                            <button type="button"
                                    @click="mobileFiltersOpen = true; mobileSortOpen = false"
                                    :aria-expanded="mobileFiltersOpen"
                                    aria-controls="plp-filters-modal"
                                    aria-label="{{ __('storefront.filters.label') }}"
                                    class="relative inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-xl liquid-glass text-slate-700 transition-colors hover:bg-slate-100 dark:text-slate-200 dark:hover:bg-slate-800">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z" />
                                </svg>
                                @if ($activeFilterCount > 0)
                                    <span class="absolute -top-1 -right-1 inline-flex h-5 min-w-5 items-center justify-center rounded-full bg-indigo-600 px-1.5 text-xs font-bold text-white">{{ $activeFilterCount }}</span>
                                @endif
                            </button>

                            {{-- Sıralama İkon Butonu --}}
                            <button type="button"
                                    @click="mobileSortOpen = true; mobileFiltersOpen = false"
                                    :aria-expanded="mobileSortOpen"
                                    aria-controls="plp-sort-modal"
                                    aria-label="{{ __('storefront.sort.aria_label') ?? 'Sıralama' }}"
                                    class="relative inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-xl liquid-glass text-slate-700 transition-colors hover:bg-slate-100 dark:text-slate-200 dark:hover:bg-slate-800">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M7 16V4m0 0L3 8m4-4l4 4m6 0v12m0 0l4-4m-4 4l-4-4" />
                                </svg>
                                @if ($sortBy !== 'default')
                                    <span class="absolute -top-1 -right-1 h-2 w-2 rounded-full bg-indigo-600"></span>
                                @endif
                            </button>
                        </div>

                        {{-- Masaüstü: Sıralama dropdown (yeni bileşen) --}}
                        <div class="hidden lg:block">
                            <x-storefront.sort-dropdown :sort-by="$sortBy" wire-model="sortBy" />
                        </div>
                    </div>
                </div>

                {{-- Aktif filtre rozetleri --}}
                @php
                    $selectedCategory = $selectedCategoryId ? collect($categories)->firstWhere('id', (int) $selectedCategoryId) : null;
                    $activeFilterChips = [];
                    foreach ($brandFilters as $chipBrandKey => $chipChecked) {
                        if ($chipChecked === false || $chipChecked === null || $chipChecked === '') {
                            continue;
                        }
                        $chipBrand = collect($brands)->firstWhere('key', (string) $chipBrandKey);
                        $activeFilterChips[] = [
                            'icon' => '✨',
                            'label' => $chipBrand['name'] ?? $chipBrandKey,
                            'path' => 'brandFilters.'.$chipBrandKey,
                            'clear' => false,
                        ];
                    }
                    foreach ($tagFilters as $chipTagKey => $chipChecked) {
                        if ($chipChecked === false || $chipChecked === null || $chipChecked === '') {
                            continue;
                        }
                        $chipTag = collect($tags)->firstWhere('key', (string) $chipTagKey);
                        $activeFilterChips[] = [
                            'icon' => '🔖',
                            'label' => $chipTag['value'] ?? $chipTagKey,
                            'path' => 'tagFilters.'.$chipTagKey,
                            'clear' => false,
                        ];
                    }
                    foreach ($optionFilters as $chipGroupKey => $chipValues) {
                        $chipGroup = collect($options)->firstWhere('key', (string) $chipGroupKey);
                        foreach ((array) $chipValues as $chipValueKey => $chipChecked) {
                            if ($chipChecked === false || $chipChecked === null || $chipChecked === '') {
                                continue;
                            }
                            $chipValue = collect($chipGroup['values'] ?? [])->firstWhere('key', (string) $chipValueKey);
                            $activeFilterChips[] = [
                                'icon' => '⚙️',
                                'label' => ($chipGroup['name'] ?? $chipGroupKey).': '.($chipValue['label'] ?? $chipValueKey),
                                'path' => 'optionFilters.'.$chipGroupKey.'.'.$chipValueKey,
                                'clear' => false,
                            ];
                        }
                    }
                    foreach ($attributeFilters as $chipHandle => $chipValue) {
                        if (! filled($chipValue)) {
                            continue;
                        }
                        $chipAttribute = collect($attributeFilterOptions)->firstWhere('handle', $chipHandle);
                        $activeFilterChips[] = [
                            'icon' => '🏷️',
                            'label' => ($chipAttribute['name'] ?? $chipHandle).': '.$chipValue,
                            'path' => 'attributeFilters.'.$chipHandle,
                            'clear' => null,
                        ];
                    }
                @endphp
                @if (filled($searchTerm) || $selectedCategory || $activeFilterChips)
                    <div class="mb-5 flex flex-wrap items-center gap-2">
                        @if (filled($searchTerm))
                            <button type="button" wire:click="$set('searchTerm', '')" class="chip-close inline-flex items-center gap-1.5 rounded-full border border-indigo-200 bg-white px-3 py-1.5 text-xs font-semibold text-indigo-700 shadow-md transition-colors hover:bg-indigo-50 dark:border-indigo-500/40 dark:hover:bg-indigo-500/10">
                                🔍 «{{ $searchTerm }}»<span aria-hidden="true">✕</span>
                            </button>
                        @endif
                        @if ($selectedCategory)
                            <button type="button" wire:click="$set('selectedCategoryId', null)" class="chip-close inline-flex items-center gap-1.5 rounded-full border border-indigo-200 bg-white px-3 py-1.5 text-xs font-semibold text-indigo-700 shadow-md transition-colors hover:bg-indigo-50 dark:border-indigo-500/40 dark:hover:bg-indigo-500/10">
                                🏷️ {{ $selectedCategory['name'] }}<span aria-hidden="true">✕</span>
                            </button>
                        @endif
                        @foreach ($activeFilterChips as $chip)
                            <button type="button" wire:click="$set('{{ $chip['path'] }}', {{ $chip['clear'] === false ? 'false' : 'null' }})" class="chip-close inline-flex items-center gap-1.5 rounded-full border border-indigo-200 bg-white px-3 py-1.5 text-xs font-semibold text-indigo-700 shadow-md transition-colors hover:bg-indigo-50 dark:border-indigo-500/40 dark:hover:bg-indigo-500/10">
                                {{ $chip['icon'] }} {{ $chip['label'] }}<span aria-hidden="true">✕</span>
                            </button>
                        @endforeach
                    </div>
                @endif

                <x-cart-alert :message="$cartError" />

                @if (empty($products))
                    <x-empty-state icon="🔍"
                                   title="Bu filtrelerle ürün bulunamadı"
                                   description="Filtreleri gevşetmeyi deneyin.">
                        <x-button variant="outline" size="sm" wire:click="clearFilters">Filtreleri Temizle</x-button>
                    </x-empty-state>
                @else
                    @include('livewire.storefront.partials.product-grid', [
                        'gridProducts' => $products,
                        'wishlistIds' => $wishlistIds,
                        'gridClasses' => 'grid grid-cols-2 gap-3 sm:gap-6 sm:grid-cols-2 xl:grid-cols-4',
                    ])
                @endif
            </div>
        </div>
    </div>

    {{-- Filtreler Modalı (Mobil) --}}
    <template x-teleport="body">
        <div id="plp-filters-modal"
             x-show="mobileFiltersOpen"
             x-cloak
             x-transition.opacity
             @click.self="mobileFiltersOpen = false"
             role="dialog"
             aria-modal="true"
             aria-label="{{ __('storefront.filters.label') }}"
             class="fixed inset-0 z-50 flex items-end justify-center bg-slate-950/60 px-4 pb-4 lg:hidden">
            <div x-show="mobileFiltersOpen"
                 x-cloak
                 x-transition
                 @click.stop
                 class="w-full max-w-lg max-h-[85dvh] liquid-glass-card rounded-3xl border border-white/70 bg-white/95 dark:border-white/15 dark:bg-slate-900/95 shadow-2xl backdrop-blur-2xl flex flex-col">
                {{-- Modal Header --}}
                <div class="flex items-center justify-between p-4 border-b border-slate-200/70 dark:border-white/10">
                    <h3 class="text-lg font-bold text-slate-900 dark:text-white">{{ __('storefront.filters.label') }}</h3>
                    <div class="flex items-center gap-2">
                        @if ($activeFilterCount > 0)
                            <button type="button"
                                    wire:click="clearFilters"
                                    @click="mobileFiltersOpen = false"
                                    class="text-xs font-semibold text-indigo-600 transition-colors hover:text-indigo-700 dark:text-indigo-400 dark:hover:text-indigo-300 motion-fast active:scale-95 inline-flex">
                                {{ __('storefront.filters.clear') }}
                            </button>
                        @endif
                        <button type="button"
                                @click="mobileFiltersOpen = false"
                                aria-label="Filtreleri kapat"
                                class="inline-flex h-10 w-10 items-center justify-center rounded-xl text-slate-500 transition-colors hover:bg-slate-100 dark:text-slate-400 dark:hover:bg-slate-800">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>
                </div>

                {{-- Modal Body: Filtre kontrolleri --}}
                <div class="flex-1 overflow-y-auto p-4 space-y-5 max-h-[70dvh]">
                    {{-- Arama --}}
                    <div class="relative liquid-glass-card overflow-hidden transition-all focus-within:ring-2 focus-within:ring-indigo-500/40">
                        <input id="plp-search-mobile"
                               type="text"
                               wire:model.live.debounce.300ms="searchTerm"
                               placeholder="{{ __('storefront.filters.search_placeholder') }}"
                               aria-label="{{ __('storefront.filters.search_aria') }}"
                               class="block w-full border-0 bg-transparent py-2.5 pl-10 pr-4 text-sm text-slate-900 placeholder:text-slate-500 focus:border-0 focus:outline-none focus:ring-0 dark:text-slate-100 dark:placeholder:text-slate-400" />
                        <svg xmlns="http://www.w3.org/2000.svg" class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-500 dark:text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
                        </svg>
                    </div>

                    {{-- Kategori --}}
                    @if (!empty($categories))
                        <details class="group overflow-hidden liquid-glass-card transition-all">
                            <summary class="flex cursor-pointer select-none items-center justify-between px-3.5 py-2.5 text-sm font-bold text-slate-900 transition-colors hover:bg-white/40 hover:text-indigo-600 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-indigo-500/40 dark:text-white dark:hover:bg-white/5 dark:hover:text-indigo-400 [&::-webkit-details-marker]:hidden">
                                <h3 class="text-optical-sm">{{ __('storefront.filters.categories') }}</h3>
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 shrink-0 text-slate-500 dark:text-slate-400 transition-transform group-open:rotate-180" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                                </svg>
                            </summary>
                            <fieldset class="space-y-2 border-t border-white/50 px-3.5 py-3 dark:border-white/10 max-h-56 overflow-y-auto filter-scroll">
                                <legend class="sr-only">{{ __('storefront.filters.categories') }}</legend>
                                <label for="plp-category-mobile-all" class="flex cursor-pointer items-center gap-2.5 rounded-lg px-1 py-0.5 text-sm text-slate-700 transition-colors hover:text-indigo-600 dark:text-slate-300 dark:hover:text-indigo-400">
                                    <input type="radio"
                                           id="plp-category-mobile-all"
                                           wire:model.live="selectedCategoryId"
                                           value=""
                                           class="h-4 w-4 border-slate-300 text-indigo-600 focus:ring-indigo-500 dark:border-slate-500 dark:bg-slate-800" />
                                    <span>{{ __('storefront.filters.all_categories') }}</span>
                                </label>
                                @foreach ($categories as $category)
                                    <label for="plp-category-mobile-{{ $category['id'] }}" class="flex cursor-pointer items-center gap-2.5 rounded-lg px-1 py-0.5 text-sm text-slate-700 transition-colors hover:text-indigo-600 dark:text-slate-300 dark:hover:text-indigo-400">
                                        <input type="radio"
                                               id="plp-category-mobile-{{ $category['id'] }}"
                                               wire:model.live="selectedCategoryId"
                                               value="{{ $category['id'] }}"
                                               class="h-4 w-4 border-slate-300 text-indigo-600 focus:ring-indigo-500 dark:border-slate-500 dark:bg-slate-800" />
                                        <span>{{ $category['name'] }}</span>
                                    </label>
                                @endforeach
                            </fieldset>
                        </details>
                    @endif

                    {{-- Marka --}}
                    @if (!empty($brands))
                        <details class="group overflow-hidden liquid-glass-card transition-all">
                            <summary class="flex cursor-pointer select-none items-center justify-between px-3.5 py-2.5 text-sm font-bold text-slate-900 transition-colors hover:bg-white/40 hover:text-indigo-600 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-indigo-500/40 dark:text-white dark:hover:bg-white/5 dark:hover:text-indigo-400 [&::-webkit-details-marker]:hidden">
                                <h3 class="text-optical-sm">{{ __('storefront.filters.brands') }}</h3>
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 shrink-0 text-slate-500 dark:text-slate-400 transition-transform group-open:rotate-180" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                                </svg>
                            </summary>
                            <div class="space-y-2 border-t border-white/50 px-3.5 py-3 dark:border-white/10 max-h-56 overflow-y-auto filter-scroll">
                                @foreach ($brands as $brand)
                                    <label for="plp-brand-mobile-{{ $brand['key'] }}" class="flex cursor-pointer items-center gap-2.5 rounded-lg px-1 py-0.5 text-sm text-slate-700 transition-colors hover:text-indigo-600 dark:text-slate-300 dark:hover:text-indigo-400">
                                        <input type="checkbox"
                                               id="plp-brand-mobile-{{ $brand['key'] }}"
                                               wire:model.live="brandFilters.{{ $brand['key'] }}"
                                               class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 dark:border-slate-500 dark:bg-slate-800" />
                                        <span>{{ $brand['name'] }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </details>
                    @endif

                    {{-- Etiketler --}}
                    @if (!empty($tags))
                        <details class="group overflow-hidden liquid-glass-card transition-all">
                            <summary class="flex cursor-pointer select-none items-center justify-between px-3.5 py-2.5 text-sm font-bold text-slate-900 transition-colors hover:bg-white/40 hover:text-indigo-600 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-indigo-500/40 dark:text-white dark:hover:bg-white/5 dark:hover:text-indigo-400 [&::-webkit-details-marker]:hidden">
                                <h3 class="text-optical-sm">{{ __('storefront.filters.tags') }}</h3>
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 shrink-0 text-slate-500 dark:text-slate-400 transition-transform group-open:rotate-180" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                                </svg>
                            </summary>
                            <div class="space-y-2 border-t border-white/50 px-3.5 py-3 dark:border-white/10 max-h-56 overflow-y-auto filter-scroll">
                                @foreach ($tags as $tag)
                                    <label for="plp-tag-mobile-{{ $tag['key'] }}" class="flex cursor-pointer items-center gap-2.5 rounded-lg px-1 py-0.5 text-sm text-slate-700 transition-colors hover:text-indigo-600 dark:text-slate-300 dark:hover:text-indigo-400">
                                        <input type="checkbox"
                                               id="plp-tag-mobile-{{ $tag['key'] }}"
                                               wire:model.live="tagFilters.{{ $tag['key'] }}"
                                               class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 dark:border-slate-500 dark:bg-slate-800" />
                                        <span>{{ $tag['value'] }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </details>
                    @endif

                    {{-- Varyant seçenekleri --}}
                    @foreach ($options as $option)
                        <details wire:key="plp-option-group-mobile-{{ $option['key'] }}" class="group liquid-glass-card overflow-hidden transition-all">
                            <summary class="flex cursor-pointer select-none items-center justify-between px-4 py-3 text-sm font-bold text-slate-900 transition-colors hover:bg-white/40 hover:text-indigo-600 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-indigo-500/40 dark:text-white dark:hover:bg-white/5 dark:hover:text-indigo-400 [&::-webkit-details-marker]:hidden">
                                <h3 class="text-optical-sm">{{ $option['name'] }}</h3>
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 shrink-0 text-slate-500 dark:text-slate-400 transition-transform group-open:rotate-180" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                                </svg>
                            </summary>
                            <div class="space-y-2 border-t border-white/50 px-4 py-3 dark:border-white/10 max-h-56 overflow-y-auto filter-scroll">
                                @foreach ($option['values'] as $value)
                                    <label for="plp-option-mobile-{{ $option['key'] }}-{{ $value['key'] }}"
                                           class="flex cursor-pointer items-center gap-2.5 rounded-lg px-1 py-0.5 text-sm text-slate-700 transition-colors hover:text-indigo-600 dark:text-slate-300 dark:hover:text-indigo-400">
                                        <input type="checkbox"
                                               id="plp-option-mobile-{{ $option['key'] }}-{{ $value['key'] }}"
                                               wire:model.live="optionFilters.{{ $option['key'] }}.{{ $value['key'] }}"
                                               class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 dark:border-slate-500 dark:bg-slate-800" />
                                        <span>{{ $value['label'] }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </details>
                    @endforeach

                    {{-- Filterable ürün öznitelikleri --}}
                    @if (!empty($attributeFilterOptions))
                        <div>
                            <h3 class="mb-1.5 text-sm font-medium text-slate-700 dark:text-slate-300 text-optical-sm">{{ __('storefront.filters.attributes') }}</h3>
                            @foreach ($attributeFilterOptions as $attributeOption)
                                <label for="plp-attr-mobile-{{ $attributeOption['handle'] }}" class="mb-1 block text-xs font-semibold text-slate-500 dark:text-slate-400">{{ $attributeOption['name'] }}</label>
                                <div class="liquid-glass-card mb-3">
                                    <select id="plp-attr-mobile-{{ $attributeOption['handle'] }}"
                                            wire:model.live="attributeFilters.{{ $attributeOption['handle'] }}"
                                            class="block w-full py-2.5 px-3.5 text-sm text-slate-900 transition-colors placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500/40 dark:text-slate-100 last:mb-0">
                                        <option value="">{{ __('storefront.filters.all_categories') }}</option>
                                        @foreach ($attributeOption['values'] as $attributeValue)
                                            <option value="{{ $attributeValue }}">{{ $attributeValue }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

                {{-- Modal Footer: Sonuçları Göster --}}
                <div class="p-4 border-t border-slate-200/70 dark:border-white/10">
                    <button type="button"
                            @click="mobileFiltersOpen = false"
                            class="block w-full rounded-xl bg-indigo-600 px-4 py-3 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-indigo-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-slate-950 active:scale-95">
                        Sonuçları Göster
                    </button>
                </div>
            </div>
        </div>
    </template>

    {{-- Sıralama Modalı (Mobil) --}}
    <template x-teleport="body">
        <div id="plp-sort-modal"
             x-show="mobileSortOpen"
             x-cloak
             x-transition.opacity
             @click.self="mobileSortOpen = false"
             role="dialog"
             aria-modal="true"
             aria-label="{{ __('storefront.sort.aria_label') ?? 'Sıralama' }}"
             class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 px-4 lg:hidden">
            <div x-show="mobileSortOpen"
                 x-cloak
                 x-transition
                 @click.stop
                 class="w-full max-w-lg liquid-glass-card rounded-3xl border border-white/70 bg-white/95 dark:border-white/15 dark:bg-slate-900/95 shadow-2xl backdrop-blur-2xl">
                {{-- Modal Header --}}
                <div class="flex items-center justify-between p-4 border-b border-slate-200/70 dark:border-white/10">
                    <h3 class="text-lg font-bold text-slate-900 dark:text-white">{{ __('storefront.sort.aria_label') ?? 'Sıralama' }}</h3>
                    <button type="button"
                            @click="mobileSortOpen = false"
                            aria-label="Sıralamayı kapat"
                            class="inline-flex h-10 w-10 items-center justify-center rounded-xl text-slate-500 transition-colors hover:bg-slate-100 dark:text-slate-400 dark:hover:bg-slate-800">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                {{-- Modal Body: Sıralama seçenekleri --}}
                <div class="p-4 space-y-1">
                    @php
                        $sortOptions = [
                            'default' => __('storefront.sort.default'),
                            'newest' => __('storefront.sort.newest'),
                            'price_asc' => __('storefront.sort.price_asc'),
                            'price_desc' => __('storefront.sort.price_desc'),
                        ];
                    @endphp
                    @foreach ($sortOptions as $value => $label)
                        <button type="button"
                                wire:click="$set('sortBy', '{{ $value }}')"
                                @click="mobileSortOpen = false"
                                class="w-full min-h-11 flex items-center justify-between px-4 py-3 rounded-xl text-left text-sm font-medium text-slate-700 transition-colors motion-fast hover:bg-slate-100 dark:text-slate-200 dark:hover:bg-slate-800 {{ $sortBy === $value ? 'bg-indigo-50 text-indigo-700 dark:bg-indigo-900/30 dark:text-indigo-300' : '' }}">
                            <span>{{ $label }}</span>
                            @if ($sortBy === $value)
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 shrink-0 text-indigo-600 dark:text-indigo-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                </svg>
                            @endif
                        </button>
                    @endforeach
                </div>
            </div>
        </div>
    </template>
</div>