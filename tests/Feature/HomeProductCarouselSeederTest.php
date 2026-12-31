<?php

namespace Tests\Feature;

use App\Enums\StorefrontSectionType;
use App\Models\StorefrontSection;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Str;
use Lunar\Models\Currency;
use Lunar\Models\Language;
use Lunar\Models\Product;
use Lunar\Models\TaxClass;
use Lunar\Models\TaxZone;
use Tests\TestCase;

/**
 * HomeProductCarouselSeeder testleri.
 *
 * - 1 product_carousel bölümü oluşturulduğunu doğrular
 * - İkinci kez çalıştırıldığında kopya kayıt üretmediğini (idempotent) doğrular
 * - HomePage üzerinde render edildiğini doğrular
 */
class HomeProductCarouselSeederTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Varsayılan dil, para birimi ve vergi bölgesi oluştur (Lunar URL generator için)
        Language::factory()->create(['code' => 'tr-'.Str::ulid(), 'default' => true]);
        Currency::query()->where('default', true)->update(['default' => false]);
        Currency::factory()->create(['code' => 'TRY'.Str::ulid(), 'default' => true]);
        TaxZone::query()->where('default', true)->exists() || TaxZone::factory()->create(['default' => true]);
        TaxClass::factory()->create();
    }

    /**
     * Seeder 1 product_carousel bölümü oluşturmalı.
     */
    public function test_seeder_creates_one_section(): void
    {
        // Seeder'ı çalıştır
        Artisan::call('db:seed', ['--class' => 'Database\Seeders\HomeProductCarouselSeeder']);

        // 1 product_carousel bölümü (Ana Sayfa = collection_id null)
        $section = StorefrontSection::where('collection_id', null)
            ->where('type', StorefrontSectionType::ProductCarousel)
            ->first();

        $this->assertNotNull($section, 'product_carousel bölümü oluşturulmalı');
        $this->assertEquals('Çok Satanlar', $section->title_tr);
        $this->assertNull($section->subtitle_tr);
        $this->assertEquals('Tümünü Gör', $section->cta_label_tr);
        $this->assertEquals('/urunler', $section->cta_url);
        $this->assertEquals(20, $section->sort_order);
        $this->assertTrue($section->is_active);

        // Config doğru olmalı
        $this->assertEquals(['source' => 'featured', 'limit' => 10], $section->config);
    }

    /**
     * Seeder ikinci kez çalıştırıldığında kopya kayıt üretmemeli (idempotent).
     */
    public function test_seeder_is_idempotent_no_duplicates(): void
    {
        // İlk çalıştırma
        Artisan::call('db:seed', ['--class' => 'Database\Seeders\HomeProductCarouselSeeder']);

        $sectionCountBefore = StorefrontSection::where('collection_id', null)
            ->where('type', StorefrontSectionType::ProductCarousel)
            ->count();

        // İkinci çalıştırma
        Artisan::call('db:seed', ['--class' => 'Database\Seeders\HomeProductCarouselSeeder']);

        $sectionCountAfter = StorefrontSection::where('collection_id', null)
            ->where('type', StorefrontSectionType::ProductCarousel)
            ->count();

        // Kopya oluşmamalı
        $this->assertEquals(1, $sectionCountBefore);
        $this->assertEquals($sectionCountBefore, $sectionCountAfter, 'Bölüm sayısı artmamalı (idempotent)');
    }

    /**
     * HomePage üzerinde product_carousel bölümü render edilmeli.
     */
    public function test_home_page_renders_product_carousel_section(): void
    {
        // Önce yayınlanmış ürünler oluştur (featured source için)
        Product::factory()->count(3)->create(['status' => 'published']);

        // Seeder'ı çalıştır
        Artisan::call('db:seed', ['--class' => 'Database\Seeders\HomeProductCarouselSeeder']);

        // HomePage'i render et
        $response = $this->get('/');
        $response->assertOk();

        // Bölüm başlığı render edilmeli
        $response->assertSee('Çok Satanlar');
        // Alt başlık artık render edilmemeli
        $response->assertDontSee('Müşterilerimizin en çok tercih ettiği ürünler');
        // CTA render edilmeli
        $response->assertSee('Tümünü Gör');
        $response->assertSee('/urunler');
    }

    /**
     * Config alanında source=featured ve limit=10 olmalı.
     */
    public function test_section_config_has_correct_source_and_limit(): void
    {
        Artisan::call('db:seed', ['--class' => 'Database\Seeders\HomeProductCarouselSeeder']);

        $section = StorefrontSection::where('collection_id', null)
            ->where('type', StorefrontSectionType::ProductCarousel)
            ->first();

        $this->assertNotNull($section);
        $this->assertArrayHasKey('source', $section->config);
        $this->assertArrayHasKey('limit', $section->config);
        $this->assertEquals('featured', $section->config['source']);
        $this->assertEquals(10, $section->config['limit']);
    }

    /**
     * İngilizce alanlar boş kalmalı (yalnızca Türkçe seed).
     */
    public function test_english_fields_remain_null(): void
    {
        Artisan::call('db:seed', ['--class' => 'Database\Seeders\HomeProductCarouselSeeder']);

        $section = StorefrontSection::where('collection_id', null)
            ->where('type', StorefrontSectionType::ProductCarousel)
            ->first();

        $this->assertNotNull($section);
        $this->assertNull($section->title_en);
        $this->assertNull($section->subtitle_en);
        $this->assertNull($section->cta_label_en);
    }
}
