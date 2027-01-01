{{--
    3'lü Kampanya Banner Satırı.

    Mobil (< sm): yatay kaydırmalı ray (flex gap-2.5 overflow-x-auto snap-x snap-proximity no-scrollbar).
    Tablet (sm:) ve masaüstü (lg:): grid (sm:grid-cols-2 lg:grid-cols-3).
    Her kart liquid-glass-card, h-[145px] sm:h-[160px] lg:h-[175px], arka plan görseli +
    koyu okunabilirlik gradyanı + HTML overlay (badge, label, subtitle, cta_label).
    Metin görsele gömülmez, erişilebilir HTML olarak sunulur.

    Props:
        - section: array { title, subtitle?, items }
            item: { image_url, title, subtitle, badge, cta_label, cta_url }
--}}
@props([
    'section' => [],
])

@php
    $title = $section['title'] ?? null;
    $subtitle = $section['subtitle'] ?? null;
    $items = $section['items'] ?? [];
    $itemCount = count($items);
    $hasItems = ! empty($items);

    // Grid sınıfları: mobilde yatay kaydırma (2+ öğe), tablet+/masaüstünde grid
    $gridClass = match (true) {
        $itemCount === 1 => 'grid grid-cols-1 gap-2.5 sm:gap-4',
        $itemCount === 2 => 'flex gap-2.5 overflow-x-auto snap-x snap-proximity no-scrollbar sm:grid sm:grid-cols-2 sm:gap-4 sm:overflow-visible',
        default => 'flex gap-2.5 overflow-x-auto snap-x snap-proximity no-scrollbar sm:grid sm:grid-cols-2 sm:gap-4 sm:overflow-visible lg:grid-cols-3',
    };

    // Kart genişlik/yükseklik sınıfları: mobilde yatay rayda %82 genişlikte (görünürlük için), tablet+/masaüstünde tam genişlik
    $cardWidthClass = $itemCount === 1
        ? 'block w-full'
        : 'w-[82%] shrink-0 snap-start sm:w-full';
    $cardHeightClass = 'h-[145px] sm:h-[160px] lg:h-[175px]';
@endphp

@if (filled($title))
    <section class="mx-auto w-full max-w-7xl px-4 pt-4 sm:px-6 sm:pt-8 lg:px-8">
        <div class="mb-3 sm:mb-5">
            <h2 class="mb-1 text-xl font-bold text-optical-base text-slate-900 sm:text-2xl dark:text-white">{{ $title }}</h2>
            @if (filled($subtitle))
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">{{ $subtitle }}</p>
            @endif
        </div>

        @if ($hasItems)
            <div class="{{ $gridClass }}" role="list" aria-label="{{ $title ?? __('storefront.nav.aria_scroll') }}">
                @foreach ($items as $item)
                    @php
                        $itemTitle = $item['title'] ?? null;
                        $itemImage = $item['image_url'] ?? null;
                        $itemUrl = $item['cta_url'] ?? '#';
                        $itemBadge = $item['badge'] ?? null;
                        $itemSubtitle = $item['subtitle'] ?? null;
                        $itemCta = $item['cta_label'] ?? null;
                    @endphp

                    <a href="{{ $itemUrl }}"
                       wire:navigate
                       role="listitem"
                       class="group relative overflow-hidden rounded-2xl liquid-glass-card {{ $cardWidthClass }} {{ $cardHeightClass }} motion-normal focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-slate-950"
                       aria-label="{{ $itemTitle }}">

                        {{-- Arka plan görseli --}}
                        @if ($itemImage)
                            <img src="{{ $itemImage }}"
                                 alt=""
                                 loading="lazy"
                                 decoding="async"
                                 class="absolute inset-0 h-full w-full object-cover object-center motion-fast group-hover:scale-105"
                                 aria-hidden="true">
                        @else
                            <div class="absolute inset-0 flex items-center justify-center bg-slate-100 dark:bg-slate-800 text-slate-400 dark:text-slate-600 text-4xl" aria-hidden="true">🖼️</div>
                        @endif

                        {{-- Soldan sağa güçlenen okunabilirlik gradyanı (metin sol-orta alanı için) --}}
                        <div class="absolute inset-0 bg-gradient-to-r from-slate-950/85 via-slate-950/50 to-transparent" aria-hidden="true"></div>

                        {{-- HTML overlay: full-height flex katmanı (rozet sol üst, içerik orta-alana yakın) --}}
                        <div class="relative z-10 flex h-full flex-col p-3.5 sm:p-4">
                            @if (filled($itemBadge))
                                <span class="inline-flex items-center gap-1.5 rounded-full border border-white/30 bg-white/10 px-2.5 py-0.5 text-[11px] font-semibold text-white backdrop-blur-sm w-fit">
                                    {{ $itemBadge }}
                                </span>
                            @endif

                            {{-- İçerik grubu: rozetin altında, kartın orta alanına yakın, max %78 genişlik --}}
                            <div class="my-auto flex max-w-[78%] flex-col gap-1 pt-1">
                                @if (filled($itemTitle))
                                    <h3 class="text-base font-bold text-white leading-snug line-clamp-1">{{ $itemTitle }}</h3>
                                @endif

                                @if (filled($itemSubtitle))
                                    <p class="text-xs text-slate-200 line-clamp-2">{{ $itemSubtitle }}</p>
                                @endif

                                @if (filled($itemCta))
                                    <span class="mt-1 inline-flex items-center gap-1 text-xs font-semibold text-cyan-200">
                                        {{ $itemCta }}
                                        <svg class="h-3 w-3 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M17 8l4 4m0 0l-4 4m4-4H3" />
                                        </svg>
                                    </span>
                                @endif
                            </div>
                        </div>
                    </a>
                @endforeach
            </div>
        @endif
    </section>
