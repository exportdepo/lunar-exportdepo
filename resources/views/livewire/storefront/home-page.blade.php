{{--
    Ana sayfa (Phase 4a).

    Akış: Hero Carousel -> Öne Çıkan Ürünler -> Kategoriler -> Tüm Ürünler.
    Header arama kutusundan `?q=` geldiğinde hero/kategoriler gizlenir ve
    sayfa doğrudan arama sonuçlarıyla açılır (results-first).
--}}
<div>
    @php
        // Öne çıkanlar: ilk 8 ürün. Kalan ürünler "Tüm Ürünler" bölümünde listelenir.
        $featuredProducts = array_slice($products, 0, 8);
        $remainingProducts = array_slice($products, 8);
    @endphp

    @unless (filled($q))
        {{-- 1) Yuvarlak hızlı erişim slider bölümleri (Hero Carousel'ın hemen üstünde) --}}
        @if (! empty($homeSections))
            @foreach ($homeSections as $section)
                @if (($section['type'] ?? null) === 'circled_slider')
                    <div class="mx-auto max-w-7xl px-4 pt-4 sm:px-6 lg:px-8">
                        <x-storefront.circled-slider :section="$section" :wishlist-ids="$wishlistIds" />
                    </div>
                @endif
            @endforeach
        @endif

        {{-- Hero Carousel veya Fallback Hero --}}
        @if (! empty($heroSlides))
            <x-storefront.hero-carousel :slides="$heroSlides" />
        @else
            {{-- Fallback Hero: aktif slayt yokken mevcut karşılama hero'su --}}
            <section>
                <div class="anim-fade-up mx-auto flex min-h-0 max-w-7xl flex-col items-center justify-center px-4 py-5 text-center sm:min-h-[65vh] sm:px-6 sm:py-16 lg:px-8 lg:py-20">
                    <span class="mb-3 inline-flex items-center gap-2 rounded-full border border-slate-200 px-3.5 py-1.5 text-xs font-semibold uppercase tracking-widest text-slate-600 sm:mb-6 dark:border-slate-700 dark:text-slate-300">
                        {{ __('storefront.hero.fallback_badge') }}
                    </span>

                    <h1 class="text-3xl font-extrabold tracking-tight text-optical-lg text-slate-900 sm:text-5xl lg:text-6xl dark:text-white">
                        {{ __('storefront.hero.fallback_title') }}
                    </h1>

                    <p class="mx-auto mt-4 max-w-2xl text-sm text-slate-600 sm:mt-5 sm:text-lg dark:text-slate-300">
                        {{ __('storefront.hero.fallback_subtitle') }}
                    </p>

                    <div class="mt-4 flex w-full flex-col items-center justify-center gap-3 sm:mt-9 sm:w-auto sm:flex-row">
                        <x-button size="lg" variant="primary" href="#one-cikanlar" class="w-full sm:w-auto motion-fast active:scale-95">
                            {{ __('storefront.hero.fallback_primary_cta') }}
                        </x-button>
                        <x-button size="lg" variant="secondary" href="#kategoriler" class="w-full sm:w-auto motion-fast active:scale-95">
                            {{ __('storefront.hero.fallback_secondary_cta') }}
                        </x-button>
                    </div>

                    <dl class="mt-5 grid w-full max-w-3xl grid-cols-1 gap-3 sm:mt-14 sm:grid-cols-3 sm:gap-4">
                        <div class="rounded-2xl border border-slate-200 px-4 py-3 dark:border-slate-800">
                            <dt class="text-sm font-semibold text-slate-900 dark:text-white">{{ __('storefront.hero.trust_shipping_title') }}</dt>
                            <dd class="mt-1 text-xs text-slate-600 dark:text-slate-400">{{ __('storefront.hero.trust_shipping_desc') }}</dd>
                        </div>
                        <div class="rounded-2xl border border-slate-200 px-4 py-3 dark:border-slate-800">
                            <dt class="text-sm font-semibold text-slate-900 dark:text-white">{{ __('storefront.hero.trust_payment_title') }}</dt>
                            <dd class="mt-1 text-xs text-slate-600 dark:text-slate-400">{{ __('storefront.hero.trust_payment_desc') }}</dd>
                        </div>
                        <div class="rounded-2xl border border-slate-200 px-4 py-3 dark:border-slate-800">
                            <dt class="text-sm font-semibold text-slate-900 dark:text-white">{{ __('storefront.hero.trust_delivery_title') }}</dt>
                            <dd class="mt-1 text-xs text-slate-600 dark:text-slate-400">{{ __('storefront.hero.trust_delivery_desc') }}</dd>
                        </div>
                    </dl>
                </div>
            </section>
        @endif

        {{-- 3) Kalan aktif bölümler (product_carousel, banner_grid_3, popular_categories) --}}
        @if (! empty($homeSections))
            @php
                $nonCircledSections = array_values(array_filter(
                    $homeSections,
                    fn ($s): bool => (($s['type'] ?? null) !== 'circled_slider')
                ));
            @endphp
            @if (! empty($nonCircledSections))
                <x-storefront.section-renderer :sections="$nonCircledSections" :wishlist-ids="$wishlistIds" />
            @endif
        @endif

        {{-- Öne çıkan ürünler --}}
        <section id="one-cikanlar" class="mx-auto max-w-7xl px-4 pt-6 sm:pt-10 lg:pt-16 sm:px-6 lg:px-8">
            <div class="mb-3 sm:mb-5 lg:mb-6 flex flex-wrap items-end justify-between gap-3">
                <div>
                    <h2 class="text-2xl font-bold text-optical-base text-slate-900 dark:text-white">Öne Çıkan Ürünler</h2>
                    <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Sizin için seçtiğimiz popüler ürünler</p>
                </div>
            </div>

            <x-cart-alert :message="$cartError" />

            @if (empty($featuredProducts))
                <x-empty-state title="Henüz ürün yok" description="Demo veri yüklenmedi." />
            @else
                @include('livewire.storefront.partials.product-grid', [
                    'gridProducts' => $featuredProducts,
                    'wishlistIds' => $wishlistIds,
                    'gridClasses' => 'grid grid-cols-2 gap-3 sm:gap-6 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 2xl:grid-cols-5',
                ])
            @endif
        </section>

        {{-- Kategoriler --}}
        @if (!empty($collections))
            <section id="kategoriler" class="mx-auto max-w-7xl px-4 pt-6 sm:pt-10 lg:pt-16 sm:px-6 lg:px-8">
                <div class="mb-3 sm:mb-5 lg:mb-6">
                    <h2 class="text-2xl font-bold text-optical-base text-slate-900 dark:text-white">Kategoriler</h2>
                    <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">İlgilendiğiniz alana göz atın</p>
                </div>

                <div class="stagger-in grid grid-cols-1 gap-2.5 sm:gap-4 lg:grid-cols-3 lg:grid-rows-2">
                    @foreach ($collections as $index => $collection)
                        <a href="{{ url('/koleksiyon/' . ($collection['url'] ?? $collection['id'])) }}"
                           wire:navigate
                           class="group relative overflow-hidden rounded-2xl liquid-glass-card min-h-[150px] sm:min-h-[220px] motion-normal hover:-translate-y-1 hover:shadow-xl active:scale-95 {{ $index === 0 ? 'sm:col-span-2 lg:col-span-2 lg:row-span-2 lg:min-h-[456px]' : '' }}">
                            @if ($collection['image_url'])
                                <img src="{{ $collection['image_url'] }}"
                                     alt="{{ $collection['name'] }}"
                                     loading="lazy"
                                     decoding="async"
                                     width="800"
                                     height="600"
                                     class="absolute inset-0 h-full w-full object-cover transition-transform duration-500 group-hover:scale-105">
                            @else
                                <span class="absolute inset-0 flex items-center justify-center bg-slate-100 text-5xl dark:bg-slate-800" aria-hidden="true">🗂️</span>
                            @endif

                            <div class="absolute inset-0 bg-linear-to-t from-slate-950/80 via-slate-900/20 to-transparent" aria-hidden="true"></div>

                            <div class="absolute inset-x-3 bottom-3 rounded-xl border border-white/20 bg-slate-950/45 p-3 sm:p-4 text-white backdrop-blur-md">
                                <h3 class="text-xl font-bold">{{ $collection['name'] }}</h3>
                                <p class="mt-1 line-clamp-1 text-sm text-white/80">{{ $collection['description'] }}</p>
                            </div>
                        </a>
                    @endforeach
                </div>
            </section>
        @endif

        {{-- Kalan ürünler --}}
        @if (!empty($remainingProducts))
            <section id="urunler" class="mx-auto max-w-7xl px-4 py-6 sm:py-10 lg:py-16 sm:px-6 lg:px-8">
                <div class="mb-3 sm:mb-5 lg:mb-6 flex flex-wrap items-end justify-between gap-3">
                    <div>
                        <h2 class="text-2xl font-bold text-optical-base text-slate-900 dark:text-white">Tüm Ürünler</h2>
                        <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">{{ count($products) }} ürün</p>
                    </div>
                </div>

                <x-cart-alert :message="$cartError" />

                @include('livewire.storefront.partials.product-grid', [
                    'gridProducts' => $remainingProducts,
                    'wishlistIds' => $wishlistIds,
                    'gridClasses' => 'grid grid-cols-2 gap-3 sm:gap-6 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 2xl:grid-cols-5',
                ])
            </section>
        @endif
    @else
        {{-- Arama sonuçları (results-first) --}}
        <section id="urunler" class="mx-auto max-w-7xl px-4 py-5 sm:py-8 lg:py-12 sm:px-6 lg:px-8">
            <div class="mb-3 sm:mb-5 lg:mb-6 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-2xl font-bold text-optical-base text-slate-900 dark:text-white">«{{ $q }}» için arama sonuçları</h2>
                    <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">{{ count($products) }} sonuç bulundu</p>
                </div>
                <a href="{{ url('/') }}"
                   wire:navigate
                   class="inline-flex items-center gap-1.5 rounded-full border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-700 transition-colors hover:border-slate-300 hover:text-indigo-600 dark:border-slate-700 dark:text-slate-200 dark:hover:text-indigo-400 liquid-glass focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-slate-950">
                    ✕ Aramayı temizle
                </a>
            </div>

            <x-cart-alert :message="$cartError" />

            @if (empty($products))
                <x-empty-state icon="🔍"
                               title="Aramanızla eşleşen ürün bulunamadı"
                               description="Farklı anahtar kelimelerle tekrar deneyin.">
                    <x-button href="{{ url('/') }}" size="sm" wire:navigate>Tüm ürünlere dön</x-button>
                </x-empty-state>
            @else
                @include('livewire.storefront.partials.product-grid', [
                    'gridProducts' => $products,
                    'wishlistIds' => $wishlistIds,
                    'gridClasses' => 'grid grid-cols-2 gap-3 sm:gap-6 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 2xl:grid-cols-5',
                ])
            @endif
        </section>
    @endunless
</div>
