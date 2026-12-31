<?php

namespace Tests\Feature;

use App\Enums\StorefrontSectionType;
use App\Models\StorefrontSection;
use App\Models\StorefrontSectionItem;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

/**
 * HomeBannerSectionSeeder testleri.
 *
 * - 1 banner_grid_3 bölümü ve 3 öğe oluşturulduğunu doğrular
 * - İkinci kez çalıştırıldığında kopya kayıt üretmediğini (idempotent) doğrular
 * - HomePage üzerinde render edildiğini doğrular
 */
class HomeBannerSectionSeederTest extends TestCase
{
    /**
     * Seeder 1 banner_grid_3 bölümü ve 3 öğe oluşturmalı.
     */
    public function test_seeder_creates_one_section_and_three_items(): void
    {
        // Seeder'ı çalıştır
        Artisan::call('db:seed', ['--class' => 'Database\Seeders\HomeBannerSectionSeeder']);

        // 1 banner_grid_3 bölümü (Ana Sayfa = collection_id null)
        $section = StorefrontSection::where('collection_id', null)
            ->where('type', StorefrontSectionType::BannerGrid3)
            ->first();

        $this->assertNotNull($section, 'banner_grid_3 bölümü oluşturulmalı');
        $this->assertEquals('ExportDepo Hizmetler', $section->title_tr);
        $this->assertEquals('Teknik servis, güvenli ödeme ve dijital çözümler', $section->subtitle_tr);
        $this->assertEquals(10, $section->sort_order);
        $this->assertTrue($section->is_active);

        // 3 aktif öğe
        $items = $section->items()->where('is_active', true)->ordered()->get();
        $this->assertCount(3, $items);

        // Kart 1: Bağcılar Teknik Servis
        $item1 = $items->first();
        $this->assertEquals(1, $item1->sort_order);
        $this->assertEquals('Bilgisayar Satış & Onarım', $item1->label_tr);
        $this->assertEquals('Bağcılar Teknik Servis', $item1->badge_tr);
        $this->assertEquals('Yerinde bakım, parça yükseltme ve güvenilir donanım.', $item1->subtitle_tr);
        $this->assertEquals('Servis & Destek', $item1->cta_label_tr);
        $this->assertEquals('/iletisim', $item1->cta_url);
        $this->assertEquals('/images/banners/banner-service.jpeg', $item1->image_path);
        // toStorefrontArray() üzerinden çözümlenen image_url doğru public yolunu döndürmeli
        $item1Array = $item1->toStorefrontArray();
        $this->assertStringContainsString('/images/banners/banner-service.jpeg', $item1Array['image_url']);
        $this->assertFileExists(public_path('images/banners/banner-service.jpeg'));

        // Kart 2: Güvenli Ödeme
        $item2 = $items->get(1);
        $this->assertEquals(2, $item2->sort_order);
        $this->assertEquals('Kredi & Banka Kartı Avantajı', $item2->label_tr);
        $this->assertEquals('Güvenli Ödeme', $item2->badge_tr);
        $this->assertEquals('Visa ve Mastercard ile hızlı, korumalı alışveriş.', $item2->subtitle_tr);
        $this->assertEquals('Ürünleri Keşfet', $item2->cta_label_tr);
        $this->assertEquals('/urunler', $item2->cta_url);
        $this->assertEquals('/images/banners/banner-payment.jpeg', $item2->image_path);
        // toStorefrontArray() üzerinden çözümlenen image_url doğru public yolunu döndürmeli
        $item2Array = $item2->toStorefrontArray();
        $this->assertStringContainsString('/images/banners/banner-payment.jpeg', $item2Array['image_url']);
        $this->assertFileExists(public_path('images/banners/banner-payment.jpeg'));

        // Kart 3: Dijital Çözümler
        $item3 = $items->last();
        $this->assertEquals(3, $item3->sort_order);
        $this->assertEquals('Web Tasarım, Yazılım & SEO', $item3->label_tr);
        $this->assertEquals('Dijital Çözümler', $item3->badge_tr);
        $this->assertEquals('Markanız için modern web, uygulama ve reklam yönetimi.', $item3->subtitle_tr);
        $this->assertEquals('Teklif Alın', $item3->cta_label_tr);
        $this->assertEquals('/iletisim', $item3->cta_url);
        $this->assertEquals('/images/banners/banner-digital.jpeg', $item3->image_path);
        // toStorefrontArray() üzerinden çözümlenen image_url doğru public yolunu döndürmeli
        $item3Array = $item3->toStorefrontArray();
        $this->assertStringContainsString('/images/banners/banner-digital.jpeg', $item3Array['image_url']);
        $this->assertFileExists(public_path('images/banners/banner-digital.jpeg'));
    }

