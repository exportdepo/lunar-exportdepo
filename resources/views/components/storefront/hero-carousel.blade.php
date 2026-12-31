{{--
  Hero Carousel — Full-Bleed Hero (compact, rounded) + İç Alt-Orta Nokta Göstergeleri.
  Spatial Koyu Cam (.liquid-glass) stilinde, sıfır harici JS,
  WCAG 2.2 ve prefers-reduced-motion uyumlu.

  Props:
    - slides: array<int, array{id:int, title:string|null, subtitle:string|null, badge:string|null, cta_label:string, cta_url:string, image_url:string|null, price:int|null, stock:int|null, product_id:int|null, product_slug:string|null}>
--}}
@props(['slides' => []])

@php
    $slideCount = count($slides);
    $hasMultipleSlides = $slideCount > 1;
@endphp

<section
    aria-roledescription="carousel"
    aria-label="{{ __('storefront.hero.carousel_label') }}"
    class="mx-auto w-full max-w-7xl px-4 pt-3 pb-2 sm:px-6 sm:pt-6 sm:pb-4 lg:px-8"
>
    <div
        x-data="heroCarousel({{ $slideCount }}, 6000)"
        @mouseenter="pauseForInteraction()"
        @mouseleave="resumeAfterInteraction()"
        @focusin="pauseForInteraction()"
        @focusout="resumeAfterInteraction()"
        @keydown.arrow-left.prevent="prev()"
        @keydown.arrow.right.prevent="next()"
        @touchstart.passive="onTouchStart($event)"
        @touchend.passive="onTouchEnd($event)"
        class="relative"
        x-on:destroy.window="destroy()"
    >
        {{-- Ana Hero Sahnesi: Tam Yüzeyli, Yuvarlatık Köşeli, Kompakt --}}
        <div class="relative w-full rounded-2xl overflow-hidden">
            <div class="relative w-full min-h-[215px] sm:min-h-[280px] md:min-h-[330px] lg:min-h-[380px] flex items-end lg:items-center overflow-hidden">
                {{-- Slayt Yığını (Track): aynı alanda üst üste, data-active ile geçiş --}}
                @foreach ($slides as $index => $slide)
                    <article
                        class="absolute inset-0 w-full h-full flex items-end lg:items-center transition-opacity duration-500 ease-out
                               data-[active=true]:opacity-100 data-[active=true]:visible data-[active=true]:z-10
                               data-[active=false]:opacity-0 data-[active=false]:invisible data-[active=false]:pointer-events-none data-[active=false]:z-0"
                        data-active="{{ $index === 0 ? 'true' : 'false' }}"
                        :data-active="activeIndex === {{ $index }} ? 'true' : 'false'"
                        :aria-hidden="activeIndex !== {{ $index }} ? 'true' : 'false'"
                        :inert="activeIndex !== {{ $index }}"
                        @if ($index > 0) aria-hidden="true" inert @endif
                        role="group"
                        aria-roledescription="slide"
                        aria-label="{{ __('storefront.hero.slide_counter', ['current' => $index + 1, 'total' => $slideCount]) }}"
                    >
                        {{-- Tam Yüzey Görsel --}}
                        <div class="absolute inset-0 z-0" aria-hidden="true">
                            @if (! empty($slide['image_url']))
                                <img
                                    src="{{ $slide['image_url'] }}"
                                    alt="{{ $slide['title'] ?? __('storefront.hero.carousel_label') }}"
                                    @if ($index === 0) loading="eager" fetchpriority="high" @else loading="lazy" @endif
                                    decoding="async"
                                    width="1920"
                                    height="1080"
                                    class="absolute inset-0 h-full w-full object-cover object-center transition-transform duration-700 ease-out
                                           data-[active=true]:scale-100 data-[active=false]:scale-105"
                                >
                            @else
                                {{-- Koyu slate/indigo-cyan cam gradyan fallback --}}
                                <div class="absolute inset-0 bg-gradient-to-br from-slate-950 via-indigo-950/50 to-cyan-950/30" aria-hidden="true"></div>
                                <div class="absolute inset-0 flex items-center justify-center" aria-hidden="true">
                                    <span class="text-6xl opacity-30">🖼️</span>
                                </div>
                            @endif
                        </div>

                        {{-- Koyu Okunabilirlik Gradyanı: fotoğraf üzerinde WCAG 2.2 AA+ kontrast --}}
                        <div
                            class="absolute inset-0 z-10
                                   bg-gradient-to-t from-slate-950/90 via-slate-950/55 to-slate-950/20
                                   lg:bg-gradient-to-r lg:from-slate-950/90 lg:via-slate-950/60 lg:to-transparent"
                            aria-hidden="true"
                        ></div>

                        {{-- İçerik Katmanı: sol/alt, güvenli yatay boşluk (masaüstünde oklarla çakışmasın) --}}
                        <div class="relative z-20 w-full max-w-xl p-4 pb-10 sm:p-6 sm:pb-11 md:px-16 lg:px-20">
                            {{-- Üst rozet satırı: kampanya rozeti + stok rozeti --}}
                            <div class="flex flex-wrap items-center gap-2 mb-2.5 sm:mb-3">
                                @if (! empty($slide['badge']))
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-gradient-to-r from-indigo-500/20 to-cyan-500/20 px-2 py-0.5 text-[10px] sm:text-xs font-semibold text-indigo-200 dark:text-indigo-300 border border-indigo-500/30 dark:border-indigo-500/20 backdrop-blur-sm shrink-0 motion-fast">
                                        {{ $slide['badge'] }}
                                    </span>
                                @endif

                                @if ($slide['price'] !== null)
                                    @php
                                        $stock = $slide['stock'] ?? 0;
                                        $stockClass = match (true) {
                                            $stock <= 0 => 'bg-rose-900/30 text-rose-200 border-rose-500/30',
                                            $stock <= 5 => 'bg-amber-900/30 text-amber-200 border-amber-500/30',
                                            default => 'bg-emerald-900/30 text-emerald-200 border-emerald-500/30',
                                        };
                                        $stockLabel = match (true) {
                                            $stock <= 0 => __('storefront.hero.out_of_stock'),
                                            $stock <= 5 => __('storefront.hero.low_stock', ['count' => $stock]),
                                            default => __('storefront.hero.in_stock'),
                                        };
                                    @endphp
                                    <span class="inline-flex items-center gap-1.5 rounded-full border px-2 py-0.5 text-[10px] font-medium {{ $stockClass }} shrink-0 backdrop-blur-sm">
                                        {{ $stockLabel }}
                                    </span>
                                @endif
                            </div>

                            {{-- Başlık: tek <h1> (ilk slayt), diğerleri <h2> --}}
                            @if (! empty($slide['title']))
                                @if ($index === 0)
                                    <h1 class="break-words text-lg sm:text-2xl lg:text-4xl font-extrabold tracking-tight text-white line-clamp-1 sm:line-clamp-2 motion-fast">
                                        {{ $slide['title'] }}
                                    </h1>
                                @else
                                    <h2 class="break-words text-lg sm:text-2xl lg:text-4xl font-extrabold tracking-tight text-white line-clamp-1 sm:line-clamp-2 motion-fast">
                                        {{ $slide['title'] }}
                                    </h2>
                                @endif
                            @endif

                            {{-- Alt açıklama --}}
                            @if (! empty($slide['subtitle']))
                                <p class="mt-1.5 sm:mt-2 max-w-lg text-xs line-clamp-1 sm:text-sm sm:line-clamp-2 lg:text-base text-slate-200 leading-snug motion-fast">
                                    {{ $slide['subtitle'] }}
                                </p>
                            @endif

                            {{-- Fiyat ve CTA Bloğu --}}
                            <div class="mt-2.5 sm:mt-4 flex flex-wrap items-center gap-2.5 sm:gap-3">
                                {{-- Fiyat bloğu --}}
                                @if ($slide['price'] !== null)
                                    <div class="min-w-0 shrink flex items-center gap-2">
                                        <span class="whitespace-nowrap text-base sm:text-xl lg:text-2xl font-extrabold tabular-nums text-white">
                                            {{ number_format($slide['price'] / 100, 2, ',', '.') }}&nbsp;₺
                                        </span>
                                        <span class="hidden sm:inline-block text-[10px] font-medium text-slate-300">
                                            {{ __('storefront.hero.vat_included') }}
                                        </span>
                                    </div>
                                @endif

                                {{-- Aksiyon düğmeleri grubu --}}
                                <div class="flex shrink-0 items-center gap-2">
                                    {{-- Birincil CTA: mobilde kompakt --}}
                                    <x-button
                                        variant="primary"
                                        size="sm"
                                        :href="$slide['cta_url']"
                                        wire:navigate
                                        class="shrink-0 whitespace-nowrap px-3 py-1.5 text-xs sm:h-10 sm:px-4 sm:text-sm motion-fast active:scale-95"
                                    >
                                        {{ $slide['cta_label'] }}
                                    </x-button>

                                    {{-- İkincil CTA: mobilde gizli, tablet+ görünür --}}
                                    <span class="hidden sm:inline-flex">
                                        <x-button
                                            variant="glass"
                                            size="md"
                                            href="{{ url('/urunler') }}"
                                            wire:navigate
                                            class="shrink-0 motion-fast active:scale-95"
                                        >
                                            {{ __('storefront.hero.secondary_cta') }}
                                        </x-button>
                                    </span>
                                </div>
                            </div>
                        </div>
                    </article>
                @endforeach

                {{-- Kenar Okları (Masaüstü: sol/sağ ortada, koyu cam) --}}
                @if ($hasMultipleSlides)
                    {{-- Önceki --}}
                    <button
                        type="button"
                        @click="prev()"
                        aria-label="{{ __('storefront.hero.prev_slide') }}"
                        class="absolute left-3 top-1/2 -translate-y-1/2 hidden md:inline-flex z-20
                               h-9 w-9 items-center justify-center rounded-full
                               bg-slate-950/45 text-white border border-white/20 backdrop-blur-md
                               transition-all duration-300 hover:bg-slate-950/70 hover:scale-105
                               focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-slate-950 motion-reduce:transition-none"
                    >
                        <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path d="M15 18l-6-6 6-6"/></svg>
                    </button>

                    {{-- Sonraki --}}
                    <button
                        type="button"
                        @click="next()"
                        aria-label="{{ __('storefront.hero.next_slide') }}"
                        class="absolute right-3 top-1/2 -translate-y-1/2 hidden md:inline-flex z-20
                               h-9 w-9 items-center justify-center rounded-full
                               bg-slate-950/45 text-white border border-white/20 backdrop-blur-md
                               transition-all duration-300 hover:bg-slate-950/70 hover:scale-105
                               focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-slate-950 motion-reduce:transition-none"
                    >
                        <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path d="M9 18l6-6-6-6"/></svg>
                    </button>

                    {{-- Duraklat/Oynat (Sağ Üst Köşe, koyu cam) --}}
                    <button
                        type="button"
                        @click="togglePause()"
                        :aria-pressed="paused.toString()"
                        :aria-label="paused ? playLabel : pauseLabel"
                        class="absolute top-2.5 right-2.5 sm:top-3 sm:right-3 z-20
                               inline-flex h-8 w-8 sm:h-9 sm:w-9 items-center justify-center rounded-full
                               bg-slate-950/45 text-white border border-white/20 backdrop-blur-md
                               transition-all duration-300 hover:bg-slate-950/70 hover:scale-105
                               focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-slate-950 motion-fast"
                        x-init="pauseLabel = '{{ __('storefront.hero.pause') }}'; playLabel = '{{ __('storefront.hero.play') }}';"
                    >
                        <span x-show="!paused" aria-hidden="true">
                            <svg class="h-4 w-4 sm:h-5 sm:w-5 shrink-0" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M6 19h4V5H6v14zm8-14v14h4V5h-4z"/></svg>
                        </span>
                        <span x-show="paused" aria-hidden="true">
                            <svg class="h-4 w-4 sm:h-5 sm:w-5 shrink-0" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M8 5v14l11-7z"/></svg>
                        </span>
                    </button>

                    {{-- Slayt Nokta Göstergeleri: İç Alt-Orta, İçe Koyu Cam Kapsül --}}
                    <div
                        class="absolute bottom-2.5 sm:bottom-3 left-1/2 -translate-x-1/2 z-20
                               inline-flex flex-nowrap items-center gap-1.5 rounded-full bg-slate-950/50 px-3 py-1.5
                               backdrop-blur-md border border-white/10"
                        role="group"
                        aria-label="{{ __('storefront.hero.carousel_label') }}"
                    >
                        @foreach ($slides as $index => $slide)
                            <button
                                type="button"
                                @click="goTo({{ $index }})"
                                :aria-current="activeIndex === {{ $index }} ? 'true' : 'false'"
                                aria-label="{{ __('storefront.hero.go_to_slide', ['number' => $index + 1]) }}"
                                class="h-2 rounded-full transition-all duration-300
                                       data-[active=true]:w-5 data-[active=true]:bg-cyan-400 data-[active=true]:scale-110
                                       data-[active=false]:w-2 data-[active=false]:bg-white/45 data-[active=false]:hover:bg-white/70"
                                :data-active="activeIndex === {{ $index }} ? 'true' : 'false'"
                                data-active="{{ $index === 0 ? 'true' : 'false' }}"
                            ></button>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>
</section>