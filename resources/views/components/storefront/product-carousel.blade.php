{{--
    Yatay Ürün Karuseli.

    Üst başlık çubuğu: sol başlık + (ends_at varsa Alpine canlı SS:DD:SN geri
    sayım rozeti) + sağda cta_label bağlantısı. Yatay kaydırma rayı ve Alpine
    sağ/sol ok butonları. Masaüstünde 5 kart görünürlük için
    w-[176px] sm:w-[216px] lg:w-[224px] shrink-0 snap-start.

    Vitrin karusellerinde "Sepete Ekle" yok; kart ürün detayına yönlendirir.

    Props:
        - section: array { title, subtitle?, cta_label, cta_url, ends_at, products, config }
        - wishlistIds: list<int>
        - inline: bool (true = grid layout for product page related products)
--}}
@props([
    'section' => [],
    'wishlistIds' => [],
    'inline' => false,
])

@php
    $title = $section['title'] ?? null;
    $subtitle = $section['subtitle'] ?? null;
    $ctaLabel = $section['cta_label'] ?? null;
    $ctaUrl = $section['cta_url'] ?? null;
    $endsAt = $section['ends_at'] ?? null;
    $products = $section['products'] ?? [];
    $ariaLabel = $title ?? __('storefront.nav.aria_scroll');
@endphp

