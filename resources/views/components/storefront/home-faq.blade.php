{{--
    ExportDepo Hepsiburada Tarzı 2 Sütunlu SEO + SSS Bileşeni — Spatial Koyu Cam Tasarım Dili

    - Sol sütun: Sticky içindekiler listesi (lg:col-span-3)
    - Sağ sütun: 4 SEO alt başlık + SSS akordeonu (lg:col-span-9)
    - Native <details>/<summary> akordeon (JS'siz, <button> YOK)
    - FAQPage JSON-LD şeması (schema.org)
    - Props: title, description, productCount, minPrice, maxPrice, sampleProducts, categoryNames
--}}
@props([
    'title' => null,
    'description' => null,
    'productCount' => 0,
    'minPrice' => null,
    'maxPrice' => null,
    'sampleProducts' => [],
    'categoryNames' => [],
])

@php
    // Varsayılanlar: products-page için "Ürünler" başlığı ve genel açıklama
    $title ??= __('storefront.home_faq.default_title');
    $description ??= __('storefront.home_faq.default_description');
    $productCount = (int) $productCount;
    $sampleProducts = $sampleProducts ?? [];
    $categoryNames = $categoryNames ?? [];

    // Fiyat formatla (kuruş -> TL, KDV dahil)
    $formatPrice = function ($kurus) {
        if ($kurus === null || $kurus === '') {
            return null;
        }
        return number_format($kurus / 100, 2, ',', '.') . ' ₺';
    };
    $minPriceFormatted = $formatPrice($minPrice);
    $maxPriceFormatted = $formatPrice($maxPrice);
    $hasPrices = $minPriceFormatted !== null && $maxPriceFormatted !== null;

    // Örnek ürün isimlerini birleştir (ilk 5)
    $sampleProductsText = collect($sampleProducts)->take(5)->implode(', ');

    // Kategori isimlerini birleştir
    $categoryNamesText = collect($categoryNames)->take(5)->implode(', ');

    // SEO bölümleri - Dinamik içerik üretimi
    $isCollectionPage = !empty($categoryNames) || ($description && $description !== __('storefront.home_faq.default_description'));

    // #seo-genel
    $seoGenelTitle = str_replace('{title}', $title, __('storefront.home_faq.seo.genel.title'));
    if ($isCollectionPage) {
        $seoGenelContent = str_replace(
            ['{description}', '{count}', '{sample_products}'],
            [$description, $productCount, $sampleProductsText ?: 'çeşitli modeller'],
            __('storefront.home_faq.seo.genel.content_collections')
        );
    } else {
        $seoGenelContent = str_replace(
            ['{description}', '{count}', '{sample_products}'],
            [$description, $productCount, $sampleProductsText ?: $categoryNamesText ?: 'çeşitli modeller'],
            __('storefront.home_faq.seo.genel.content_products')
        );
    }

    // #seo-secim
    $seoSecimTitle = str_replace('{title}', $title, __('storefront.home_faq.seo.secim.title'));
    $seoSecimContent = str_replace('{title}', $title, __('storefront.home_faq.seo.secim.content'));

    // #seo-fiyatlar
    $seoFiyatlarTitle = str_replace('{title}', $title, __('storefront.home_faq.seo.fiyatlar.title'));
    if ($hasPrices) {
        $seoFiyatlarContent = str_replace(
            ['{title}', '{count}', '{min_price}', '{max_price}'],
            [$title, $productCount, $minPriceFormatted, $maxPriceFormatted],
            __('storefront.home_faq.seo.fiyatlar.content_with_prices')
        );
    } else {
        $seoFiyatlarContent = str_replace(
            ['{title}', '{count}'],
            [$title, $productCount],
            __('storefront.home_faq.seo.fiyatlar.content_no_prices')
        );
    }

    // Dinamik SSS soru-cevapları
    $questions = [
        [
            'question' => str_replace('{title}', $title, __('storefront.home_faq.questions_templates.products_in_category')),
            'answer' => str_replace(
                ['{title}', '{count}', '{sample_products}'],
                [$title, $productCount, $sampleProductsText ?: $categoryNamesText ?: 'çeşitli modeller'],
                __('storefront.home_faq.answers_templates.products_in_category')
            ),
        ],
        [
            'question' => str_replace('{title}', $title, __('storefront.home_faq.questions_templates.price_range')),
            'answer' => $hasPrices
                ? str_replace(
                    ['{title}', '{min_price}', '{max_price}'],
                    [$title, $minPriceFormatted, $maxPriceFormatted],
                    __('storefront.home_faq.answers_templates.price_range_with_prices')
                )
                : str_replace(
                    '{title}',
                    $title,
                    __('storefront.home_faq.answers_templates.price_range_no_prices')
                ),
        ],
        [
            'question' => __('storefront.home_faq.questions_templates.filter_compare'),
            'answer' => __('storefront.home_faq.answers_templates.filter_compare'),
        ],
        [
            'question' => __('storefront.home_faq.questions_templates.stock_discount'),
            'answer' => __('storefront.home_faq.answers_templates.stock_discount'),
        ],
        [
            'question' => __('storefront.home_faq.questions_templates.payment_delivery'),
            'answer' => __('storefront.home_faq.answers_templates.payment_delivery'),
        ],
    ];

    // FAQPage JSON-LD şeması
    $jsonLd = [
        '@context' => 'https://schema.org',
        '@type' => 'FAQPage',
        'mainEntity' => collect($questions)->map(function ($item) {
            return [
                '@type' => 'Question',
                'name' => (string) ($item['question'] ?? ''),
                'acceptedAnswer' => [
                    '@type' => 'Answer',
                    'text' => (string) ($item['answer'] ?? ''),
                ],
            ];
        })->values()->all(),
    ];
@endphp

<!-- Tek kök element (Livewire multiple root element hatasını önler) -->
<div class="faq-component-root" style="display: contents;">
    <section id="seo-sss" aria-labelledby="seo-sss-heading" class="w-full pt-8 pb-10 sm:pb-12">
        <!-- FAQPage JSON-LD Structured Data -->
        <script type="application/ld+json">{!! json_encode($jsonLd, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>

        <div class="liquid-glass-card rounded-2xl !overflow-visible">
            <div class="grid grid-cols-1 items-start gap-8 lg:grid-cols-12 p-4 sm:p-6 lg:p-8">
                {{-- SOL SÜTUN: Sticky İçindekiler Listesi --}}
                <aside class="lg:col-span-3 lg:sticky lg:top-24 lg:self-start pt-0 mt-0 space-y-6" aria-label="Bu sayfadaki bölümler">
                    <div>
                        <h2 class="text-lg sm:text-xl font-bold text-slate-900 dark:text-white tracking-tight">
                            {{ $title }}
                        </h2>
                        <p class="mt-2 text-sm text-slate-600 dark:text-slate-400 leading-relaxed">
                            {{ $description }}
                        </p>
                    </div>

                    <nav aria-label="Sayfa içinde gezinme">
                        <ol class="space-y-3 border-l border-slate-200 dark:border-white/15 pl-4" role="list">
                            <li>
                                <a href="#seo-genel"
                                   class="flex items-center gap-2 text-sm font-medium text-slate-700 dark:text-slate-300 transition-colors hover:text-indigo-600 dark:hover:text-indigo-400 group">
                                    <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-slate-100 dark:bg-slate-800 text-xs font-bold text-slate-600 dark:text-slate-400 group-hover:bg-indigo-100 dark:group-hover:bg-indigo-900/30 group-hover:text-indigo-700 dark:group-hover:text-indigo-300 transition-colors" aria-hidden="true">1</span>
                                    <span>{{ $seoGenelTitle }}</span>
                                </a>
                            </li>
                            <li>
                                <a href="#seo-secim"
                                   class="flex items-center gap-2 text-sm font-medium text-slate-700 dark:text-slate-300 transition-colors hover:text-indigo-600 dark:hover:text-indigo-400 group">
                                    <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-slate-100 dark:bg-slate-800 text-xs font-bold text-slate-600 dark:text-slate-400 group-hover:bg-indigo-100 dark:group-hover:bg-indigo-900/30 group-hover:text-indigo-700 dark:group-hover:text-indigo-300 transition-colors" aria-hidden="true">2</span>
                                    <span>{{ $seoSecimTitle }}</span>
                                </a>
                            </li>
                            <li>
                                <a href="#seo-fiyatlar"
                                   class="flex items-center gap-2 text-sm font-medium text-slate-700 dark:text-slate-300 transition-colors hover:text-indigo-600 dark:hover:text-indigo-400 group">
                                    <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-slate-100 dark:bg-slate-800 text-xs font-bold text-slate-600 dark:text-slate-400 group-hover:bg-indigo-100 dark:group-hover:bg-indigo-900/30 group-hover:text-indigo-700 dark:group-hover:text-indigo-300 transition-colors" aria-hidden="true">3</span>
                                    <span>{{ $seoFiyatlarTitle }}</span>
                                </a>
                            </li>
                            <li>
                                <a href="#seo-sss"
                                   class="flex items-center gap-2 text-sm font-medium text-slate-700 dark:text-slate-300 transition-colors hover:text-indigo-600 dark:hover:text-indigo-400 group">
                                    <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-slate-100 dark:bg-slate-800 text-xs font-bold text-slate-600 dark:text-slate-400 group-hover:bg-indigo-100 dark:group-hover:bg-indigo-900/30 group-hover:text-indigo-700 dark:group-hover:text-indigo-300 transition-colors" aria-hidden="true">4</span>
                                    <span>Sıkça Sorulan Sorular</span>
                                </a>
                            </li>
                        </ol>
                    </nav>
                </aside>

                {{-- SAĞ SÜTUN: SEO İçerik + SSS --}}
                <div class="lg:col-span-9 space-y-6 sm:space-y-8">
                    {{-- #seo-genel --}}
                    <article id="seo-genel" aria-labelledby="seo-genel-heading" class="scroll-mt-24">
                        <h3 id="seo-genel-heading" class="text-xl font-bold text-slate-900 dark:text-white tracking-tight">
                            {{ $seoGenelTitle }}
                        </h3>
                        <div class="mt-3 prose prose-slate dark:prose-invert max-w-none text-sm sm:text-base leading-relaxed">
                            <p>{{ $seoGenelContent }}</p>
                        </div>
                    </article>

                    {{-- #seo-secim --}}
                    <article id="seo-secim" aria-labelledby="seo-secim-heading" class="scroll-mt-24">
                        <h3 id="seo-secim-heading" class="text-xl font-bold text-slate-900 dark:text-white tracking-tight">
                            {{ $seoSecimTitle }}
                        </h3>
                        <div class="mt-3 prose prose-slate dark:prose-invert max-w-none text-sm sm:text-base leading-relaxed">
                            <p>{{ $seoSecimContent }}</p>
                        </div>
                    </article>

                    {{-- #seo-fiyatlar --}}
                    <article id="seo-fiyatlar" aria-labelledby="seo-fiyatlar-heading" class="scroll-mt-24">
                        <h3 id="seo-fiyatlar-heading" class="text-xl font-bold text-slate-900 dark:text-white tracking-tight">
                            {{ $seoFiyatlarTitle }}
                        </h3>
                        <div class="mt-3 prose prose-slate dark:prose-invert max-w-none text-sm sm:text-base leading-relaxed">
                            <p>{{ $seoFiyatlarContent }}</p>
                        </div>
                    </article>

                    {{-- #seo-sss: Sıkça Sorulan Sorular Akordeonu --}}
                    <article id="seo-sss" aria-labelledby="seo-sss-heading" class="scroll-mt-24">
                        <header class="mb-4 sm:mb-6">
                            <h3 id="seo-sss-heading" class="text-xl font-bold text-slate-900 dark:text-white tracking-tight">
                                Sıkça Sorulan Sorular
                            </h3>
                        </header>

                        <dl class="space-y-3" role="list">
                            @foreach ($questions as $index => $item)
                                <div class="liquid-glass rounded-xl overflow-hidden" role="listitem">
                                    <details class="group {{ $index === 0 ? 'open' : '' }}">
                                        <summary
                                            class="flex cursor-pointer list-none items-center justify-between gap-4 px-4 py-4 min-h-[44px] text-left text-sm font-semibold text-slate-900 dark:text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 focus-visible:ring-offset-slate-50 dark:focus-visible:ring-offset-slate-950 [&::-webkit-details-marker]:hidden"
                                            aria-expanded="{{ $index === 0 ? 'true' : 'false' }}"
                                            aria-controls="faq-answer-{{ $index }}"
                                        >
                                            <span class="flex-1 pr-4 text-balance">{{ $item['question'] }}</span>
                                            <svg
                                                class="h-5 w-5 shrink-0 text-slate-400 dark:text-slate-500 transition-transform duration-200 group-open:rotate-180"
                                                fill="none"
                                                viewBox="0 0 24 24"
                                                stroke="currentColor"
                                                stroke-width="2"
                                                aria-hidden="true"
                                            >
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                                            </svg>
                                        </summary>
                                        <div
                                            id="faq-answer-{{ $index }}"
                                            class="px-4 pb-4 text-sm leading-relaxed text-slate-600 dark:text-slate-300"
                                            role="region"
                                            aria-labelledby="faq-answer-{{ $index }}"
                                        >
                                            <p>{{ $item['answer'] }}</p>
                                        </div>
                                    </details>
                                </div>
                            @endforeach
                        </dl>
                    </article>
                </div>
            </div>
        </div>
    </section>
</div>