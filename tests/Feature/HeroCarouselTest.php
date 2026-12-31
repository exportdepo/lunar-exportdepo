<?php

namespace Tests\Feature;

use App\Models\HeroSlide;
use Lunar\FieldTypes\Text;
use Lunar\Models\Currency;
use Lunar\Models\Language;
use Lunar\Models\Price;
use Lunar\Models\Product;
use Lunar\Models\ProductVariant;
use Lunar\Models\TaxZone;
use Tests\TestCase;

/**
 * Hero Carousel vitrin testi (Full-Bleed Hero + İç Alt-Orta Nokta Göstergeleri).
 *
 * - Aktif slayt render (tek <h1> garantisi, fiyat/stok, CTA, görsel öncelikleri)
 * - Tam yüzey görsel sahne, yuvarlatık köşeler (rounded-2xl), kompakt yükseklik
 * - Koyu okunabilirlik gradyanı, içerik katmanı (güvenli yatay boşluk)
 * - Kenar okları (md+, left-3/right-3, koyu cam), sağ üst duraklat/oynat (koyu cam)
 * - İç alt-orta nokta göstergeleri (role="group", goTo, aktif w-5 cyan-400)
 * - Fallback hero (aktif slayt yokken)
 * - Arama modunda hero gizliliği
 */
class HeroCarouselTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Diller
        Language::factory()->create(['code' => 'tr', 'default' => true]);
        Language::factory()->create(['code' => 'en', 'default' => false]);

        // Para birimi (TRY)
        Currency::factory()->create([
            'code' => 'TRY',
            'name' => 'Turkish Lira',
            'exchange_rate' => 1,
            'decimal_places' => 2,
            'enabled' => true,
            'default' => true,
        ]);

        // Vergi bölgesi
        TaxZone::firstOrCreate(
            ['name' => 'Türkiye'],
            ['zone_type' => 'country', 'price_display' => 'tax_exclusive', 'active' => true, 'default' => true]
        );
    }

    /**
     * Ana sayfa: aktif hero carousel render edilir,
     * tek <h1>, fiyat/stok/CTA, görsel fetchpriority/eager/lazy doğrulanır.
     * Ham inline JS (clearInterval/setInterval) sızmamalı.
     */
    public function test_home_page_renders_active_hero_carousel_with_single_h1_and_product_spotlight(): void
    {
        // TR ve EN dili
        $languageTr = Language::where('code', 'tr')->first();
        $languageEn = Language::where('code', 'en')->first();

        // Yayınlanmış ürün
        $product = Product::factory()->create(['status' => 'published']);
        $product->urls()->delete();
        $product->urls()->create([
            'language_id' => $languageTr->id,
            'slug' => 'test-urun-tr',
            'default' => true,
        ]);
        $product->urls()->create([
            'language_id' => $languageEn->id,
            'slug' => 'test-product-en',
            'default' => true,
        ]);
        $product->update([
            'attribute_data' => collect([
                'name' => new Text('Test Ürünü'),
                'description' => new Text('Test ürün açıklaması.'),
            ]),
        ]);

        // Varyant + fiyat (299.00 TL = 29900 kuruş)
        $variant = ProductVariant::factory()->create([
            'product_id' => $product->id,
            'stock' => 15,
        ]);
        $currency = Currency::where('default', true)->first();
        Price::factory()->create([
            'priceable_type' => 'product_variant',
            'priceable_id' => $variant->id,
            'currency_id' => $currency->id,
            'price' => 29900,
        ]);

        // 1. Aktif slayt (ürün bağlı, override yok) - sort_order 1
        $slide1 = HeroSlide::factory()->create([
            'product_id' => $product->id,
            'is_active' => true,
            'starts_at' => null,
            'ends_at' => null,
            'sort_order' => 1,
            'badge_tr' => 'Yeni Sezon',
            'badge_en' => 'New Season',
            'title_tr' => null, // üründen düşecek
            'title_en' => null,
            'subtitle_tr' => null,
            'subtitle_en' => null,
            'cta_label_tr' => null,
            'cta_label_en' => null,
            'cta_url' => null,
            'image_path' => 'hero-slides/slide1.jpg',
        ]);

        // 2. Aktif slayt (özel kampanya, ürün yok) - sort_order 2
        $slide2 = HeroSlide::factory()->create([
            'product_id' => null,
            'is_active' => true,
            'starts_at' => null,
            'ends_at' => null,
            'sort_order' => 2,
            'badge_tr' => 'Kampanya',
            'badge_en' => 'Campaign',
            'title_tr' => 'Özel İndirim Haftası',
            'title_en' => 'Special Discount Week',
            'subtitle_tr' => 'Seçili ürünlerde %50\'ye varan indirimler. Kaçırmayın!',
            'subtitle_en' => 'Up to 50% off selected products. Don\'t miss out!',
            'cta_label_tr' => 'Kampanyayı Gör',
            'cta_label_en' => 'View Campaign',
            'cta_url' => '/kampanya/ozel-indirim-haftasi',
            'image_path' => 'hero-slides/slide2.jpg',
        ]);

        // 3. Pasif slayt (render edilmemeli) - sort_order 3
        HeroSlide::factory()->create([
            'product_id' => $product->id,
            'is_active' => false,
            'sort_order' => 3,
            'title_tr' => 'Pasif Slayt',
        ]);

        // 4. Gelecek tarihli slayt (render edilmemeli) - sort_order 4
        HeroSlide::factory()->create([
            'product_id' => $product->id,
            'is_active' => true,
            'starts_at' => now()->addDay(),
            'ends_at' => now()->addDays(2),
            'sort_order' => 4,
            'title_tr' => 'Gelecek Slayt',
        ]);

        // 5. Süresi dolmuş slayt (render edilmemeli) - sort_order 5
        HeroSlide::factory()->create([
            'product_id' => $product->id,
            'is_active' => true,
            'starts_at' => now()->subDays(2),
            'ends_at' => now()->subDay(),
            'sort_order' => 5,
            'title_tr' => 'Dolmuş Slayt',
        ]);

        // Ana sayfa isteği
        $response = $this->get('/');
        $response->assertOk();

        $html = $response->getContent();

        // HTML entity'leri decode et (Blade {{ }} çıktısı escape eder)
        $html = html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        // 1. Carousel kapsayıcısı ve x-data
        $this->assertStringContainsString('aria-roledescription="carousel"', $html);
        $this->assertStringContainsString('x-data="heroCarousel(2, 6000)"', $html);
        $this->assertStringContainsString('aria-label="'.__('storefront.hero.carousel_label').'"', $html);

        // 2. Tam olarak 1 adet <h1> (ilk slayt başlığı)
        $dom = new \DOMDocument;
        libxml_use_internal_errors(true);
        $dom->loadHTML($html);
        libxml_clear_errors();
        $xpath = new \DOMXPath($dom);

        $h1Nodes = $xpath->query('//h1');
        $this->assertCount(1, $h1Nodes, 'Sayfada tam olarak 1 adet <h1> olmalıdır');
        $this->assertStringContainsString('Test Ürünü', $h1Nodes->item(0)->textContent);

        // 3. İkinci slayt başlığı <h2> olmalı
        $h2Nodes = $xpath->query('//h2');
        $foundSlide2Title = false;
        foreach ($h2Nodes as $h2) {
            if (str_contains($h2->textContent, 'Özel İndirim Haftası')) {
                $foundSlide2Title = true;
                break;
            }
        }
        $this->assertTrue($foundSlide2Title, 'İkinci slayt başlığı <h2> ile render edilmelidir');

        // 4. Pasif/gelecek/dolmuş slaytlar render edilmemeli
        $this->assertStringNotContainsString('Pasif Slayt', $html);
        $this->assertStringNotContainsString('Gelecek Slayt', $html);
        $this->assertStringNotContainsString('Dolmuş Slayt', $html);

        // 5. Bağlı ürünün KDV dahil fiyatı (299.00 ₺ + %20 KDV = 358.80 ₺)
        $this->assertStringContainsString('358,80', $html);
        $this->assertStringContainsString('KDV dahil', $html);

        // 6. CTA bağlantısı (ürün slug ile)
        $this->assertStringContainsString('/urun/test-urun-tr', $html);
        $this->assertStringContainsString('Ürünü İncele', $html);

        // 7. İkinci slayt CTA
        $this->assertStringContainsString('/kampanya/ozel-indirim-haftasi', $html);
        $this->assertStringContainsString('Kampanyayı Gör', $html);

        // 8. İlk slayt görseli: fetchpriority="high" + loading="eager"
        $this->assertStringContainsString('fetchpriority="high"', $html);
        $this->assertStringContainsString('loading="eager"', $html);

        // 9. İkinci slayt görseli: loading="lazy" (hero carousel içindeki 2. görsel)
        // Hero carousel'deki ANA SAHNE görsellerinin loading attribute'larını DOM ile doğrula
        $dom = new \DOMDocument;
        libxml_use_internal_errors(true);
        $dom->loadHTML($html);
        libxml_clear_errors();
        $xpath = new \DOMXPath($dom);

        // Ana sahne slaytları (absolute inset-0 olanlar) içindeki img etiketlerini bul
        $mainSlideImgs = $xpath->query('//div[contains(@x-data, "heroCarousel")]//article[contains(@class, "absolute inset-0")]//img');
        $this->assertCount(2, $mainSlideImgs, 'Hero carousel ana sahnesinde tam olarak 2 görsel olmalıdır');

        // İlk görsel: loading="eager" + fetchpriority="high"
        $firstImg = $mainSlideImgs->item(0);
        $this->assertEquals('eager', $firstImg->getAttribute('loading'), 'İlk slayt görseli loading="eager" olmalıdır');
        $this->assertEquals('high', $firstImg->getAttribute('fetchpriority'), 'İlk slayt görseli fetchpriority="high" olmalıdır');

        // İkinci görsel: loading="lazy"
        $secondImg = $mainSlideImgs->item(1);
        $this->assertEquals('lazy', $secondImg->getAttribute('loading'), 'İkinci slayt görseli loading="lazy" olmalıdır');

        // 10. Erişilebilirlik kontrolleri: önceki/sonraki, duraklat/oynat
        $this->assertStringContainsString(__('storefront.hero.prev_slide'), $html);
        $this->assertStringContainsString(__('storefront.hero.next_slide'), $html);
        $this->assertStringContainsString(__('storefront.hero.pause'), $html);
        $this->assertStringContainsString(__('storefront.hero.play'), $html);

        // 11. Ham inline JS fonksiyon gövdesi sızmamalı (clearInterval/setInterval Blade içinde olmamalı)
        $this->assertStringNotContainsString('clearInterval(', $html);
        $this->assertStringNotContainsString('setInterval(', $html);

        // 12. Yeni yapı: absolute inset-0 slayt yığını (grid yığını YOK)
        $this->assertStringNotContainsString('col-start-1 row-start-1', $html);
        $this->assertStringContainsString('absolute inset-0', $html);

        // 13. Hero sahnesi kapsayıcısı: rounded-2xl overflow-hidden
        $this->assertStringContainsString('rounded-2xl overflow-hidden', $html);

        // 14. Kompakt yükseklikler: min-h-[215px] sm:min-h-[280px] md:min-h-[330px] lg:min-h-[380px]
        $this->assertStringContainsString('min-h-[215px]', $html);
        $this->assertStringContainsString('sm:min-h-[280px]', $html);
        $this->assertStringContainsString('md:min-h-[330px]', $html);
        $this->assertStringContainsString('lg:min-h-[380px]', $html);

        // 15. Aktif olmayan slayt (index 1) başlangıçta aria-hidden="true" ve inert olmalı
        $this->assertStringContainsString('aria-hidden="true"', $html);
        $this->assertStringContainsString('inert', $html);

        // 16. Transition sınıfları: transition-opacity duration-500 ease-out (slayt geçişi)
        $this->assertStringContainsString('transition-opacity duration-500 ease-out', $html);
        $this->assertStringContainsString('data-[active=true]:opacity-100', $html);
        $this->assertStringContainsString('data-[active=false]:opacity-0', $html);
        $this->assertStringContainsString('data-[active=true]:visible', $html);
        $this->assertStringContainsString('data-[active=false]:invisible', $html);
        $this->assertStringContainsString('data-[active=true]:z-10', $html);
        $this->assertStringContainsString('data-[active=false]:z-0', $html);
        $this->assertStringContainsString('data-[active=false]:pointer-events-none', $html);

        // 17. data-active attribute yaklaşımı
        $this->assertStringContainsString('data-active="true"', $html);
        $this->assertStringContainsString('data-active="false"', $html);
        $this->assertStringContainsString(':data-active="activeIndex ===', $html);

        // 18. Görsel scale geçişi (ken burns efekti)
        $this->assertStringContainsString('data-[active=true]:scale-100', $html);
        $this->assertStringContainsString('data-[active=false]:scale-105', $html);

        // 19. Koyu okunabilirlik gradyanı: mobil bg-gradient-to-t, masaüstü lg:bg-gradient-to-r
        $this->assertStringContainsString('bg-gradient-to-t from-slate-950/90 via-slate-950/55 to-slate-950/20', $html);
        $this->assertStringContainsString('lg:bg-gradient-to-r lg:from-slate-950/90 lg:via-slate-950/60 lg:to-transparent', $html);

        // 20. İçerik katmanı: güvenli yatay boşluk (md:px-16 lg:px-20)
        $this->assertStringContainsString('relative z-20 w-full max-w-xl', $html);
        $this->assertStringContainsString('p-4 pb-10 sm:p-6 sm:pb-11 md:px-16 lg:px-20', $html);

        // 21. Başlık sınıfları: text-white, kompakt text-lg sm:text-2xl lg:text-4xl
        $this->assertStringContainsString('text-white', $html);
        $this->assertStringContainsString('text-lg sm:text-2xl lg:text-4xl', $html);
        $this->assertStringContainsString('line-clamp-1', $html);
        $this->assertStringContainsString('line-clamp-2', $html);

        // 22. Alt açıklama: text-xs max-w-lg
        $this->assertStringContainsString('max-w-lg text-xs', $html);

        // 23. Fiyat ve CTA bloğu
        $this->assertStringContainsString('tabular-nums', $html);

        // 24. Fiyat: text-base sm:text-xl lg:text-2xl
        $this->assertStringContainsString('text-base sm:text-xl lg:text-2xl', $html);

        // 25. Birincil CTA: primary variant, mobilde kompakt px-3 py-1.5 text-xs sm:h-10 sm:px-4 sm:text-sm
        $this->assertStringContainsString('bg-indigo-600 text-white', $html);
        $this->assertStringContainsString('px-3 py-1.5 text-xs', $html);
        $this->assertStringContainsString('sm:h-10 sm:px-4 sm:text-sm', $html);

        // 26. İkincil CTA: glass variant, hidden sm:inline-flex
        $this->assertStringContainsString('hidden sm:inline-flex', $html);

        // 27. Kenar okları: hidden md:inline-flex, left-3/right-3, h-9 w-9, koyu cam (bg-slate-950/45)
        $this->assertStringContainsString('hidden md:inline-flex', $html);
        $this->assertStringContainsString('left-3 top-1/2', $html);
        $this->assertStringContainsString('right-3 top-1/2', $html);
        $this->assertStringContainsString('h-9 w-9', $html);
        $this->assertStringContainsString('bg-slate-950/45 text-white border border-white/20 backdrop-blur-md', $html);
        $this->assertStringContainsString('hover:bg-slate-950/70', $html);

        // 27b. Kenar oklarında çıplak "inline-flex" veya "flex" YOK (sadece hidden md:inline-flex olmalı, mobilde gizli kalsın)
        // Buton class'larında "hidden md:inline-flex" geçmeli ama ayrı bir satırda/bağlamda "inline-flex" (hidden'sız) YOK
        $this->assertStringNotContainsString('class="absolute left-3 top-1/2 -translate-y-1/2 hidden md:inline-flex z-20 inline-flex h-9', $html);
        $this->assertStringNotContainsString('class="absolute right-3 top-1/2 -translate-y-1/2 hidden md:inline-flex z-20 inline-flex h-9', $html);
        // Genel olarak carousel içinde prev/next butonlarına ait class özniteliklerinde " hidden md:inline-flex " dışında bağımsız "inline-flex" / "flex" geçmemeli
        $dom = new \DOMDocument;
        libxml_use_internal_errors(true);
        $dom->loadHTML($html);
        libxml_clear_errors();
        $xpath = new \DOMXPath($dom);
        // Prev/Next butonlarını aria-label ile bul
        $prevButtons = $xpath->query('//button[@aria-label="'.__('storefront.hero.prev_slide').'"]');
        $nextButtons = $xpath->query('//button[@aria-label="'.__('storefront.hero.next_slide').'"]');
        foreach ([$prevButtons, $nextButtons] as $buttons) {
            foreach ($buttons as $btn) {
                $classAttr = $btn->getAttribute('class');
                // class özniteliğinde "hidden md:inline-flex" geçmeli
                $this->assertStringContainsString('hidden md:inline-flex', $classAttr, 'Prev/Next butonunda "hidden md:inline-flex" sınıfı olmalıdır');
                // "hidden md:inline-flex" dışında, boşlukla ayrılmış bir "inline-flex" veya "flex" (yani responsive'siz) YOK olmalı
                $classes = preg_split('/\s+/', $classAttr);
                $hasBareInlineFlex = false;
                foreach ($classes as $cls) {
                    if ($cls === 'inline-flex' || $cls === 'flex') {
                        // Eğer bu sınıf "hidden" ve "md:inline-flex" içeren bir tokenin parçası DEĞILSE, bu çakışmadır
                        // Basit kontrol: class string'inde "hidden md:inline-flex" geçiyor ama ayrı bir "inline-flex" de var mı?
                        if (! str_contains($classAttr, 'hidden md:inline-flex') || strpos($classAttr, 'inline-flex') !== strrpos($classAttr, 'inline-flex')) {
                            // Daha basit: class özniteliğinde "hidden md:inline-flex" GEÇİYOR ama aynı zamanda başına/sonuna boşlukla "inline-flex" de var mı?
                            // Tailwind responsive tokenı "md:inline-flex" tek token olarak sayılır; "inline-flex" ayrı token olarak gelirse sorun
                        }
                    }
                }
                // Pratik assertion: class string'i "hidden md:inline-flex" İÇERMELİ, ama " inline-flex " (baştan/sondan boşlukla) YOKSA sadece responsive token kısmındaysa OK
                // Düzenli ifade: "hidden md:inline-flex" var, ve stringde " inline-flex " (baştan/sondan boşlukla) YOK (md:inline-flex hariç)
                $this->assertMatchesRegularExpression('/hidden md:inline-flex/', $classAttr);
                // " inline-flex " (boşluklu) YOK denetimi - md:inline-flex hariç
                $cleaned = preg_replace('/\bmd:inline-flex\b/', '', $classAttr);
                $this->assertStringNotContainsString(' inline-flex ', ' '.$cleaned.' ', 'Prev/Next butonunda responsive\'sız "inline-flex" sınıfı bulunmamalıdır (mobilde görünürlüğü bozar)');
                $cleaned2 = preg_replace('/\bmd:flex\b/', '', $classAttr);
                $this->assertStringNotContainsString(' flex ', ' '.$cleaned2.' ', 'Prev/Next butonunda responsive\'sız "flex" sınıfı bulunmamalıdır');
            }
        }

        // 28. Duraklat/Oynat: sağ üst köşe (top-2.5 right-2.5), h-8 w-8 sm:h-9 sm:w-9, koyu cam
        $this->assertStringContainsString('top-2.5 right-2.5', $html);
        $this->assertStringContainsString('sm:top-3 sm:right-3', $html);
        $this->assertStringContainsString('h-8 w-8 sm:h-9 sm:w-9', $html);
        $this->assertStringContainsString('bg-slate-950/45 text-white border border-white/20 backdrop-blur-md', $html);

        // 29. Nokta Göstergeleri (Pagination): İç alt-orta, role="group", koyu cam kapsül
        $this->assertStringContainsString('bottom-2.5 sm:bottom-3 left-1/2 -translate-x-1/2', $html);
        $this->assertStringContainsString('role="group"', $html);
        $this->assertStringContainsString('aria-label="'.__('storefront.hero.carousel_label').'"', $html);
        // Kapsül sınıfları (newline toleranslı kontrol)
        $this->assertStringContainsString('inline-flex', $html);
        $this->assertStringContainsString('flex-nowrap', $html);
        $this->assertStringContainsString('items-center', $html);
        $this->assertStringContainsString('gap-1.5', $html);
        $this->assertStringContainsString('rounded-full', $html);
        $this->assertStringContainsString('bg-slate-950/50', $html);
        $this->assertStringContainsString('px-3', $html);
        $this->assertStringContainsString('py-1.5', $html);
        $this->assertStringContainsString('backdrop-blur-md', $html);
        $this->assertStringContainsString('border border-white/10', $html);

        // 30. Nokta butonları: goTo, aria-current, aktif w-5 bg-cyan-400, pasif w-2 bg-white/45
        $this->assertStringContainsString('goTo(', $html);
        $this->assertStringContainsString('aria-current', $html);
        $this->assertStringContainsString('data-[active=true]:w-5 data-[active=true]:bg-cyan-400 data-[active=true]:scale-110', $html);
        $this->assertStringContainsString('data-[active=false]:w-2 data-[active=false]:bg-white/45', $html);

        // 31. THUMBNAIL STRIP YOK (kaldırıldı) - Sadece hero carousel içinde kontrol et
        $dom = new \DOMDocument;
        libxml_use_internal_errors(true);
        $dom->loadHTML($html);
        libxml_clear_errors();
        $xpath = new \DOMXPath($dom);

        // Hero carousel kapsülünü bul (x-data="heroCarousel" içinde)
        $heroCarousel = $xpath->query('//div[contains(@x-data, "heroCarousel")]');
        $this->assertGreaterThan(0, $heroCarousel->length, 'Hero carousel kapsülü bulunamadı');
        $carouselHtml = $dom->saveHTML($heroCarousel->item(0));

        $this->assertStringNotContainsString('overflow-x-auto snap-x snap-mandatory no-scrollbar', $carouselHtml);
        $this->assertStringNotContainsString('liquid-glass-card rounded-2xl p-2.5', $carouselHtml);
        $this->assertStringNotContainsString('role="tablist"', $carouselHtml);
        $this->assertStringNotContainsString('role="tab"', $carouselHtml);
        $this->assertStringNotContainsString('aria-selected', $carouselHtml);

        // 32. Slaytın aria-label düz string olmalı
        $this->assertStringContainsString('aria-label="1 / 2"', $html);
        $this->assertStringContainsString('aria-label="2 / 2"', $html);

        // 33. Duraklat/Oynat butonu etiketi: paused ? playLabel : pauseLabel
        $this->assertStringContainsString(':aria-label="paused ? playLabel : pauseLabel"', $html);
    }

    /**
     * Aktif slayt yokken fallback hero render edilir,
     * tek <h1> ile karşılama metni gelir, carousel yok.
     */
    public function test_home_page_falls_back_to_welcome_hero_when_no_active_slides_exist(): void
    {
        // Hiç slayt oluşturma (veya hepsi pasif)
        HeroSlide::factory()->create([
            'is_active' => false,
            'title_tr' => 'Pasif Slayt',
        ]);

        $response = $this->get('/');
        $response->assertOk();

        $html = $response->getContent();

        // HTML entity'leri decode et (Blade {{ }} çıktısı escape eder)
        $html = html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        // Fallback metinler
        $this->assertStringContainsString(__('storefront.hero.fallback_title'), $html);
        $this->assertStringContainsString(__('storefront.hero.fallback_subtitle'), $html);
        $this->assertStringContainsString(__('storefront.hero.fallback_badge'), $html);
        $this->assertStringContainsString(__('storefront.hero.fallback_primary_cta'), $html);
        $this->assertStringContainsString(__('storefront.hero.fallback_secondary_cta'), $html);

        // Carousel YOK
        $this->assertStringNotContainsString('aria-roledescription="carousel"', $html);
        $this->assertStringNotContainsString('heroCarousel', $html);

        // Tek <h1>
        $dom = new \DOMDocument;
        libxml_use_internal_errors(true);
        $dom->loadHTML($html);
        libxml_clear_errors();
        $xpath = new \DOMXPath($dom);

        $h1Nodes = $xpath->query('//h1');
        $this->assertCount(1, $h1Nodes);
        $this->assertStringContainsString(__('storefront.hero.fallback_title'), $h1Nodes->item(0)->textContent);
    }

    /**
     * Arama modunda (?q=...) hero carousel gizli kalır,
     * aktif slayt varken bile render edilmez.
     */
    public function test_home_search_hides_hero_carousel_even_when_active_slides_exist(): void
    {
        // Diller ve para birimi setUp'ta yapıldı

        // Yayınlanmış ürün
        $languageTr = Language::where('code', 'tr')->first();
        $product = Product::factory()->create(['status' => 'published']);
        $product->urls()->delete();
        $product->urls()->create([
            'language_id' => $languageTr->id,
            'slug' => 'aranan-urun',
            'default' => true,
        ]);
        $product->update([
            'attribute_data' => collect([
                'name' => new Text('Aranan Ürün'),
                'description' => new Text('Açıklama.'),
            ]),
        ]);

        // Aktif slayt
        HeroSlide::factory()->create([
            'product_id' => $product->id,
            'is_active' => true,
            'starts_at' => null,
            'ends_at' => null,
            'sort_order' => 1,
            'title_tr' => 'Hero Slayt Başlığı',
        ]);

        // Arama isteği
        $response = $this->get('/?q=aranan');
        $response->assertOk();

        $html = $response->getContent();

        // Carousel YOK
        $this->assertStringNotContainsString('aria-roledescription="carousel"', $html);
        $this->assertStringNotContainsString('heroCarousel', $html);

        // Slayt başlığı YOK
        $this->assertStringNotContainsString('Hero Slayt Başlığı', $html);

        // Arama sonuçları başlığı VAR
        $this->assertStringContainsString('arama sonuçları', $html);
    }
}
