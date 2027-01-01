{{--
    Üst Yatay Hızlı Filtre Çubuğu — Phase 3/4 (Trendyol yapısına hizalı).

    Tek satır: Sol sabit grup (Sırala + Filtrele, yalnızca $showMobileControls true ise, lg:hidden)
               + Sağ yatay kaydırılabilir şerit (5 hızlı filtre + Temizle).

    Alpine state: `compact` — sağ şerit kaydırıldığında soldaki haplar daralır (sadece ikon).
    @scroll.passive ile izlenir; `scrollLeft > 12` olduğunda `compact = true`.

    Props:
    - activeFilters (array): Aktif hızlı filtreler ['in_stock' => true, ...]
    - activeFilterCount (int): Toplam aktif filtre sayısı (Filtrele butonu rozeti için)
    - sortBy (string): Mevcut sıralama ('default' dışındaysa Sırala butonu vurgulu)
    - showMobileControls (bool): Sol sabit Sırala/Filtrele butonlarını göster (varsayılan false)
--}}
@props([
    'activeFilters' => [],
    'activeFilterCount' => 0,
    'sortBy' => 'default',
    'showMobileControls' => false,
])

@php
    $filters = [
        'in_stock' => [
            'label' => __('storefront.quick_filters.in_stock'),
            'aria_label' => __('storefront.quick_filters.aria_label.in_stock'),
            // Heroicons outline: o-check-circle.svg
            'icon' => '<svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5 lg:h-4 lg:w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" /></svg>',
            'active_color' => 'indigo',
            'active_border' => 'border-indigo-600 dark:border-indigo-400',
            'active_bg' => 'bg-indigo-100/90 dark:bg-indigo-900/40',
            'active_text' => 'text-indigo-700 dark:text-indigo-300',
            'inactive_bg' => 'bg-white/70 dark:bg-slate-800/70',
            'inactive_border' => 'border-transparent dark:border-white/10',
            'inactive_text' => 'text-slate-700 dark:text-slate-300',
        ],
        'free_shipping' => [
            'label' => __('storefront.quick_filters.free_shipping'),
            'aria_label' => __('storefront.quick_filters.aria_label.free_shipping'),
            // Heroicons outline: o-truck.svg
            'icon' => '<svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5 lg:h-4 lg:w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8.25 18.75a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m3 0h6m-9 0H3.375a1.125 1.125 0 0 1-1.125-1.125V14.25m17.25 4.5a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m3 0h1.125c.621 0 1.129-.504 1.09-1.124a17.902 17.902 0 0 0-3.213-9.193 2.056 2.056 0 0 0-1.58-.86H14.25M16.5 18.75h-2.25m0-11.177v-.958c0-.568-.422-1.048-.987-1.106a48.554 48.554 0 0 0-10.026 0 1.106 1.106 0 0 0-.987 1.106v7.635m12-6.677v6.677m0 4.5v-4.5m0 0h-12" /></svg>',
            'active_color' => 'emerald',
            'active_border' => 'border-emerald-600 dark:border-emerald-400',
            'active_bg' => 'bg-emerald-100/90 dark:bg-emerald-900/40',
            'active_text' => 'text-emerald-700 dark:text-emerald-300',
            'inactive_bg' => 'bg-white/70 dark:bg-slate-800/70',
            'inactive_border' => 'border-transparent dark:border-white/10',
            'inactive_text' => 'text-slate-700 dark:text-slate-300',
        ],
        'fast_shipping' => [
            'label' => __('storefront.quick_filters.fast_shipping'),
            'aria_label' => __('storefront.quick_filters.aria_label.fast_shipping'),
            // Heroicons outline: o-bolt.svg
            'icon' => '<svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5 lg:h-4 lg:w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m3.75 13.5 10.5-11.25L12 10.5h8.25L9.75 21.75 12 13.5H3.75Z" /></svg>',
            'active_color' => 'amber',
            'active_border' => 'border-amber-600 dark:border-amber-400',
            'active_bg' => 'bg-amber-100/90 dark:bg-amber-900/40',
            'active_text' => 'text-amber-700 dark:text-amber-300',
            'inactive_bg' => 'bg-white/70 dark:bg-slate-800/70',
            'inactive_border' => 'border-transparent dark:border-white/10',
            'inactive_text' => 'text-slate-700 dark:text-slate-300',
        ],
        'high_rated' => [
            'label' => __('storefront.quick_filters.high_rated'),
            'aria_label' => __('storefront.quick_filters.aria_label.high_rated'),
            // Heroicons outline: o-star.svg
            'icon' => '<svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5 lg:h-4 lg:w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M11.48 3.499a.562.562 0 0 1 1.04 0l2.125 5.111a.563.563 0 0 0 .475.345l5.518.442c.499.04.701.663.321.988l-4.204 3.602a.563.563 0 0 0-.182.557l1.285 5.385a.562.562 0 0 1-.84.61l-4.725-2.885a.562.562 0 0 0-.586 0L6.982 20.54a.562.562 0 0 1-.84-.61l1.285-5.386a.562.562 0 0 0-.182-.557l-4.204-3.602a.562.562 0 0 1 .321-.988l5.518-.442a.563.563 0 0 0 .475-.345L11.48 3.5Z" /></svg>',
            'active_color' => 'rose',
            'active_border' => 'border-rose-600 dark:border-rose-400',
            'active_bg' => 'bg-rose-100/90 dark:bg-rose-900/40',
            'active_text' => 'text-rose-700 dark:text-rose-300',
            'inactive_bg' => 'bg-white/70 dark:bg-slate-800/70',
            'inactive_border' => 'border-transparent dark:border-white/10',
            'inactive_text' => 'text-slate-700 dark:text-slate-300',
        ],
        'campaign' => [
            'label' => __('storefront.quick_filters.campaign'),
            'aria_label' => __('storefront.quick_filters.aria_label.campaign'),
            // Heroicons outline: o-tag.svg
            'icon' => '<svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5 lg:h-4 lg:w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9.568 3H5.25A2.25 2.25 0 0 0 3 5.25v4.318c0 .597.237 1.17.659 1.591l9.581 9.581c.699.699 1.78.872 2.607.33a18.095 18.095 0 0 0 5.223-5.223c.542-.827.369-1.908-.33-2.607L11.16 3.66A2.25 2.25 0 0 0 9.568 3Z" /><path d="M6 6h.008v.008H6V6Z" /></svg>',
            'active_color' => 'purple',
            'active_border' => 'border-purple-600 dark:border-purple-400',
            'active_bg' => 'bg-purple-100/90 dark:bg-purple-900/40',
            'active_text' => 'text-purple-700 dark:text-purple-300',
            'inactive_bg' => 'bg-white/70 dark:bg-slate-800/70',
            'inactive_border' => 'border-transparent dark:border-white/10',
            'inactive_text' => 'text-slate-700 dark:text-slate-300',
        ],
    ];

    $hasActiveQuickFilters = collect($activeFilters)->contains(fn ($v) => $v !== false && $v !== null && $v !== '');
    $hasActiveSort = $sortBy !== 'default';
    $hasActiveFilters = $activeFilterCount > 0;
    // Heroicons outline: o-check.svg
    $checkIcon = '<svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m4.5 12.75 6 6 9-13.5" /></svg>';
