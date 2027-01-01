{{--
    Yatay Popüler Kategoriler Şeridi.

    Başlık + yatay kaydırılabilir (snap-x) liquid-glass-card kategori kartları
    (w-[200px] sm:w-[233px] aspect-[4/3]), görsel + alt cam şerit başlık +
    wire:navigate.

    Props:
        - section: array { title, items }
            item: { image_url, title, cta_url }
--}}
@props([
    'section' => [],
])

@php
    $title = $section['title'] ?? null;
    $items = $section['items'] ?? [];
    $ariaLabel = $title ?? __('storefront.nav.aria_scroll');
@endphp

@if (filled($title))
    <h3 class="mb-2 sm:mb-3 text-sm font-semibold text-slate-900 dark:text-white">{{ $title }}</h3>
@endif

<div class="flex gap-2.5 sm:gap-3 overflow-x-auto snap-x no-scrollbar -mb-2 pb-2"
     role="list"
     aria-label="{{ $ariaLabel }}">
    @foreach ($items as $item)
        @php
            $itemTitle = $item['title'] ?? null;
            $itemImage = $item['image_url'] ?? null;
            $itemUrl = $item['cta_url'] ?? '#';
        @endphp

        <a href="{{ $itemUrl }}"
           wire:navigate
           class="shrink-0 snap-start w-[200px] sm:w-[233px] aspect-[4/3] rounded-2xl liquid-glass-card overflow-hidden group motion-normal
                  focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-slate-950"
           aria-label="{{ $itemTitle }}">
            @if ($itemImage)
                <img src="{{ $itemImage }}"
                     alt=""
                     loading="lazy"
                     decoding="async"
                     class="absolute inset-0 h-full w-full object-cover object-center motion-fast group-hover:scale-105"
                     aria-hidden="true">
            @else
                <div class="absolute inset-0 flex items-center justify-center bg-slate-100 dark:bg-slate-800 text-slate-400 dark:text-slate-600 text-4xl" aria-hidden="true">🗂️</div>
            @endif

            {{-- Alt cam şerit başlık --}}
            <div class="absolute inset-x-0 bottom-0 z-10 h-6 rounded-none backdrop-blur-md
                   flex items-center justify-center px-3 text-[10px] sm:text-xs font-semibold leading-tight whitespace-nowrap
                   bg-gradient-to-t from-slate-950/80 via-slate-950/20 to-transparent text-white shadow-sm">
                {{ $itemTitle }}
            </div>
        </a>
    @endforeach
</div>