@else
    @if ($hasItems)
        <section class="mx-auto w-full max-w-7xl px-4 pt-4 sm:px-6 sm:pt-8 lg:px-8">
            <div class="{{ $gridClass }}" role="list" aria-label="{{ __('storefront.nav.aria_scroll') }}">
                @foreach ($items as $item)
                    @php
                        $itemTitle = $item['title'] ?? null;
                        $itemImage = $item['image_url'] ?? null;
                        $itemUrl = $item['cta_url'] ?? '#';
                        $itemBadge = $item['badge'] ?? null;
                        $itemSubtitle = $item['subtitle'] ?? null;
                        $itemCta = $item['cta_label'] ?? null;
                    @endphp

                    <a href="{{ $itemUrl }}"
                       wire:navigate
                       role="listitem"
                       class="group relative overflow-hidden rounded-2xl liquid-glass-card {{ $cardWidthClass }} {{ $cardHeightClass }} motion-normal focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-slate-950"
                       aria-label="{{ $itemTitle }}">

                        {{-- Arka plan görseli --}}
                        @if ($itemImage)
                            <img src="{{ $itemImage }}"
                                 alt=""
                                 loading="lazy"
                                 decoding="async"
                                 class="absolute inset-0 h-full w-full object-cover object-center motion-fast group-hover:scale-105"
                                 aria-hidden="true">
                        @else
                            <div class="absolute inset-0 flex items-center justify-center bg-slate-100 dark:bg-slate-800 text-slate-400 dark:text-slate-600 text-4xl" aria-hidden="true">🖼️</div>
                        @endif

                        {{-- Soldan sağa güçlenen okunabilirlik gradyanı (metin sol-orta alanı için) --}}
                        <div class="absolute inset-0 bg-gradient-to-r from-slate-950/85 via-slate-950/50 to-transparent" aria-hidden="true"></div>

                        {{-- HTML overlay: full-height flex katmanı (rozet sol üst, içerik orta-alana yakın) --}}
                        <div class="relative z-10 flex h-full flex-col p-3.5 sm:p-4">
                            @if (filled($itemBadge))
                                <span class="inline-flex items-center gap-1.5 rounded-full border border-white/30 bg-white/10 px-2.5 py-0.5 text-[11px] font-semibold text-white backdrop-blur-sm w-fit">
                                    {{ $itemBadge }}
                                </span>
                            @endif

                            {{-- İçerik grubu: rozetin altında, kartın orta alanına yakın, max %78 genişlik --}}
                            <div class="my-auto flex max-w-[78%] flex-col gap-1 pt-1">
                                @if (filled($itemTitle))
                                    <h3 class="text-base font-bold text-white leading-snug line-clamp-1">{{ $itemTitle }}</h3>
                                @endif

                                @if (filled($itemSubtitle))
                                    <p class="text-xs text-slate-200 line-clamp-2">{{ $itemSubtitle }}</p>
                                @endif

                                @if (filled($itemCta))
                                    <span class="mt-1 inline-flex items-center gap-1 text-xs font-semibold text-cyan-200">
                                        {{ $itemCta }}
                                        <svg class="h-3 w-3 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M17 8l4 4m0 0l-4 4m4-4H3" />
                                        </svg>
                                    </span>
                                @endif
                            </div>
                        </div>
                    </a>
                @endforeach
            </div>
        </section>
    @endif
@endif