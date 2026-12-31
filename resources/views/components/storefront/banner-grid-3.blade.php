{{--
    3'lü Kampanya Banner Satırı.

    grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3. Her kart
    liquid-glass-card, aspect-[2.4/1] min-h-[155px], arka plan görseli +
    koyu okunabilirlik gradyanı + HTML overlay (badge, label, subtitle, cta_label).
    Metin görsele gömülmez, erişilebilir HTML olarak sunulur.

    Props:
        - section: array { title, items }
            item: { image_url, title, subtitle, badge, cta_label, cta_url }
--}}
@props([
    'section' => [],
])

@php
    $title = $section['title'] ?? null;
    $items = $section['items'] ?? [];
    $itemCount = count($items);
    $hasItems = ! empty($items);
    $gridClass = match (true) {
        $itemCount === 1 => 'grid grid-cols-1 gap-4',
        $itemCount === 2 => 'grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-2',
        default => 'grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3',
    };
@endphp

@if (filled($title))
    <section class="mx-auto w-full max-w-7xl px-4 pt-6 sm:px-6 sm:pt-8 lg:px-8">
        <h2 class="mb-3 text-sm font-semibold text-slate-900 dark:text-white">{{ $title }}</h2>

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
                        // Kart oranlarını öğe sayısına göre kompakt tut
                        $cardAspectClass = match (true) {
                            $itemCount === 1 => 'aspect-[3/1] min-h-[140px] lg:max-h-[210px]',
                            $itemCount === 2 => 'aspect-[2.6/1] min-h-[135px] sm:min-h-[155px] lg:max-h-[200px]',
                            default => 'aspect-[2.2/1] min-h-[135px] sm:min-h-[155px] lg:max-h-[195px]',
                        };
                    @endphp

                    <a href="{{ $itemUrl }}"
                       wire:navigate
                       role="listitem"
                       class="group relative overflow-hidden rounded-2xl liquid-glass-card {{ $cardAspectClass }} motion-normal focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-slate-950"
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

                        {{-- Koyu okunabilirlik gradyanı (metin altı) --}}
                        <div class="absolute inset-0 bg-gradient-to-t from-slate-950/80 via-slate-950/30 to-transparent" aria-hidden="true"></div>

                        {{-- HTML overlay: erişilebilir metin --}}
                        <div class="absolute inset-x-3.5 bottom-3.5 sm:inset-x-4 sm:bottom-4 z-10 flex flex-col gap-1">
                            @if (filled($itemBadge))
                                <span class="inline-flex items-center gap-1.5 rounded-full border border-white/30 bg-white/10 px-2 py-0.5 text-[10px] font-semibold text-white backdrop-blur-sm w-fit">
                                    {{ $itemBadge }}
                                </span>
                            @endif

                            @if (filled($itemTitle))
                                <h3 class="text-base font-bold text-white leading-tight line-clamp-2">{{ $itemTitle }}</h3>
                            @endif

                            @if (filled($itemSubtitle))
                                <p class="text-xs text-slate-200 line-clamp-2">{{ $itemSubtitle }}</p>
                            @endif

                            @if (filled($itemCta))
                                <span class="mt-1.5 inline-flex items-center gap-1 text-xs font-semibold text-indigo-100 dark:text-indigo-200">
                                    {{ $itemCta }}
                                    <svg class="h-3 w-3 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 8l4 4m0 0l-4 4m4-4H3" />
                                    </svg>
                                </span>
                            @endif
                        </div>
                    </a>
                @endforeach
            </div>
        @endif
    </section>
@else
    @if ($hasItems)
        <section class="mx-auto w-full max-w-7xl px-4 pt-6 sm:px-6 sm:pt-8 lg:px-8">
            <div class="{{ $gridClass }}" role="list" aria-label="{{ __('storefront.nav.aria_scroll') }}">
                @foreach ($items as $item)
                    @php
                        $itemTitle = $item['title'] ?? null;
                        $itemImage = $item['image_url'] ?? null;
                        $itemUrl = $item['cta_url'] ?? '#';
                        $itemBadge = $item['badge'] ?? null;
                        $itemSubtitle = $item['subtitle'] ?? null;
                        $itemCta = $item['cta_label'] ?? null;
                        // Kart oranlarını öğe sayısına göre kompakt tut
                        $cardAspectClass = match (true) {
                            $itemCount === 1 => 'aspect-[3/1] min-h-[140px] lg:max-h-[210px]',
                            $itemCount === 2 => 'aspect-[2.6/1] min-h-[135px] sm:min-h-[155px] lg:max-h-[200px]',
                            default => 'aspect-[2.2/1] min-h-[135px] sm:min-h-[155px] lg:max-h-[195px]',
                        };
                    @endphp

                    <a href="{{ $itemUrl }}"
                       wire:navigate
                       role="listitem"
                       class="group relative overflow-hidden rounded-2xl liquid-glass-card {{ $cardAspectClass }} motion-normal focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-slate-950"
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

                        {{-- Koyu okunabilirlik gradyanı (metin altı) --}}
                        <div class="absolute inset-0 bg-gradient-to-t from-slate-950/80 via-slate-950/30 to-transparent" aria-hidden="true"></div>

                        {{-- HTML overlay: erişilebilir metin --}}
                        <div class="absolute inset-x-3.5 bottom-3.5 sm:inset-x-4 sm:bottom-4 z-10 flex flex-col gap-1">
                            @if (filled($itemBadge))
                                <span class="inline-flex items-center gap-1.5 rounded-full border border-white/30 bg-white/10 px-2 py-0.5 text-[10px] font-semibold text-white backdrop-blur-sm w-fit">
                                    {{ $itemBadge }}
                                </span>
                            @endif

                            @if (filled($itemTitle))
                                <h3 class="text-base font-bold text-white leading-tight line-clamp-2">{{ $itemTitle }}</h3>
                            @endif

                            @if (filled($itemSubtitle))
                                <p class="text-xs text-slate-200 line-clamp-2">{{ $itemSubtitle }}</p>
                            @endif

                            @if (filled($itemCta))
                                <span class="mt-1.5 inline-flex items-center gap-1 text-xs font-semibold text-indigo-100 dark:text-indigo-200">
                                    {{ $itemCta }}
                                    <svg class="h-3 w-3 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 8l4 4m0 0l-4 4m4-4H3" />
                                    </svg>
                                </span>
                            @endif
                        </div>
                    </a>
                @endforeach
            </div>
        </section>
    @endif
@endif