@endphp

<div
    x-data="{ compact: false }"
    class="flex items-center gap-1.5 py-0"
    role="group"
    aria-label="{{ __('storefront.quick_filters.aria_label.group') }}"
>

    {{-- Sol Sabit Grup: Sırala + Filtrele (lg:hidden, shrink-0, z-10) --}}
    @if ($showMobileControls)
    <div class="lg:hidden shrink-0 flex items-center gap-1.5 z-10">

        {{-- Sırala Butonu — Kompakt h-8 (32px), 44px dokunma genişliği (min-w-[44px]) --}}
        <button
            type="button"
            @click="$dispatch('open-sheet-mobile-sort')"
            aria-label="{{ __('storefront.sort.aria_label') }}"
            aria-expanded="false"
            aria-controls="plp-sort-modal"
            class="h-8 min-w-[44px] rounded-full border liquid-glass inline-flex items-center justify-center transition-all duration-200 ease-out motion-reduce:transition-none shrink-0
                {{ $hasActiveSort
                    ? 'border-indigo-500/80 bg-indigo-50/70 text-indigo-700 dark:border-indigo-400/70 dark:bg-indigo-500/15 dark:text-indigo-200'
                    : 'border-white/70 text-slate-700 dark:border-white/15 dark:text-slate-200 hover:border-indigo-500/50 dark:hover:border-indigo-400/50' }}
            "
            :class="compact ? 'w-8 px-0' : 'px-2.5 gap-1.5'"
        >
            {{-- Yukarı-Aşağı Ok İkonu (Heroicons outline: o-arrows-up-down.svg) --}}
            <svg
                xmlns="http://www.w3.org/2000/svg"
                class="h-3.5 w-3.5 shrink-0"
                fill="none"
                viewBox="0 0 24 24"
                stroke="currentColor"
                stroke-width="1.5"
                stroke-linecap="round"
                stroke-linejoin="round"
                aria-hidden="true"
            >
                <path d="M3 7.5 7.5 3m0 0L12 7.5M7.5 3v13.5m13.5 0L16.5 21m0 0L12 16.5m4.5 4.5V7.5" />
            </svg>

            {{-- Metin etiketi (compact'te daralır) --}}
            <span
                class="overflow-hidden whitespace-nowrap text-xs font-medium transition-[max-width,opacity] duration-200 ease-out motion-reduce:transition-none"
                :class="compact ? 'max-w-0 opacity-0' : 'max-w-[4.5rem] opacity-100'"
            >
                {{ __('storefront.sort.label') ?? 'Sırala' }}
            </span>
        </button>

        {{-- Filtrele Butonu — Kompakt h-8 (32px), 44px dokunma genişliği (min-w-[44px]) --}}
        <button
            type="button"
            @click="$dispatch('open-sheet-mobile-filters')"
            aria-label="{{ __('storefront.filters.aria_label_mobile', ['count' => $activeFilterCount]) }}"
            aria-expanded="false"
            aria-controls="plp-filters-modal"
            class="h-8 min-w-[44px] rounded-full border liquid-glass inline-flex items-center justify-center transition-all duration-200 ease-out motion-reduce:transition-none relative shrink-0
                {{ $hasActiveFilters
                    ? 'border-indigo-500/80 bg-indigo-50/70 text-indigo-700 dark:border-indigo-400/70 dark:bg-indigo-500/15 dark:text-indigo-200'
                    : 'border-white/70 text-slate-700 dark:border-white/15 dark:text-slate-200 hover:border-indigo-500/50 dark:hover:border-indigo-400/50' }}
            "
            :class="compact ? 'w-8 px-0' : 'px-2.5 gap-1.5'"
        >
            {{-- Filtre/Kaydırıcı İkonu (Heroicons outline: o-adjustments-horizontal.svg) --}}
            <svg
                xmlns="http://www.w3.org/2000/svg"
                class="h-3.5 w-3.5 shrink-0"
                fill="none"
                viewBox="0 0 24 24"
                stroke="currentColor"
                stroke-width="1.5"
                stroke-linecap="round"
                stroke-linejoin="round"
                aria-hidden="true"
            >
                <path d="M10.5 6h9.75M10.5 6a1.5 1.5 0 1 1-3 0m3 0a1.5 1.5 0 1 0-3 0M3.75 6H7.5m3 12h9.75m-9.75 0a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m-3.75 0H7.5m9-6h3.75m-3.75 0a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m-9.75 0h9.75" />
            </svg>

            {{-- Metin etiketi (compact'te daralır) --}}
            <span
                class="overflow-hidden whitespace-nowrap text-xs font-medium transition-[max-width,opacity] duration-200 ease-out motion-reduce:transition-none"
                :class="compact ? 'max-w-0 opacity-0' : 'max-w-[4.5rem] opacity-100'"
            >
                {{ __('storefront.filters.label') }}
            </span>

            {{-- Aktif filtre rozeti (her iki durumda görünür) --}}
            @if ($hasActiveFilters)
                <span class="absolute -top-1 -right-1 flex h-4 min-w-[1rem] items-center justify-center rounded-full bg-indigo-600 px-1 text-[10px] font-bold text-white">
                    {{ $activeFilterCount }}
                </span>
            @endif
        </button>

    </div>
    @endif

    {{-- Sağ Yatay Kaydırılabilir Alan — İçerik dış sarmalayıcının px-4 sm:px-6 sınırında kalmalı --}}
    <div
        class="flex-1 min-w-0 overflow-x-auto no-scrollbar"
        @scroll.passive="compact = $el.scrollLeft > 12"
        role="group"
        aria-label="{{ __('storefront.quick_filters.aria_label.group') }}"
    >
        <div class="flex items-center gap-1.5 lg:gap-2 py-0 min-w-max">

            {{-- 5 Hızlı Filtre Butonu — Mobil h-8 (32px) / Masaüstü lg:h-9 (36px) --}}
            @foreach ($filters as $key => $filter)
                @php
                    $isActive = isset($activeFilters[$key]) && $activeFilters[$key] !== false && $activeFilters[$key] !== null && $activeFilters[$key] !== '';
                    $baseClasses = 'h-8 lg:h-9 rounded-full px-2.5 lg:px-3.5 inline-flex items-center gap-1.5 lg:gap-2 text-xs lg:text-xs whitespace-nowrap shrink-0 snap-start motion-fast transition-all duration-200 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:ring-offset-white dark:focus-visible:ring-offset-slate-950';
                    $inactiveClasses = 'inline-flex items-center rounded-full border border-slate-200/80 bg-white/85 font-medium text-slate-700 shadow-xs transition-colors whitespace-nowrap shrink-0 hover:border-indigo-300 hover:bg-white hover:text-indigo-700 dark:border-white/10 dark:bg-white/5 dark:text-slate-200 dark:hover:border-cyan-400/40 dark:hover:bg-white/10';
                    $activeClasses = 'border-2 ' . $filter['active_border'] . ' ' . $filter['active_bg'] . ' ' . $filter['active_text'] . ' font-semibold shadow-md hover:shadow-lg';
                @endphp

                <button
                    type="button"
                    wire:click="toggleQuickFilter('{{ $key }}')"
                    aria-pressed="{{ $isActive ? 'true' : 'false' }}"
                    aria-label="{{ $filter['aria_label'] }}"
                    class="{{ $baseClasses }} {{ $isActive ? $activeClasses : $inactiveClasses }}"
                >
                    {!! $filter['icon'] !!}
                    <span>{{ $filter['label'] }}</span>
                    @if ($isActive)
                        <span aria-hidden="true" class="flex-shrink-0">{!! $checkIcon !!}</span>
                    @endif
                </button>
            @endforeach

            {{-- Temizle butonu: herhangi bir hızlı filtre aktifse göster — Mobil h-8 / Masaüstü lg:h-9 --}}
            @if ($hasActiveQuickFilters)
                <button
                    type="button"
                    wire:click="clearQuickFilters"
                    aria-label="{{ __('storefront.quick_filters.clear_aria') }}"
                    class="h-8 lg:h-9 rounded-full px-2.5 lg:px-3.5 inline-flex items-center gap-1.5 lg:gap-2 text-xs lg:text-xs font-medium whitespace-nowrap shrink-0 snap-start motion-fast transition-all duration-200 inline-flex items-center gap-1.5 lg:gap-2 rounded-full border border-slate-200/80 bg-white/85 font-medium text-slate-700 shadow-xs transition-colors whitespace-nowrap shrink-0 hover:border-indigo-300 hover:bg-white hover:text-indigo-700 dark:border-white/10 dark:bg-white/5 dark:text-slate-200 dark:hover:border-cyan-400/40 dark:hover:bg-white/10 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-slate-500 focus-visible:ring-offset-2 focus-visible:ring-offset-white dark:focus-visible:ring-offset-slate-950"
                >
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5 lg:h-4 lg:w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 18L18 6M6 6l12 12" /></svg>
                    <span>{{ __('storefront.quick_filters.clear') }}</span>
                </button>
            @endif

        </div>
    </div>

</div>