@if (! empty($products))
    @if ($inline)
        <section class="pt-4 sm:pt-6 lg:pt-8" aria-labelledby="related-products-heading">
    @else
        <section class="mx-auto w-full max-w-7xl px-4 pt-10 sm:px-6 sm:pt-12 lg:px-8">
    @endif
        {{-- Üst başlık çubuğu --}}
        <div class="mb-3 sm:mb-5 flex flex-wrap items-center justify-between gap-2">
            @if (filled($title))
                <h2 class="text-xl font-bold text-optical-base text-slate-900 sm:text-2xl dark:text-white">{{ $title }}</h2>
            @endif

            @if (filled($endsAt))
                <span x-data="{ remaining: '--:--:--' }"
                      x-init="
                          const end = new Date('{{ $endsAt }}');
                          const update = () => {
                              const diff = end - new Date();
                              if (diff <= 0) { this.remaining = '00:00:00'; return; }
                              const h = String(Math.floor(diff / 3600000)).padStart(2, '0');
                              const m = String(Math.floor((diff % 3600000) / 60000)).padStart(2, '0');
                              const s = String(Math.floor((diff % 60000) / 1000)).padStart(2, '0');
                              this.remaining = h + ':' + m + ':' + s;
                          };
                          update();
                          setInterval(update, 1000);
                      "
                      class="inline-flex h-6 items-center gap-1.5 rounded-full border border-white/40 bg-white/10 px-2 py-0.5 text-[10px] font-semibold text-white backdrop-blur-sm
                             dark:border-white/10 dark:bg-white/5
                             focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-slate-950"
                      aria-label="{{ __('storefront.strip.flash') }} geri sayımı">
                    <span class="text-[10px] tabular-nums drop-shadow-[0_0_4px_rgba(0,0,0,0.45)]" x-text="remaining">--:--:--</span>
                </span>
            @endif

            @if (filled($ctaLabel) && filled($ctaUrl))
                <a href="{{ $ctaUrl }}"
                   wire:navigate
                   class="text-xs font-medium text-indigo-600 dark:text-indigo-400 hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-slate-950">
                    {{ $ctaLabel }}
                </a>
            @endif
        </div>

        {{-- İçerik: inline modda mobilde yatay kaydırma, masaüstünde 5'li grid --}}
        @if ($inline)
            {{-- Horizontal scroll on mobile, 5-column grid on desktop --}}
            <div class="flex gap-3 overflow-x-auto snap-x snap-proximity no-scrollbar pb-1 lg:grid lg:grid-cols-5 lg:gap-4 lg:overflow-visible lg:pb-0" role="list" aria-label="{{ $ariaLabel }}">
                @foreach ($products as $item)
                    <div role="listitem" class="w-[46%] sm:w-[31%] shrink-0 snap-start min-w-0 lg:w-auto">
                        <x-product-card :product="$item"
                                        :add-to-cart="false"
                                        :show-wishlist="true"
                                        :in-wishlist="in_array($item['id'], $wishlistIds, true)"
                                        :disable-hover-shadow="true" />
                    </div>
                @endforeach
            </div>
        @else
            {{-- Yatay kaydırma rayı (normal carousel) --}}
            <div x-data="{
                            atStart: true,
                            atEnd: false,
                            init() {
                                this.$nextTick(() => {
                                    this.update();
                                    const track = this.$refs.track;
                                    if (track) {
                                        track.addEventListener('scroll', this.update, { passive: true });
                                        const ro = new ResizeObserver(() => this.update());
                                        ro.observe(track);
                                        this._ro = ro;
                                    }
                                    window.addEventListener('resize', this.update);
                                });
                            },
                            update() {
                                const t = this.$refs.track;
                                if (!t) return;
                                this.atStart = t.scrollLeft <= 2;
                                this.atEnd = t.scrollLeft + t.clientWidth >= t.scrollWidth - 2;
                            },
                            scrollPrev() {
                                const t = this.$refs.track;
                                if (!t) return;
                                const step = Math.max(260, Math.round(t.clientWidth * 0.75));
                                t.scrollBy({ left: -step, behavior: 'smooth' });
                            },
                            scrollNext() {
                                const t = this.$refs.track;
                                if (!t) return;
                                const step = Math.max(260, Math.round(t.clientWidth * 0.75));
                                t.scrollBy({ left: step, behavior: 'smooth' });
                            },
                            destroy() {
                                const t = this.$refs.track;
                                if (t) {
                                    t.removeEventListener('scroll', this.update);
                                }
                                if (this._ro) {
                                    this._ro.disconnect();
                                }
                                window.removeEventListener('resize', this.update);
                            }
                        }"
                 x-init="init()"
                 @destroy.window="destroy()"
                 class="relative"
            >
            <div x-ref="track"
                 role="list"
                 aria-label="{{ $ariaLabel }}"
                 @scroll.passive="update()"
                 class="flex gap-2.5 sm:gap-3 overflow-x-auto snap-x snap-proximity no-scrollbar -mb-2 pb-2 scroll-smooth">
                @foreach ($products as $item)
                    <div role="listitem" class="w-[176px] sm:w-[216px] lg:w-[224px] shrink-0 snap-start">
                        <x-product-card :product="$item"
                                        :add-to-cart="false"
                                        :show-wishlist="true"
                                        :in-wishlist="in_array($item['id'], $wishlistIds, true)"
                                        :disable-hover-shadow="true" />
                    </div>
                @endforeach
            </div>

            {{-- Kaydırma okları (masaüstünde görünür, başta/sonda gizli) --}}
            <button type="button"
                    x-ref="leftBtn"
                    @click="scrollPrev()"
                    :class="{'opacity-0 pointer-events-none': atStart}"
                    class="absolute left-0 top-1/2 -translate-y-1/2 z-30 hidden md:inline-flex h-10 w-10 items-center justify-center rounded-full liquid-glass shadow-sm transition-opacity motion-fast
                           focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2
                           dark:focus-visible:ring-offset-slate-950"
                    aria-label="{{ __('storefront.nav.prev') }}">
                <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 18l-6-6 6-6" />
                </svg>
            </button>

            <button type="button"
                    x-ref="rightBtn"
                    @click="scrollNext()"
                    :class="{'opacity-0 pointer-events-none': atEnd}"
                    class="absolute right-0 top-1/2 -translate-y-1/2 z-30 hidden md:inline-flex h-10 w-10 items-center justify-center rounded-full liquid-glass shadow-sm transition-opacity motion-fast
                           focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2
                           dark:focus-visible:ring-offset-slate-950"
                    aria-label="{{ __('storefront.nav.next') }}">
                <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 18l6-6-6-6" />
                </svg>
            </button>
        </div>
        @endif
    @if ($inline)
        </section>
    @else
        </section>
    @endif
@endif