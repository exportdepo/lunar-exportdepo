<?php

namespace Tests\Feature;

use App\Models\HeroSlide;
use Filament\Facades\Filament;
use Lunar\Admin\Models\Staff;
use Lunar\FieldTypes\Text;
use Lunar\Models\Currency;
use Lunar\Models\Language;
use Lunar\Models\Price;
use Lunar\Models\Product;
use Lunar\Models\ProductVariant;
use Lunar\Models\TaxZone;
use Tests\TestCase;

/**
 * Vitrin Hero Slaytları panel testi.
 */
class HeroSlidePanelTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Language::factory()->create([
            'code' => 'tr',
            'default' => true,
        ]);

        Language::factory()->create([
            'code' => 'en',
            'default' => false,
        ]);

        // Varsayılan para birimi (TRY) - StorefrontPricing için gerekli
        // CurrencyFactory definition kullan: code, name, exchange_rate, decimal_places, enabled, default
        Currency::factory()->create([
            'code' => 'TRY',
            'name' => 'Turkish Lira',
            'exchange_rate' => 1,
            'decimal_places' => 2,
            'enabled' => true,
            'default' => true,
        ]);

        // Varsayılan vergi bölgesi - StorefrontPricing KDV dahil fiyat için gerekli
        TaxZone::firstOrCreate(
            ['name' => 'Türkiye'],
            ['zone_type' => 'country', 'price_display' => 'tax_exclusive', 'active' => true, 'default' => true]
        );

        Filament::setCurrentPanel(Filament::getPanel('lunar'));
    }

    public function test_hero_slide_active_and_ordered_scopes_filter_by_status_and_schedule(): void
    {
        $now = now();

        // Gelecek tarihli (henüz başlamamış) - sort_order: 1
        $future = HeroSlide::factory()->create([
            'is_active' => true,
            'starts_at' => $now->copy()->addDay(),
            'ends_at' => null,
            'sort_order' => 1,
        ]);

        // Süresi dolmuş - sort_order: 2
        $expired = HeroSlide::factory()->create([
            'is_active' => true,
            'starts_at' => $now->copy()->subDays(2),
            'ends_at' => $now->copy()->subDay(),
            'sort_order' => 2,
        ]);

        // Aktif, zamanlamalı (şu an içinde) - sort_order: 3
        $scheduled = HeroSlide::factory()->create([
            'is_active' => true,
            'starts_at' => $now->copy()->subDay(),
            'ends_at' => $now->copy()->addDay(),
            'sort_order' => 3,
        ]);

        // Pasif - sort_order: 5
        $inactive = HeroSlide::factory()->create([
            'is_active' => false,
            'starts_at' => null,
            'ends_at' => null,
            'sort_order' => 5,
        ]);

        // Aktif, zamanlama yok - sort_order: 10
        $active = HeroSlide::factory()->create([
            'is_active' => true,
            'starts_at' => null,
            'ends_at' => null,
            'sort_order' => 10,
        ]);

        $activeResults = HeroSlide::active()->get();
        $this->assertCount(2, $activeResults);
        $this->assertTrue($activeResults->contains('id', $active->id));
        $this->assertTrue($activeResults->contains('id', $scheduled->id));
        $this->assertFalse($activeResults->contains('id', $inactive->id));
        $this->assertFalse($activeResults->contains('id', $future->id));
        $this->assertFalse($activeResults->contains('id', $expired->id));

        $ordered = HeroSlide::ordered()->get();
        $this->assertEquals([$future->id, $expired->id, $scheduled->id, $inactive->id, $active->id], $ordered->pluck('id')->all());
    }

    public function test_hero_slide_resolves_linked_product_fallback_and_localized_overrides(): void
    {
        // TR ve EN dili için ürün oluştur
        $languageTr = Language::where('code', 'tr')->first();
        $languageEn = Language::where('code', 'en')->first();

        $product = Product::factory()->create(['status' => 'published']);
        // Mevcut URL'leri temizle (factory veya diğer testlerden kalmış olabilir)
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

        $variant = ProductVariant::factory()->create([
            'product_id' => $product->id,
            'stock' => 15,
        ]);

        // Varsayılan para birimi için fiyat oluştur (StorefrontPricing için gerekli)
        $currency = Currency::where('default', true)->first() ?? Currency::factory()->create(['default' => true]);
        // Lunar morph map kullanır: priceable_type = morph map key (product_variant), tam sınıf adı değil
        $price = Price::factory()->create([
            'priceable_type' => 'product_variant',
            'priceable_id' => $variant->id,
            'currency_id' => $currency->id,
            'price' => 29900, // 299.00 TL (kuruş cinsinden)
        ]);

        // 1. Slayt: Sadece ürün bağlı, override yok (fallback test)
        $slideFallback = HeroSlide::factory()->create([
            'product_id' => $product->id,
            'is_active' => true,
            'badge_tr' => null,
            'badge_en' => null,
            'title_tr' => null,
            'title_en' => null,
            'subtitle_tr' => null,
            'subtitle_en' => null,
            'cta_label_tr' => null,
            'cta_label_en' => null,
            'cta_url' => null,
            'image_path' => null,
        ]);

        $data = $slideFallback->toStorefrontArray();
        $this->assertEquals('Test Ürünü', $data['title']);
        $this->assertEquals('Test ürün açıklaması.', $data['subtitle']);
        $this->assertEquals('Ürünü İncele', $data['cta_label']);
        $this->assertEquals(url('/urun/test-urun-tr'), $data['cta_url']);
        // image_url null çünkü test ürününün medyası yok (medya eklemek için Spatie MediaLibrary gerektirir)
        $this->assertNotNull($data['price']);
        $this->assertEquals(15, $data['stock']);

        // 2. Slayt: Türkçe override ile (öncelik testi)
        $slideOverride = HeroSlide::factory()->create([
            'product_id' => $product->id,
            'is_active' => true,
            'badge_tr' => 'Özel Rozet TR',
            'title_tr' => 'Özel Başlık TR',
            'subtitle_tr' => 'Özel Alt Başlık TR',
            'cta_label_tr' => 'Özel Buton TR',
            'cta_url' => '/ozel-sayfa',
            'image_path' => 'hero-slides/custom.jpg',
        ]);

        $data = $slideOverride->toStorefrontArray();
        $this->assertEquals('Özel Rozet TR', $data['badge']);
        $this->assertEquals('Özel Başlık TR', $data['title']);
        $this->assertEquals('Özel Alt Başlık TR', $data['subtitle']);
        $this->assertEquals('Özel Buton TR', $data['cta_label']);
        $this->assertEquals(url('/ozel-sayfa'), $data['cta_url']);
        $this->assertStringContainsString('hero-slides/custom.jpg', $data['image_url']);

        // 3. Güvenli olmayan URL reddedilir (javascript: şeması) -> /urunler'ye düşer
        $slideUnsafe = HeroSlide::factory()->create([
            'product_id' => $product->id,
            'cta_url' => 'javascript:alert(1)',
        ]);
        $this->assertEquals(url('/urunler'), $slideUnsafe->toStorefrontArray()['cta_url']);

        // 4. Bağlantısız slayt (ürün yok) - varsayılan URL
        $slideNoProduct = HeroSlide::factory()->create([
            'product_id' => null,
            'cta_url' => null,
        ]);
        $this->assertEquals(url('/urunler'), $slideNoProduct->toStorefrontArray()['cta_url']);
        $this->assertEquals('Keşfet', $slideNoProduct->toStorefrontArray()['cta_label']);
    }

    public function test_list_hero_slides_page_displays_records_and_columns(): void
    {
        $staff = Staff::factory()->create(['admin' => true]);

        // Test slaytları oluştur
        $slide1 = HeroSlide::factory()->create([
            'title_tr' => 'İlk Slayt',
            'badge_tr' => 'Yeni',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $slide2 = HeroSlide::factory()->create([
            'title_tr' => 'İkinci Slayt',
            'badge_tr' => 'Popüler',
            'is_active' => false,
            'sort_order' => 2,
        ]);

        // Liste sayfasını iste - tablo sütunları ve veriler render edilmeli
        $this->actingAs($staff, 'staff')
            ->get('/exportdepo/hero-slides')
            ->assertOk()
            ->assertSee('İlk Slayt')
            ->assertSee('İkinci Slayt')
            ->assertSee('Yeni')
            ->assertSee('Popüler')
            ->assertSee('Aktif')
            ->assertSee('Pasif');
    }

    public function test_admin_can_open_hero_slides_pages_in_panel(): void
    {
        $staff = Staff::factory()->create(['admin' => true]);

        // Liste sayfası
        $this->actingAs($staff, 'staff')
            ->get('/exportdepo/hero-slides')
            ->assertOk();

        // Oluşturma sayfası
        $this->actingAs($staff, 'staff')
            ->get('/exportdepo/hero-slides/create')
            ->assertOk();

        // Düzenleme sayfası (mevcut kayıtla)
        $slide = HeroSlide::factory()->create(['title_tr' => 'Test Slayt']);
        $this->actingAs($staff, 'staff')
            ->get("/exportdepo/hero-slides/{$slide->id}/edit")
            ->assertOk();

        // Spatial dock içinde "Vitrin Slaytları" bağlantısının görünmesi
        $this->actingAs($staff, 'staff')
            ->get('/exportdepo')
            ->assertOk()
            ->assertSee('Vitrin Slaytları');
    }
}
