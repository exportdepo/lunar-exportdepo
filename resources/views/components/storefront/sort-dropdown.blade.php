{{--
    Yeniden kullanılabilir "Önerilen Sıralama" Dropdown Bileşeni
    Spatial Koyu Cam (liquid-glass) tasarım dili.

    Props:
    - sortBy (string): Mevcut sıralama değeri ('default', 'newest', 'price_asc', 'price_desc')
    - wireModel (string): Livewire model adı (örn. 'sortBy')
    - label (string): Dropdown etiketi (varsayılan: 'Sıralama')
    - ariaLabel (string): Erişilebilirlik etiketi (varsayılan: 'Sıralama seçenekleri')
--}}
@props([
    'sortBy' => 'default',
    'wireModel' => 'sortBy',
    'label' => 'Sıralama',
    'ariaLabel' => 'Sıralama seçenekleri',
])

@php
    $sortOptions = [
        'default' => __('storefront.sort.default'),
        'newest' => __('storefront.sort.newest'),
        'price_asc' => __('storefront.sort.price_asc'),
        'price_desc' => __('storefront.sort.price_desc'),
    ];
    $selectedLabel = $sortOptions[$sortBy] ?? $sortOptions['default'];
@endphp

<div x-data="storefrontSortDropdown()"
     :data-sort-by="$sortBy"
     @click.outside="open = false"
     @keydown.escape.window="open = false"
     class="relative inline-block">

    {{-- Tetikleyici Buton --}}
    <button type="button"
            ref="trigger"
            @click="open = !open"
            @keydown="handleKeydown($event)"
            :aria-expanded="open"
            aria-haspopup="listbox"
            :aria-label="@js($ariaLabel)"
            class="relative inline-flex items-center justify-between gap-2.5 rounded-xl liquid-glass px-4 py-2.5 text-sm font-medium text-slate-900 transition-all motion-fast hover:bg-white/50 dark:text-white dark:hover:bg-white/10 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-slate-950"
            aria-controls="sort-dropdown-menu">
        <span>{{ $selectedLabel }}</span>
        {{-- Heroicons outline: o-chevron-down.svg --}}
        <svg xmlns="http://www.w3.org/2000/svg"
             class="h-4 w-4 shrink-0 text-slate-500 dark:text-slate-400 transition-transform motion-fast"
             :class="{ 'rotate-180': open }"
             fill="none"
             viewBox="0 0 24 24"
             stroke="currentColor"
             stroke-width="1.5"
             stroke-linecap="round"
             stroke-linejoin="round"
             aria-hidden="true">
            <path d="m19.5 8.25-7.5 7.5-7.5-7.5" />
        </svg>
    </button>

    {{-- Açılır Menü Paneli --}}
    <div id="sort-dropdown-menu"
         ref="menu"
         x-show="open"
         x-transition:enter="transition ease-out duration-150"
         x-transition:enter-start="opacity-0 transform -translate-y-1 scale-95"
         x-transition:enter-end="opacity-100 transform translate-y-0 scale-100"
         x-transition:leave="transition ease-in duration-100"
         x-transition:leave-start="opacity-100 transform translate-y-0 scale-100"
         x-transition:leave-end="opacity-0 transform -translate-y-1 scale-95"
         @click.outside="open = false"
         @keydown="handleKeydown($event)"
         role="listbox"
         :aria-label="@js($ariaLabel)"
         class="absolute right-0 z-30 mt-2 w-max min-w-52 max-w-[16rem] origin-top-right rounded-xl liquid-glass-card border border-white/70 dark:border-white/15 shadow-2xl backdrop-blur-2xl overflow-hidden py-1.5">
        @foreach ($sortOptions as $value => $label)
            <button type="button"
                    role="option"
                    :aria-selected="@js($value === $sortBy)"
                    data-value="{{ $value }}"
                    wire:click="$set('{{ $wireModel }}', '{{ $value }}')"
                    @click="open = false"
                    class="w-full flex items-center justify-between gap-2.5 px-3.5 py-2.5 text-left text-sm font-medium whitespace-nowrap text-slate-700 transition-colors motion-fast hover:bg-white/50 dark:text-slate-200 dark:hover:bg-white/10 {{ $sortBy === $value ? 'bg-indigo-50 text-indigo-700 dark:bg-indigo-900/30 dark:text-indigo-300' : '' }}">
                <span>{{ $label }}</span>
                @if ($sortBy === $value)
                    <svg xmlns="http://www.w3.org/2000/svg"
                         class="h-5 w-5 shrink-0 text-indigo-600 dark:text-indigo-400"
                         fill="none"
                         viewBox="0 0 24 24"
                         stroke="currentColor"
                         stroke-width="2.25"
                         stroke-linecap="round"
                         stroke-linejoin="round"
                         aria-hidden="true">
                        <path d="M4.5 12.75l6 6 9-13.5" />
                    </svg>
                @endif
            </button>
        @endforeach
    </div>
</div>