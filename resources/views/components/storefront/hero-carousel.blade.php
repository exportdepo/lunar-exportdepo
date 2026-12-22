{{--
  Hero Carousel — Vitrin ürün reklamı carousel bileşeni.
  Spatial Koyu Cam (.liquid-glass-card) stilinde, sıfır harici JS,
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
        @keydown.arrow-right.prevent="next()"
        @touchstart.passive="onTouchStart($event)"
        @touchend.passive="onTouchEnd($event)"
        class="relative"
        x-on:destroy.window="destroy()"
    >
        {{-- Ana reklam sahnesi: Liquid Glass Kart --}}
        <div
            class="liquid-glass-card w-full overflow-hidden rounded-2xl p-3.5 sm:rounded-3xl sm:p-6 lg:p-7"
        >
            {{-- Slayt Yığın Kapsayıcısı (track): tek sütun grid, tam genişlik --}}
            <div class="grid grid-cols-1 w-full min-w-0 {{ $hasMultipleSlides ? 'pb-16' : '' }}">
                @foreach ($slides as $index => $slide)
                    {{-- Her Slayt: grid yığını, aynı hücrede, data-active ile geçiş --}}
                    <article
                        class="col-start-1 row-start-1 grid w-full min-w-0 grid-cols-1 items-center gap-3.5 sm:gap-6 lg:grid-cols-12 lg:gap-10 transition-opacity duration-300 ease-out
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
                        {{-- Sağ/Görsel Sütun: Mobilde üstte, masaüstünde sağda --}}
                        <div class="order-first min-w-0 w-full lg:order-last lg:col-span-5">
                            <div class="relative w-full aspect-16/9 max-h-40 overflow-hidden rounded-xl border border-white/40 bg-slate-900/5 sm:max-h-60 sm:rounded-2xl lg:max-h-none lg:aspect-4/3 dark:border-white/10 dark:bg-slate-950/40">
                                @if (! empty($slide['image_url']))
                                    <img
                                        src="{{ $slide['image_url'] }}"
                                        alt="{{ $slide['title'] ?? __('storefront.hero.carousel_label') }}"
                                        @if ($index === 0) loading="eager" fetchpriority="high" @else loading="lazy" @endif
                                        decoding="async"
                                        width="800"
                                        height="600"
                                        class="block h-full w-full object-cover transition-transform duration-500"
                                    >
                                @else
                                    <div class="absolute inset-0 flex items-center justify-center" aria-hidden="true">
                                        <span class="text-6xl opacity-50">🖼️</span>
                                    </div>
                                @endif
                            </div>
                        </div>

                        {{-- Sol/İçerik Sütun: Mobilde altta, masaüstünde solda --}}
                        <div class="order-last min-w-0 w-full lg:order-first lg:col-span-7">
                            {{-- Üst rozet satırı: kampanya rozeti + stok rozeti yan yana --}}
                            <div class="flex flex-wrap items-center gap-2">
                                @if (! empty($slide['badge']))
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-gradient-to-r from-indigo-500/20 to-cyan-500/20 px-2.5 py-0.5 text-xs font-semibold text-indigo-700 dark:text-indigo-300 border border-indigo-500/30 dark:border-indigo-500/20 motion-fast shrink-0">
                                        {{ $slide['badge'] }}
                                    </span>
                                @endif

                                @if ($slide['price'] !== null)
                                    @php
                                        $stock = $slide['stock'] ?? 0;
                                        $stockClass = match (true) {
                                            $stock <= 0 => 'bg-rose-100 text-rose-700 dark:bg-rose-900/30 dark:text-rose-300',
                                            $stock <= 5 => 'bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-300',
                                            default => 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-300',
                                        };
                                        $stockLabel = match (true) {
                                            $stock <= 0 => __('storefront.hero.out_of_stock'),
                                            $stock <= 5 => __('storefront.hero.low_stock', ['count' => $stock]),
                                            default => __('storefront.hero.in_stock'),
                                        };
                                    @endphp
                                    <span class="inline-flex items-center gap-1.5 rounded-full border px-2 py-0.5 text-[11px] font-medium {{ $stockClass }} shrink-0">
                                        {{ $stockLabel }}
                                    </span>
                                @endif
                            </div>

                            {{-- Başlık: responsive, line-clamp, break-words --}}
                            @if (! empty($slide['title']))
                                @if ($index === 0)
                                    <h1 class="mt-2 break-words text-xl font-extrabold tracking-tight text-optical-lg text-slate-900 line-clamp-1 sm:mt-3 sm:text-3xl sm:line-clamp-2 lg:text-5xl dark:text-white motion-fast">
                                        {{ $slide['title'] }}
                                    </h1>
                                @else
                                    <h2 class="mt-2 break-words text-xl font-extrabold tracking-tight text-optical-lg text-slate-900 line-clamp-1 sm:mt-3 sm:text-3xl sm:line-clamp-2 lg:text-5xl dark:text-white motion-fast">
                                        {{ $slide['title'] }}
                                    </h2>
                                @endif
                            @endif

                            {{-- Alt açıklama: responsive line-clamp --}}
                            @if (! empty($slide['subtitle']))
                                <p class="mt-1.5 max-w-2xl line-clamp-1 text-xs leading-5 text-slate-600 sm:mt-3 sm:line-clamp-2 sm:text-sm lg:line-clamp-3 lg:text-base lg:leading-7 dark:text-slate-300 motion-fast">
                                    {{ $slide['subtitle'] }}
                                </p>
                            @endif

                            {{-- Fiyat ve CTA Bloğu: mobil yatay, tablet/masaüstü dikey; flex-wrap taşma koruması --}}
                            <div class="mt-3 flex flex-wrap items-center justify-between gap-2.5 sm:mt-5 sm:flex-col sm:items-start sm:gap-5 lg:mt-6">
                                {{-- Fiyat bloğu: min-w-0 shrink, tek satırda sığacak --}}
                                @if ($slide['price'] !== null)
                                    <div class="min-w-0 shrink">
                                        <span class="whitespace-nowrap text-base font-extrabold tabular-nums text-slate-900 sm:text-2xl lg:text-3xl dark:text-white">
                                            {{ number_format($slide['price'] / 100, 2, ',', '.') }}&nbsp;₺
                                        </span>
                                        <span class="block text-[11px] font-medium text-slate-500 sm:inline sm:ml-2 sm:text-xs dark:text-slate-400">
                                            {{ __('storefront.hero.vat_included') }}
                                        </span>
                                    </div>
                                @endif

                                {{-- Aksiyon düğmeleri grubu: mobilde sadece birincil (sm), tablet+ ikincil de görünür --}}
                                <div class="flex shrink-0 flex-row items-center gap-3">
                                    {{-- Birincil CTA: mobilde kompakt (sm), tablet+ tam md boyutu --}}
                                    <x-button
                                        variant="primary"
                                        size="sm"
                                        :href="$slide['cta_url']"
                                        wire:navigate
                                        class="shrink-0 whitespace-nowrap px-3.5 text-xs sm:h-11 sm:px-5 sm:text-sm motion-fast active:scale-95"
                                    >
                                        {{ $slide['cta_label'] }}
                                    </x-button>

                                    {{-- İkincil CTA: mobilde kesin gizli (span sarmalayıcı), tablet+ birincil ile aynı yükseklikte --}}
                                    <span class="hidden sm:inline-flex">
                                        <x-button
                                            variant="secondary"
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
            </div>
        </div>

        {{-- Oynatma / sayfalama kapsülü: relative slayt kapsayıcısının alt-ortasında .liquid-glass overlay (içerikle çakışmaz) --}}
        @if ($hasMultipleSlides)
            <div class="absolute bottom-4 left-1/2 -translate-x-1/2 z-20">
                <div
                    class="liquid-glass inline-flex flex-nowrap items-center gap-1 rounded-full px-1.5 py-1"
                    role="tablist"
                    aria-label="{{ __('storefront.hero.carousel_label') }}"
                >
                    {{-- Önceki --}}
                    <button
                        type="button"
                        @click="prev()"
                        aria-label="{{ __('storefront.hero.prev_slide') }}"
                        class="inline-flex h-9 w-9 sm:h-10 sm:w-10 items-center justify-center rounded-full text-slate-700 transition-colors hover:bg-slate-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 dark:text-slate-200 dark:hover:bg-slate-800 dark:focus-visible:ring-offset-slate-950"
                    >
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path d="M15 18l-6-6 6-6"/></svg>
                    </button>

                    {{-- Slayt noktaları --}}
                    <div class="flex items-center gap-1.5 px-1.5" role="presentation">
                        @foreach ($slides as $index => $slide)
                            <button
                                type="button"
                                @click="goTo({{ $index }})"
                                aria-label="{{ __('storefront.hero.go_to_slide', ['number' => $index + 1]) }}"
                                :aria-current="activeIndex === {{ $index }} ? 'true' : 'false'"
                                class="h-2.5 w-2.5 rounded-full transition-opacity duration-300 transition-transform
                                       data-[active=true]:bg-indigo-600 dark:data-[active=true]:bg-indigo-400 data-[active=true]:scale-125
                                       data-[active=false]:bg-slate-400/50 dark:data-[active=false]:bg-slate-500/60"
                                data-active="{{ $index === 0 ? 'true' : 'false' }}"
                                :data-active="activeIndex === {{ $index }} ? 'true' : 'false'"
                            ></button>
                        @endforeach
                    </div>

                    {{-- Sonraki --}}
                    <button
                        type="button"
                        @click="next()"
                        aria-label="{{ __('storefront.hero.next_slide') }}"
                        class="inline-flex h-9 w-9 sm:h-10 sm:w-10 items-center justify-center rounded-full text-slate-700 transition-colors hover:bg-slate-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 dark:text-slate-200 dark:hover:bg-slate-800 dark:focus-visible:ring-offset-slate-950"
                    >
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path d="M9 18l6-6-6-6"/></svg>
                    </button>

                    {{-- İnce dikey ayraç (Sonraki ile Duraklat/Oynat arası) --}}
                    <div class="mx-0.5 h-4 w-px bg-slate-300/70 dark:bg-white/15" aria-hidden="true"></div>

                    {{-- Duraklat / Oynat (aynı kapsül içinde) --}}
                    <button
                        type="button"
                        @click="togglePause()"
                        :aria-pressed="paused.toString()"
                        :aria-label="paused ? playLabel : pauseLabel"
                        class="inline-flex h-9 w-9 sm:h-10 sm:w-10 items-center justify-center rounded-full text-slate-700 transition-colors hover:bg-slate-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 dark:text-slate-200 dark:hover:bg-slate-800 dark:focus-visible:ring-offset-slate-950 motion-fast"
                        x-init="pauseLabel = '{{ __('storefront.hero.pause') }}'; playLabel = '{{ __('storefront.hero.play') }}';"
                    >
                        <span x-show="!paused" aria-hidden="true">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M6 19h4V5H6v14zm8-14v14h4V5h-4z"/></svg>
                        </span>
                        <span x-show="paused" aria-hidden="true">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M8 5v14l11-7z"/></svg>
                        </span>
                    </button>
                </div>
            </div>
        @endif
    </div>
</section>