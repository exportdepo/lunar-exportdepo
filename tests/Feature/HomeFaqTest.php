<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomeFaqTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function products_page_renders_home_faq_with_dynamic_seo_and_faq()
    {
        $response = $this->get('/urunler');

        $response->assertStatus(200);

        // Sol sütun: içindekiler bağlantıları (4 bölüm: genel, seçim, fiyatlar, sss)
        $response->assertSee('href="#seo-genel"', false);
        $response->assertSee('href="#seo-secim"', false);
        $response->assertSee('href="#seo-fiyatlar"', false);
        $response->assertSee('href="#seo-sss"', false);

        // Sağ sütun: 4 SEO alt başlık
        $response->assertSee('id="seo-genel"', false);
        $response->assertSee('id="seo-secim"', false);
        $response->assertSee('id="seo-fiyatlar"', false);
        $response->assertSee('id="seo-sss"', false);

        // SSS bölümü: 5 dinamik Türkçe soru + cevap (ürün/koleksiyon odaklı)
        // Sorular artık "Ürünler" başlığıyla dinamik oluşturuluyor
        $response->assertSee('Ürünler kategorisinde hangi ürünler bulunuyor?', false);
        $response->assertSee('Ürünler fiyatları ne kadar?', false);
        $response->assertSee('Ürünleri nasıl filtreleyip karşılaştırabilirim?', false);
        $response->assertSee('Stok durumu ve indirimli ürünleri nasıl takip edebilirim?', false);
        $response->assertSee('Ödeme ve sipariş teslimat seçenekleri nelerdir?', false);

        // Cevapların da render edildiğini kontrol et (en az bir kelime)
        $response->assertSee('toplam', false); // ürün sayısı referansı
        $response->assertSee('filtreleyip karşılaştırabilirsiniz', false);
        $response->assertSee('Stokta', false);
        $response->assertSee('Visa, Mastercard', false);
        $response->assertSee('0552 528 61 53', false);

        // <summary> içinde iç içe <button> YOK (native details/summary)
        $html = $response->getContent();
        $this->assertStringNotContainsString('<summary><button', $html);
        $this->assertStringNotContainsString('<summary> <button', $html);
        $this->assertStringNotContainsString("<summary>\n<button", $html);

        // Geçerli FAQPage JSON-LD şeması render edildi
        $response->assertSee('"@context":"https://schema.org"', false);
        $response->assertSee('"@type":"FAQPage"', false);
        $response->assertSee('"mainEntity"', false);
        $response->assertSee('"@type":"Question"', false);
        $response->assertSee('"acceptedAnswer"', false);
        $response->assertSee('"@type":"Answer"', false);

        // İlk <details> open niteliğiyle gelir (varsayılan açık)
        $this->assertStringContainsString('class="group open"', $html);
    }

    /** @test */
    public function collection_page_renders_home_faq_with_collection_data()
    {
        // Koleksiyon sayfası için view test yapıyoruz (route model binding gerektirir)
        $html = view('components.storefront.home-faq', [
            'title' => 'Test Koleksiyonu',
            'description' => 'Bu test koleksiyonu açıklamasıdır.',
            'productCount' => 42,
            'minPrice' => 150000, // 1.500,00 ₺
            'maxPrice' => 850000, // 8.500,00 ₺
            'sampleProducts' => ['Ürün A', 'Ürün B', 'Ürün C'],
            'categoryNames' => ['Alt Kategori 1', 'Alt Kategori 2'],
        ])->render();

        // Koleksiyon başlığı ve açıklaması
        $this->assertStringContainsString('Test Koleksiyonu', $html);
        $this->assertStringContainsString('Bu test koleksiyonu açıklamasıdır.', $html);

        // TOC bağlantıları koleksiyon başlığıyla
        $this->assertStringContainsString('Test Koleksiyonu Ürünleri', $html);
        $this->assertStringContainsString('Test Koleksiyonu Seçerken Nelere Dikkat Edilmeli?', $html);
        $this->assertStringContainsString('Test Koleksiyonu Fiyatları', $html);

        // Fiyat aralığı formatlı görünmeli (1.500,00 ₺ – 8.500,00 ₺)
        $this->assertStringContainsString('1.500,00 ₺', $html);
        $this->assertStringContainsString('8.500,00 ₺', $html);

        // Ürün sayısı
        $this->assertStringContainsString('42', $html);

        // Örnek ürünler
        $this->assertStringContainsString('Ürün A', $html);
        $this->assertStringContainsString('Ürün B', $html);
        $this->assertStringContainsString('Ürün C', $html);

        // Dinamik SSS soruları koleksiyon başlığıyla
        $this->assertStringContainsString('Test Koleksiyonu kategorisinde hangi ürünler bulunuyor?', $html);
        $this->assertStringContainsString('Test Koleksiyonu fiyatları ne kadar?', $html);

        // Cevaplarda gerçek veriler
        $this->assertStringContainsString('toplam 42 ürün', $html);
        $this->assertStringContainsString('1.500,00 ₺ ile 8.500,00 ₺', $html);
    }

    /** @test */
    public function home_page_does_not_render_home_faq_component()
    {
        $response = $this->get('/');

        $response->assertStatus(200);

        // Anasayfada home-faq bileşeni render EDİLMEMELİ
        // Bileşen sadece /urunler ve koleksiyon sayfalarında çağrılıyor
        $html = $response->getContent();

        // SSS bölümünün ID'si anasayfada olmamalı
        $this->assertStringNotContainsString('id="seo-sss"', $html);
        $this->assertStringNotContainsString('id="seo-genel"', $html);
        $this->assertStringNotContainsString('id="seo-secim"', $html);
        $this->assertStringNotContainsString('id="seo-fiyatlar"', $html);

        // FAQPage JSON-LD anasayfada olmamalı
        $this->assertStringNotContainsString('"@type":"FAQPage"', $html);
    }

    /** @test */
    public function home_faq_component_has_no_nested_button_in_summary()
    {
        // Blade bileşenini doğrudan render edip test et
        $html = view('components.storefront.home-faq', [
            'title' => 'Test Başlığı',
            'description' => 'Test açıklaması',
            'productCount' => 10,
            'minPrice' => 100000,
            'maxPrice' => 500000,
            'sampleProducts' => ['Ürün 1', 'Ürün 2'],
            'categoryNames' => ['Kategori 1'],
        ])->render();

        // <summary> içinde <button> YOK
        $this->assertStringNotContainsString('<summary><button', $html);
        $this->assertStringNotContainsString('<summary> <button', $html);

        // Native <details> ve <summary> kullanılmış
        $this->assertStringContainsString('<details class="group', $html);
        $this->assertStringContainsString('class="flex cursor-pointer list-none', $html);

        // Cevap metni doğrudan render edilmiş (div içinde p)
        $this->assertStringContainsString('class="px-4 pb-4 text-sm leading-relaxed text-slate-600 dark:text-slate-300"', $html);
        $this->assertStringContainsString('<p>Test Başlığı', $html);

        // İlk details open
        $this->assertStringContainsString('class="group open"', $html);
    }

    /** @test */
    public function home_faq_component_renders_five_dynamic_questions_with_answers()
    {
        $html = view('components.storefront.home-faq', [
            'title' => 'Test Ürünler',
            'description' => 'Test açıklaması',
            'productCount' => 25,
            'minPrice' => 200000,
            'maxPrice' => 600000,
            'sampleProducts' => ['Model X', 'Model Y'],
            'categoryNames' => ['Kategori A'],
        ])->render();

        // 5 dinamik soru var
        $questions = [
            'Test Ürünler kategorisinde hangi ürünler bulunuyor?',
            'Test Ürünler fiyatları ne kadar?',
            'Ürünleri nasıl filtreleyip karşılaştırabilirim?',
            'Stok durumu ve indirimli ürünleri nasıl takip edebilirim?',
            'Ödeme ve sipariş teslimat seçenekleri nelerdir?',
        ];

        foreach ($questions as $question) {
            $this->assertStringContainsString($question, $html);
        }

        // Cevaplarda dinamik veriler
        $this->assertStringContainsString('toplam 25 ürün', $html);
        $this->assertStringContainsString('2.000,00 ₺ ile 6.000,00 ₺', $html);
        $this->assertStringContainsString('Model X', $html);
        $this->assertStringContainsString('Model Y', $html);
        $this->assertStringContainsString('filtreleyip karşılaştırabilirsiniz', $html);
        $this->assertStringContainsString('Stokta', $html);
        $this->assertStringContainsString('Visa, Mastercard', $html);
        $this->assertStringContainsString('0552 528 61 53', $html);
    }

    /** @test */
    public function home_faq_component_handles_missing_prices_gracefully()
    {
        $html = view('components.storefront.home-faq', [
            'title' => 'Fiyatsız Kategori',
            'description' => 'Açıklama',
            'productCount' => 10,
            'minPrice' => null,
            'maxPrice' => null,
            'sampleProducts' => [],
            'categoryNames' => [],
        ])->render();

        // Fiyat aralığı olmadığında "Fiyatlar ürün sayfalarında listelenir" mesajı
        $this->assertStringContainsString('Fiyatsız Kategori Fiyatları', $html);
        $this->assertStringContainsString('fiyatlar ürün sayfalarında listelenir', $html);
        $this->assertStringNotContainsString('₺', $html); // Para birimi göstermemeli
    }

    /** @test */
    public function home_faq_component_has_correct_aria_attributes()
    {
        $html = view('components.storefront.home-faq', [
            'title' => 'Test Başlığı',
            'description' => 'Test açıklaması',
            'productCount' => 5,
            'minPrice' => 100000,
            'maxPrice' => 500000,
            'sampleProducts' => [],
            'categoryNames' => [],
        ])->render();

        // summary'de aria-expanded ve aria-controls var
        $this->assertStringContainsString('aria-expanded="true"', $html); // İlk öğe
        $this->assertStringContainsString('aria-expanded="false"', $html); // Diğerleri
        $this->assertStringContainsString('aria-controls="faq-answer-', $html);

        // Cevap div'inde id ve role
        $this->assertStringContainsString('id="faq-answer-0"', $html);
        $this->assertStringContainsString('role="region"', $html);
        $this->assertStringContainsString('aria-labelledby="faq-answer-0"', $html);
    }

    /** @test */
    public function home_faq_component_has_sticky_toc_in_left_column()
    {
        $html = view('components.storefront.home-faq', [
            'title' => 'Test Başlığı',
            'description' => 'Test açıklaması',
            'productCount' => 5,
            'minPrice' => 100000,
            'maxPrice' => 500000,
            'sampleProducts' => [],
            'categoryNames' => [],
        ])->render();

        // Sol sütun sticky - pt-0 mt-0 ile üst hizalama sağlanır
        $this->assertStringContainsString('lg:sticky lg:top-24 lg:self-start pt-0 mt-0', $html);

        // Numaralı bölüm bağlantıları (4 adet)
        $this->assertStringContainsString('href="#seo-genel"', $html);
        $this->assertStringContainsString('href="#seo-secim"', $html);
        $this->assertStringContainsString('href="#seo-fiyatlar"', $html);
        $this->assertStringContainsString('href="#seo-sss"', $html);

        // Sayı rozetleri (1, 2, 3, 4)
        $this->assertStringContainsString('>1<', $html);
        $this->assertStringContainsString('>2<', $html);
        $this->assertStringContainsString('>3<', $html);
        $this->assertStringContainsString('>4<', $html);

        // Border-left çizgisi
        $this->assertStringContainsString('border-l border-slate-200 dark:border-white/15 pl-4', $html);
    }

    /** @test */
    public function home_faq_component_has_no_double_horizontal_padding()
    {
        $html = view('components.storefront.home-faq', [
            'title' => 'Test Başlığı',
            'description' => 'Test açıklaması',
            'productCount' => 5,
            'minPrice' => 100000,
            'maxPrice' => 500000,
            'sampleProducts' => [],
            'categoryNames' => [],
        ])->render();

        // Bileşen KENDİSİ max-w-7xl ve yatay padding (px-4 sm:px-6 lg:px-8) KULLANMAMALI
        // Çünkü products-page.blade.php ve collection-page.blade.php zaten bu konteyner sağlıyor
        $this->assertStringNotContainsString('mx-auto max-w-7xl px-4 pb-16 pt-8 sm:px-6 lg:px-8', $html);
        $this->assertStringNotContainsString('max-w-7xl px-4 sm:px-6 lg:px-8', $html);

        // Bunun yerine section sadece w-full pt-10 pb-12 kullanmalı
        $this->assertStringContainsString('class="w-full pt-10 pb-12"', $html);
    }

    /** @test */
    public function home_faq_component_has_grid_items_start_and_overflow_visible()
    {
        $html = view('components.storefront.home-faq', [
            'title' => 'Test Başlığı',
            'description' => 'Test açıklaması',
            'productCount' => 5,
            'minPrice' => 100000,
            'maxPrice' => 500000,
            'sampleProducts' => [],
            'categoryNames' => [],
        ])->render();

        // Grid items-start ile sol/sağ sütun üstten hizalanmalı
        $this->assertStringContainsString('grid grid-cols-1 items-start gap-8 lg:grid-cols-12 p-6 sm:p-8', $html);

        // liquid-glass-card overflow-hidden yerine !overflow-visible (sticky için) kullanmalı
        $this->assertStringContainsString('liquid-glass-card rounded-2xl !overflow-visible', $html);
    }

    /** @test */
    public function home_faq_component_anchor_targets_have_scroll_margin()
    {
        $html = view('components.storefront.home-faq', [
            'title' => 'Test Başlığı',
            'description' => 'Test açıklaması',
            'productCount' => 5,
            'minPrice' => 100000,
            'maxPrice' => 500000,
            'sampleProducts' => [],
            'categoryNames' => [],
        ])->render();

        // Tüm çapa hedeflerinde scroll-mt-24 olmalı (yüzen header altından çıkmasın)
        $this->assertStringContainsString('id="seo-genel" aria-labelledby="seo-genel-heading" class="scroll-mt-24"', $html);
        $this->assertStringContainsString('id="seo-secim" aria-labelledby="seo-secim-heading" class="scroll-mt-24"', $html);
        $this->assertStringContainsString('id="seo-fiyatlar" aria-labelledby="seo-fiyatlar-heading" class="scroll-mt-24"', $html);
        $this->assertStringContainsString('id="seo-sss" aria-labelledby="seo-sss-heading" class="scroll-mt-24"', $html);
    }

    /** @test */
    public function home_faq_component_has_four_seo_articles_in_right_column()
    {
        $html = view('components.storefront.home-faq', [
            'title' => 'Test Başlığı',
            'description' => 'Test açıklaması',
            'productCount' => 5,
            'minPrice' => 100000,
            'maxPrice' => 500000,
            'sampleProducts' => [],
            'categoryNames' => [],
        ])->render();

        // 4 SEO article bloğu (genel, seçim, fiyatlar, sss)
        $this->assertStringContainsString('id="seo-genel"', $html);
        $this->assertStringContainsString('id="seo-secim"', $html);
        $this->assertStringContainsString('id="seo-fiyatlar"', $html);
        $this->assertStringContainsString('id="seo-sss"', $html);

        // Her article'da h3 başlığı var
        $this->assertStringContainsString('id="seo-genel-heading"', $html);
        $this->assertStringContainsString('id="seo-secim-heading"', $html);
        $this->assertStringContainsString('id="seo-fiyatlar-heading"', $html);
        $this->assertStringContainsString('id="seo-sss-heading"', $html);

        // Prose sınıfları ile içerik
        $this->assertStringContainsString('prose prose-slate dark:prose-invert', $html);
    }

    /** @test */
    public function home_faq_json_ld_matches_rendered_questions()
    {
        $html = view('components.storefront.home-faq', [
            'title' => 'JSON-LD Test',
            'description' => 'Açıklama',
            'productCount' => 15,
            'minPrice' => 300000,
            'maxPrice' => 700000,
            'sampleProducts' => ['Ürün 1'],
            'categoryNames' => [],
        ])->render();

        // JSON-LD script tag'i var
        $this->assertStringContainsString('<script type="application/ld+json">', $html);
        $this->assertStringContainsString('"@context":"https://schema.org"', $html);
        $this->assertStringContainsString('"@type":"FAQPage"', $html);

        // 5 soru JSON-LD'de de olmalı
        $this->assertStringContainsString('JSON-LD Test kategorisinde hangi ürünler bulunuyor?', $html);
        $this->assertStringContainsString('JSON-LD Test fiyatları ne kadar?', $html);
        $this->assertStringContainsString('Ürünleri nasıl filtreleyip karşılaştırabilirim?', $html);
        $this->assertStringContainsString('Stok durumu ve indirimli ürünleri nasıl takip edebilirim?', $html);
        $this->assertStringContainsString('Ödeme ve sipariş teslimat seçenekleri nelerdir?', $html);

        // Cevaplarda dinamik veriler JSON-LD'de de olmalı
        $this->assertStringContainsString('toplam 15 ürün', $html);
        $this->assertStringContainsString('3.000,00 ₺ ile 7.000,00 ₺', $html);
    }
}
