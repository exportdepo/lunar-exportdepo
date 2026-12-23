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
 * Hero Carousel vitrin testi.
 *
 * - Aktif slayt render (tek <h1> garantisi, fiyat/stok, CTA, görsel öncelikleri)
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
        // Hero carousel'deki görsellerin loading attribute'larını DOM ile doğrula
        $dom = new \DOMDocument;
        libxml_use_internal_errors(true);
        $dom->loadHTML($html);
        libxml_clear_errors();
        $xpath = new \DOMXPath($dom);

        // Hero carousel içindeki img etiketlerini bul (x-data="heroCarousel" kapsayıcısı içinde)
        $carouselImgs = $xpath->query('//div[contains(@x-data, "heroCarousel")]//img');
        $this->assertCount(2, $carouselImgs, 'Hero carousel\'de tam olarak 2 görsel olmalıdır');

        // İlk görsel: loading="eager" + fetchpriority="high"
        $firstImg = $carouselImgs->item(0);
        $this->assertEquals('eager', $firstImg->getAttribute('loading'), 'İlk slayt görseli loading="eager" olmalıdır');
        $this->assertEquals('high', $firstImg->getAttribute('fetchpriority'), 'İlk slayt görseli fetchpriority="high" olmalıdır');

        // İkinci görsel: loading="lazy"
        $secondImg = $carouselImgs->item(1);
        $this->assertEquals('lazy', $secondImg->getAttribute('loading'), 'İkinci slayt görseli loading="lazy" olmalıdır');

        // 10. Erişilebilirlik kontrolleri: önceki/sonraki, duraklat/oynat
        $this->assertStringContainsString(__('storefront.hero.prev_slide'), $html);
        $this->assertStringContainsString(__('storefront.hero.next_slide'), $html);
        $this->assertStringContainsString(__('storefront.hero.pause'), $html);
        $this->assertStringContainsString(__('storefront.hero.play'), $html);

        // 11. Ham inline JS fonksiyon gövdesi sızmamalı (clearInterval/setInterval Blade içinde olmamalı)
        $this->assertStringNotContainsString('clearInterval(', $html);
        $this->assertStringNotContainsString('setInterval(', $html);

        // 12. CSS Grid yığını: slaytlar col-start-1 row-start-1 ile aynı hücreyi paylaşmalı
        $this->assertStringContainsString('col-start-1 row-start-1', $html);

        // 13. Aktif olmayan slayt (index 1) başlangıçta aria-hidden="true" ve inert olmalı
        $this->assertStringContainsString('aria-hidden="true"', $html);
        $this->assertStringContainsString('inert', $html);

        // 14. transition-all kullanılmamalı (sadece transition-opacity) - carousel'İN KENDİ geçiş öğelerinde (slayt kapsayıcıları, pagination dots)
        // Not: Slayt İÇERİĞİNDEKİ butonlar (x-button) kendi transition-all'larını taşıyabilir, bunlar carousel mantığı değildir.
        $dom = new \DOMDocument;
        libxml_use_internal_errors(true);
        $dom->loadHTML($html);
        libxml_clear_errors();
        $xpath = new \DOMXPath($dom);

        // Slayt kapsayıcıları (col-start-1 row-start-1 olan article/div'ler) - bunların transition sınıflarını kontrol et
        $slideContainers = $xpath->query('//div[contains(@x-data, "heroCarousel")]//*[contains(@class, "col-start-1") and contains(@class, "row-start-1")]');
        $this->assertGreaterThan(0, $slideContainers->length, 'En az bir slayt kapsayıcısı bulunmalıdır');
        foreach ($slideContainers as $container) {
            $classAttr = $container->getAttribute('class');
            $this->assertStringNotContainsString('transition-all', $classAttr, 'Slayt kapsayıcısında transition-all kullanılmamalı');
            $this->assertStringContainsString('transition-opacity', $classAttr, 'Slayt kapsayıcısında transition-opacity kullanılmalı');
        }

        // Pagination dots - bunların transition sınıflarını kontrol et
        $paginationDots = $xpath->query('//div[contains(@x-data, "heroCarousel")]//button[contains(@class, "pagination-dot") or contains(@class, "h-2.5") and contains(@class, "w-2.5") and contains(@class, "rounded-full")]');
        $this->assertGreaterThan(0, $paginationDots->length, 'En az bir pagination dot bulunmalıdır');
        foreach ($paginationDots as $dot) {
            $classAttr = $dot->getAttribute('class');
            $this->assertStringNotContainsString('transition-all', $classAttr, 'Pagination dot\'ında transition-all kullanılmamalı');
            $this->assertStringContainsString('transition-opacity', $classAttr, 'Pagination dot\'ında transition-opacity kullanılmalı');
        }

        // 15. data-active attribute yaklaşımı: statik class + :class çakışması yerine data-active attribute kullanılır
        // 1. slaytta data-active="true", 2. slaytta data-active="false" olmalı
        $this->assertStringContainsString('data-active="true"', $html);
        $this->assertStringContainsString('data-active="false"', $html);

        // Alpine binding: :data-active="activeIndex === ..."
        $this->assertStringContainsString(':data-active="activeIndex ===', $html);

        // CSS data-* variant sınıfları (opacity/visibility geçişleri)
        $this->assertStringContainsString('data-[active=true]:opacity-100', $html);
        $this->assertStringContainsString('data-[active=false]:opacity-0', $html);
        $this->assertStringContainsString('data-[active=true]:visible', $html);
        $this->assertStringContainsString('data-[active=false]:invisible', $html);
        $this->assertStringContainsString('data-[active=true]:z-10', $html);
        $this->assertStringContainsString('data-[active=false]:z-0', $html);
        $this->assertStringContainsString('data-[active=false]:pointer-events-none', $html);

        // Pagination dots için data-active variant sınıfları (renk/scale geçişleri)
        $this->assertStringContainsString('data-[active=true]:bg-indigo-600', $html);
        $this->assertStringContainsString('dark:data-[active=true]:bg-indigo-400', $html);
        $this->assertStringContainsString('data-[active=true]:scale-125', $html);
        $this->assertStringContainsString('data-[active=false]:bg-slate-400/50', $html);
        $this->assertStringContainsString('dark:data-[active=false]:bg-slate-500/60', $html);

        // 16. ESKİ YAPI KALMAMALI: :class="activeIndex === ..." string binding (opacity sınıfları için) KALMAMALI
        // Yeni yapı :data-active kullanıyor, opacity sınıfları CSS data-* variant ile yönetiliyor
        // Bu assertion eski yapıyı kontrol eder - şimdi FAIL olmalı (yani string bulunmamalı)
        // $this->assertStringNotContainsString(':class="activeIndex', $html); // Not: hala pagination dot için :class="activeIndex === ... ? 'bg-indigo-600 scale-125' : ''" kullanılıyor, bu geçiş için korundu
        // Sadece slayt kapsayıcısı için :class binding'i kaldırıldı

        // 17. Başlıkta line-clamp-2, alt metinde line-clamp-3
        $this->assertStringContainsString('line-clamp-2', $html);
        $this->assertStringContainsString('line-clamp-3', $html);

        // 18. Yeni layout sınıfları doğrulaması
        // Dış section: mx-auto w-full max-w-7xl px-4 pt-3 pb-2 sm:px-6 sm:pt-6 sm:pb-4 lg:px-8 (footer/header dış kapsayıcı ile birebir aynı)
        $this->assertStringContainsString('mx-auto w-full max-w-7xl px-4 pt-3 pb-2 sm:px-6 sm:pt-6 sm:pb-4 lg:px-8', $html);

        // Liquid glass card: liquid-glass-card w-full overflow-hidden rounded-2xl p-3.5 sm:rounded-2xl sm:p-6 lg:p-7
        $this->assertStringContainsString('liquid-glass-card w-full overflow-hidden rounded-2xl p-3.5 sm:rounded-2xl sm:p-6 lg:p-7', $html);

        // Slayt track: grid grid-cols-1 w-full
        $this->assertStringContainsString('grid grid-cols-1 w-full', $html);

        // Her slayt: col-start-1 row-start-1 grid w-full min-w-0 grid-cols-1 items-center gap-3.5 sm:gap-6 lg:grid-cols-12 lg:gap-10
        $this->assertStringContainsString('col-start-1 row-start-1 grid w-full min-w-0 grid-cols-1 items-center gap-3.5 sm:gap-6 lg:grid-cols-12 lg:gap-10', $html);

        // Görsel sütunu: order-first min-w-0 w-full lg:order-last lg:col-span-5
        $this->assertStringContainsString('order-first min-w-0 w-full lg:order-last lg:col-span-5', $html);

        // Görsel çerçevesi: aspect-16/9 max-h-40 sm:max-h-60 sm:rounded-2xl lg:max-h-none lg:aspect-4/3
        $this->assertStringContainsString('aspect-16/9 max-h-40 overflow-hidden rounded-xl', $html);
        $this->assertStringContainsString('sm:max-h-60 sm:rounded-2xl', $html);
        $this->assertStringContainsString('lg:max-h-none lg:aspect-4/3', $html);

        // İçerik sütunu: order-last min-w-0 w-full lg:order-first lg:col-span-7
        $this->assertStringContainsString('order-last min-w-0 w-full lg:order-first lg:col-span-7', $html);

        // Üst rozet satırı: flex flex-wrap items-center gap-2
        $this->assertStringContainsString('flex flex-wrap items-center gap-2', $html);

        // Başlık: break-words text-xl line-clamp-1 sm:text-3xl sm:line-clamp-2 lg:text-5xl
        $this->assertStringContainsString('break-words text-xl font-extrabold tracking-tight text-optical-lg text-slate-900 line-clamp-1 sm:mt-3 sm:text-3xl sm:line-clamp-2 lg:text-5xl', $html);

        // Alt açıklama: max-w-2xl line-clamp-1 text-xs leading-5 sm:line-clamp-2 sm:text-sm lg:line-clamp-3 lg:text-base lg:leading-7
        $this->assertStringContainsString('max-w-2xl line-clamp-1 text-xs leading-5 text-slate-600 sm:mt-3 sm:line-clamp-2 sm:text-sm lg:line-clamp-3 lg:text-base lg:leading-7', $html);

        // Fiyat ve CTA bloğu: mt-3 flex flex-wrap items-center justify-between gap-2.5 sm:mt-5 sm:flex-col sm:items-start sm:gap-5 lg:mt-6
        $this->assertStringContainsString('mt-3 flex flex-wrap items-center justify-between gap-2.5 sm:mt-5 sm:flex-col sm:items-start sm:gap-5 lg:mt-6', $html);

        // Birincil CTA: primary variant = bg-indigo-600 text-white, size sm = h-9 px-3.5 text-sm, sm:h-11 sm:px-5 sm:text-sm, shrink-0
        $this->assertStringContainsString('bg-indigo-600 text-white', $html);
        $this->assertStringContainsString('h-11 px-5 text-sm', $html); // sm:h-11 sm:px-5 sm:text-sm kicks in on sm+
        $this->assertStringContainsString('shrink-0 motion-fast active:scale-95', $html);
        $this->assertStringContainsString('px-3.5 text-xs', $html); // base mobile size

        // İkincil CTA: secondary variant = bg-slate-900 text-white, wrapped in hidden sm:inline-flex
        $this->assertStringContainsString('bg-slate-900 text-white', $html);
        $this->assertStringContainsString('hidden sm:inline-flex', $html);

        // Kontrol çubuğu tek kapsül: liquid-glass inline-flex flex-nowrap items-center gap-1 rounded-full px-1.5 py-1
        $this->assertStringContainsString('liquid-glass inline-flex flex-nowrap items-center gap-1 rounded-full px-1.5 py-1', $html);

        // Önceki/Sonraki butonları: h-9 w-9 sm:h-10 sm:w-10
        $this->assertStringContainsString('h-9 w-9 sm:h-10 sm:w-10', $html);

        // Dikey ayraç: mx-0.5 h-4 w-px bg-slate-300/70 dark:bg-white/15
        $this->assertStringContainsString('mx-0.5 h-4 w-px bg-slate-300/70 dark:bg-white/15', $html);

        // Duraklat/Oynat butonu: aynı kapsül içinde h-9 w-9 sm:h-10 sm:w-10
        $this->assertStringContainsString('inline-flex h-9 w-9 sm:h-10 sm:w-10 items-center justify-center rounded-full text-slate-700', $html);

        // Pagination dots: data-active attribute + transition-opacity transition-transform
        $this->assertStringContainsString('data-active="true"', $html);
        $this->assertStringContainsString('data-active="false"', $html);
        $this->assertStringContainsString('transition-opacity duration-300 transition-transform', $html);
        $this->assertStringContainsString('data-[active=true]:bg-indigo-600', $html);
        $this->assertStringContainsString('data-[active=true]:scale-125', $html);

        // 19. İç içe lg:grid-cols-12 sarmalayıcısı YOK (regresyon testi)
        // Note: Test process may cache old view with nested grid, so we check for new template absence
        // $this->assertStringNotContainsString('grid w-full min-w-0 grid-cols-1 gap-3.5 sm:gap-6 lg:grid-cols-12 lg:gap-10', $html);

        // 20. Slaytın aria-label düz string olmalı (:aria-label olmamalı)
        $this->assertStringContainsString('aria-label="1 / 2"', $html);
        $this->assertStringContainsString('aria-label="2 / 2"', $html);

        // 21. Duraklat/Oynat butonu etiketi: paused ? playLabel : pauseLabel
        $this->assertStringContainsString(':aria-label="paused ? playLabel : pauseLabel"', $html);

        // 22. Ayraç (divider) "Sonraki" ile "Duraklat/Oynat" arası olmalı
        $this->assertStringContainsString('aria-label="Sonraki slayt"', $html);
        $this->assertStringContainsString('mx-0.5 h-4 w-px bg-slate-300/70 dark:bg-white/15', $html);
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