    /**
     * Seeder ikinci kez çalıştırıldığında kopya kayıt üretmemeli (idempotent).
     */
    public function test_seeder_is_idempotent_no_duplicates(): void
    {
        // İlk çalıştırma
        Artisan::call('db:seed', ['--class' => 'Database\Seeders\HomeBannerSectionSeeder']);

        $sectionCountBefore = StorefrontSection::where('collection_id', null)
            ->where('type', StorefrontSectionType::BannerGrid3)
            ->count();
        $itemCountBefore = StorefrontSectionItem::whereHas('section', function ($q) {
            $q->where('collection_id', null)->where('type', StorefrontSectionType::BannerGrid3);
        })->count();

        // İkinci çalıştırma
        Artisan::call('db:seed', ['--class' => 'Database\Seeders\HomeBannerSectionSeeder']);

        $sectionCountAfter = StorefrontSection::where('collection_id', null)
            ->where('type', StorefrontSectionType::BannerGrid3)
            ->count();
        $itemCountAfter = StorefrontSectionItem::whereHas('section', function ($q) {
            $q->where('collection_id', null)->where('type', StorefrontSectionType::BannerGrid3);
        })->count();

        // Kopya oluşmamalı
        $this->assertEquals(1, $sectionCountBefore);
        $this->assertEquals(3, $itemCountBefore);
        $this->assertEquals($sectionCountBefore, $sectionCountAfter, 'Bölüm sayısı artmamalı (idempotent)');
        $this->assertEquals($itemCountBefore, $itemCountAfter, 'Öğe sayısı artmamalı (idempotent)');
    }

    /**
     * HomePage üzerinde banner_grid_3 bölümü render edilmeli.
     */
    public function test_home_page_renders_banner_grid_3_section(): void
    {
        // Seeder'ı çalıştır
        Artisan::call('db:seed', ['--class' => 'Database\Seeders\HomeBannerSectionSeeder']);

        // HomePage'i render et
        $response = $this->get('/');
        $response->assertOk();

        // Bölüm başlığı render edilmeli
        $response->assertSee('ExportDepo Hizmetler');
        // Alt başlık render edilmeli
        $response->assertSee('Teknik servis, güvenli ödeme ve dijital çözümler');

        // Kart 1 içeriği
        $response->assertSee('Bilgisayar Satış & Onarım');
        $response->assertSee('Bağcılar Teknik Servis');
        $response->assertSee('Yerinde bakım, parça yükseltme ve güvenilir donanım.');
        $response->assertSee('Servis & Destek');

        // Kart 2 içeriği
        $response->assertSee('Kredi & Banka Kartı Avantajı');
        $response->assertSee('Güvenli Ödeme');
        $response->assertSee('Visa ve Mastercard ile hızlı, korumalı alışveriş.');
        $response->assertSee('Ürünleri Keşfet');

        // Kart 3 içeriği
        $response->assertSee('Web Tasarım, Yazılım & SEO');
        $response->assertSee('Dijital Çözümler');
        $response->assertSee('Markanız için modern web, uygulama ve reklam yönetimi.');
        $response->assertSee('Teklif Alın');

        // CTA linkleri doğru rotaları göstermeli (tam URL veya göreli olabilir)
        $response->assertSee('/iletisim');
        $response->assertSee('/urunler');

        // Görsel yolları render edilmeli
        $response->assertSee('banner-service.jpeg');
        $response->assertSee('banner-payment.jpeg');
        $response->assertSee('banner-digital.jpeg');
    }
}
