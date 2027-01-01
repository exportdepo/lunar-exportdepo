{{--
    Header Altı Yuvarlak Hızlı Erişim Slider'ı.

    Yatay tek satır, Alpine.js ile sağ/sol yuvarlak liquid-glass kaydırma okları.
    Masaüstünde oklar görünür, başta sol / sonda sağ gizli. Mobilde oklar gizli.

    Props:
        - section: array { title, cta_label, cta_url, ends_at, items }
        - wishlistIds: list<int> (kullanılmaz, imzada tutarlılık için)
--}}
@props([
    'section' => [],
    'wishlistIds' => [],
])

@php
    $title = $section['title'] ?? null;
    $ctaLabel = $section['cta_label'] ?? null;
    $ctaUrl = $section['cta_url'] ?? null;
    $items = $section['items'] ?? [];
    $ariaLabel = $title ?? __('storefront.nav.aria_scroll');
@endphp

<div class="w-full">
    <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
        @if (filled($title))
            <h3 class="text-sm font-semibold text-slate-900 dark:text-white">{{ $title }}</h3>
        @endif

        @if (filled($ctaLabel) && filled($ctaUrl))
            <a href="{{ $ctaUrl }}"
               wire:navigate
               class="text-xs font-medium text-indigo-600 dark:text-indigo-400 hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-slate-950">
                {{ $ctaLabel }}
            </a>
        @endif
    </div>

    <div x-data="{ atStart: true, atEnd: true }"
         x-init="
             const track = $refs.track;
             const update = () => {
                 this.atStart = track.scrollLeft <= 1;
                 this.atEnd = track.scrollLeft >= track.scrollWidth - track.clientWidth - 1;
             };
             track.addEventListener('scroll', update);
             update();
         "
         class="relative"
    >
        <div x-ref="track"
             role="list"
             aria-label="{{ $ariaLabel }}"
             class="flex gap-2.5 sm:gap-4 overflow-x-auto snap-x snap-mandatory no-scrollbar -mb-2 pb-2">
            @foreach ($items as $item)
                @php
                    $itemTitle = $item['title'] ?? null;
                    $itemImage = $item['image_url'] ?? null;
                    $itemUrl = $item['cta_url'] ?? '#';
                @endphp

                <div role="listitem" class="shrink-0 snap-start flex flex-col items-center gap-1.5 min-w-[96px] sm:min-w-[116px]">
                    <a href="{{ $itemUrl }}"
                       wire:navigate
                       class="relative block h-[68px] w-[68px] rounded-full liquid-glass p-0.5 overflow-hidden shrink-0 motion-normal
                              group focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2"
                       aria-label="{{ $itemTitle ?? __('storefront.nav.aria_scroll') }}">
                        @if ($itemImage)
                            <img src="{{ $itemImage }}"
                                 alt=""
                                 loading="lazy"
                                 decoding="async"
                                 class="h-full w-full object-cover object-center group-hover:scale-105">
                        @else
                            <span class="flex h-full w-full items-center justify-center text-3xl text-slate-400 dark:text-slate-500" aria-hidden="true">📦</span>
                        @endif
                    </a>

                    <span class="text-xs sm:text-sm font-semibold text-center line-clamp-2 text-slate-900 dark:text-white
                                   min-w-[88px] sm:min-w-[108px] leading-snug">
                        {{ $itemTitle }}
                    </span>
                </div>
            @endforeach
        </div>

        {{-- Sağ/Sol kaydırma okları: yalnızca masaüstünde, başta/sonda gizli --}}
        <button type="button"
                x-ref="leftBtn"
                @click="$refs.track.scrollLeft -= 160"
                :class="{'opacity-0 pointer-events-none': atStart}"
                class="absolute left-0 top-1/2 -translate-y-1/2 z-20 hidden md:flex inline-flex h-10 w-10 items-center justify-center rounded-full liquid-glass shadow-sm transition-opacity motion-fast
                       focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2
                       dark:focus-visible:ring-offset-slate-950"
                aria-label="{{ __('storefront.nav.prev') }}">
            <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 18l-6-6 6-6" />
            </svg>
        </button>

        <button type="button"
                x-ref="rightBtn"
                @click="$refs.track.scrollLeft += 160"
                :class="{'opacity-0 pointer-events-none': atEnd}"
                class="absolute right-0 top-1/2 -translate-y-1/2 z-20 hidden md:flex inline-flex h-10 w-10 items-center justify-center rounded-full liquid-glass shadow-sm transition-opacity motion-fast
                       focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2
                       dark:focus-visible:ring-offset-slate-950"
                aria-label="{{ __('storefront.nav.next') }}">
            <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 18l6-6-6-6" />
            </svg>
        </button>
    </div>
</div>
