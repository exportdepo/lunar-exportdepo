<?php

namespace Tests\Feature\Storefront;

use App\Enums\CollectionDisplayMode;
use App\Enums\StorefrontSectionType;
use App\Models\StorefrontCollectionSetting;
use App\Models\StorefrontSection;
use App\Models\StorefrontSectionItem;
use App\Support\ProductCardStripResolver;
use Carbon\Carbon;
use Filament\Facades\Filament;
use Lunar\Models\Collection;
use Lunar\Models\Currency;
use Lunar\Models\Language;
use Lunar\Models\Product;
use Lunar\Models\TaxZone;
use Tests\TestCase;

/**
 * Faz 1 — Modüler Vitin & Kategori Mimarisi mimari testi.
 *
 * Veritabanı migration'ları, Eloquent modelleri, enum'lar, servis katmanı
 * ve Filament 4 kaynaklarının davranışlarını doğrular. Storefront Blade /
 * Livewire dosyalarına dokunulmaz.
 */
class StorefrontPhaseOneArchitectureTest extends TestCase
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

        Currency::factory()->create([
            'code' => 'TRY',
            'name' => 'Turkish Lira',
            'exchange_rate' => 1,
            'decimal_places' => 2,
            'enabled' => true,
            'default' => true,
        ]);

        TaxZone::firstOrCreate(
            ['name' => 'Türkiye'],
            ['zone_type' => 'country', 'price_display' => 'tax_exclusive', 'active' => true, 'default' => true]
        );

        Filament::setCurrentPanel(Filament::getPanel('lunar'));
    }

    public function test_collection_setting_defaults_to_plp_when_no_record_exists(): void
    {
        $collection = Collection::factory()->create();

        $this->assertSame(CollectionDisplayMode::Plp, StorefrontCollectionSetting::displayModeFor($collection->id));
        $this->assertNull(StorefrontCollectionSetting::filterableAttributeIdsFor($collection->id));
    }

    public function test_collection_setting_hub_and_filterable_attribute_ids_are_stored_and_read(): void
    {
        $collection = Collection::factory()->create();

        $setting = StorefrontCollectionSetting::create([
            'collection_id' => $collection->id,
            'display_mode' => CollectionDisplayMode::Hub,
            'show_quick_filters' => true,
            'filterable_attribute_ids' => [1, 2, 3],
        ]);

        $this->assertSame(CollectionDisplayMode::Hub, StorefrontCollectionSetting::displayModeFor($collection->id));
        $this->assertSame([1, 2, 3], StorefrontCollectionSetting::filterableAttributeIdsFor($collection->id));
        $this->assertTrue($setting->show_quick_filters);
        $this->assertInstanceOf(CollectionDisplayMode::class, $setting->display_mode);
    }

    public function test_section_scopes_active_ordered_forhome_forcollection(): void
    {
        $now = now();
        $collection = Collection::factory()->create();

        // Ana Sayfa bloğu (collection_id null)
        $home = StorefrontSection::create([
            'collection_id' => null,
            'type' => StorefrontSectionType::CircledSlider,
            'title_tr' => 'Ana Sayfa Slider TR',
            'title_en' => 'Home Slider EN',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        // Koleksiyon bloğu
        $collectionSection = StorefrontSection::create([
            'collection_id' => $collection->id,
            'type' => StorefrontSectionType::PopularCategories,
            'title_tr' => 'Koleksiyon Kategori TR',
            'title_en' => 'Collection Category EN',
            'is_active' => true,
            'sort_order' => 2,
        ]);

        // Pasif blok
        StorefrontSection::create([
            'collection_id' => null,
            'type' => StorefrontSectionType::BannerGrid3,
            'title_tr' => 'Pasif Blok',
            'is_active' => false,
            'sort_order' => 3,
        ]);

        // Gelecekte başlayan (hala aktif değil)
        StorefrontSection::create([
            'collection_id' => null,
            'type' => StorefrontSectionType::ProductCarousel,
            'title_tr' => 'Gelecek Blok',
            'is_active' => true,
            'starts_at' => $now->copy()->addDay(),
            'sort_order' => 4,
        ]);

        // Süresi dolmuş
        StorefrontSection::create([
            'collection_id' => null,
            'type' => StorefrontSectionType::BannerGrid3,
            'title_tr' => 'Süresi Dolmuş Blok',
            'is_active' => true,
            'starts_at' => $now->copy()->subDays(2),
            'ends_at' => $now->copy()->subDay(),
            'sort_order' => 5,
        ]);

        $homeSections = StorefrontSection::forHome()->active()->ordered()->get();
        $this->assertCount(1, $homeSections);
        $this->assertTrue($homeSections->contains('id', $home->id));
        $this->assertFalse($homeSections->contains('id', $collectionSection->id));

        $collectionSections = StorefrontSection::forCollection($collection->id)->active()->ordered()->get();
        $this->assertCount(1, $collectionSections);
        $this->assertTrue($collectionSections->contains('id', $collectionSection->id));
    }

    public function test_section_localization_and_unsafe_url_rejection(): void
    {
        $section = StorefrontSection::create([
            'collection_id' => null,
            'type' => StorefrontSectionType::CircledSlider,
            'title_tr' => 'Başlık TR',
            'title_en' => 'Title EN',
            'cta_url' => 'javascript:alert(1)',
            'is_active' => true,
        ]);

        $this->assertEquals('Başlık TR', $section->toStorefrontArray('tr')['title']);
        $this->assertEquals('Title EN', $section->toStorefrontArray('en')['title']);
        $this->assertSame('circled_slider', $section->toStorefrontArray('tr')['type']);
        $this->assertSame('Yuvarlak Slider', $section->toStorefrontArray('tr')['type_label']);

        // Güvenli olmayan javascript: URL reddedilir (null'a düşer)
        $this->assertNull($section->toStorefrontArray('tr')['cta_url']);

        // Görelis URL güvenlidir ve mutlak URL'ye çevrilir
        $section->update(['cta_url' => '/ozel-sayfa']);
        $this->assertEquals(url('/ozel-sayfa'), $section->fresh()->toStorefrontArray('tr')['cta_url']);
    }

    public function test_section_item_scopes_and_localization(): void
    {
        $collection = Collection::factory()->create();
        $product = Product::factory()->create(['status' => 'published']);
        $section = StorefrontSection::create([
            'collection_id' => $collection->id,
            'type' => StorefrontSectionType::ProductCarousel,
            'is_active' => true,
        ]);

        $item = StorefrontSectionItem::create([
            'storefront_section_id' => $section->id,
            'product_id' => $product->id,
            'collection_id' => null,
            'label_tr' => 'Ürün Başlığı TR',
            'label_en' => 'Product Title EN',
            'badge_tr' => 'Yeni',
            'badge_en' => 'New',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $items = $section->items()->active()->ordered()->get();
        $this->assertCount(1, $items);
        $this->assertTrue($items->contains('id', $item->id));

        $this->assertEquals('Ürün Başlığı TR', $item->toStorefrontArray('tr')['title']);
        $this->assertEquals('Product Title EN', $item->toStorefrontArray('en')['title']);
        $this->assertEquals('Yeni', $item->toStorefrontArray('tr')['badge']);
        $this->assertEquals('New', $item->toStorefrontArray('en')['badge']);
    }

    public function test_section_item_falls_back_to_linked_entity_name(): void
    {
        $section = StorefrontSection::create([
            'collection_id' => null,
            'type' => StorefrontSectionType::PopularCategories,
            'is_active' => true,
        ]);

        $collection = Collection::factory()->create();
        $collection->urls()->create([
            'language_id' => Language::where('code', 'tr')->first()->id,
            'slug' => 'test-koleksiyon',
            'default' => true,
        ]);

        $item = StorefrontSectionItem::create([
            'storefront_section_id' => $section->id,
            'product_id' => null,
            'collection_id' => $collection->id,
            'label_tr' => null,
            'label_en' => null,
            'is_active' => true,
        ]);

        $this->assertEquals((string) $collection->translateAttribute('name'), $item->toStorefrontArray('tr')['title']);
    }

    public function test_product_card_strip_resolver_returns_highest_priority_only(): void
    {
        $resolver = new ProductCardStripResolver;

        // Hiç koşul yok -> null
        $this->assertNull($resolver->resolve(['tags' => [], 'name' => 'Test Ürün'], 'tr'));
        $this->assertNull($resolver->resolve([], 'en'));

        // Birden fazla koşul varsa yalnızca en yüksek öncelikli (flash) döner
        $future = Carbon::now()->addDays(3);
        $result = $resolver->resolve([
            'tags' => ['en-cok-satan', 'kampanya', 'ucretsiz-kargo', 'hizli-teslimat'],
            'flash_ends_at' => $future,
        ], 'tr');

        $this->assertNotNull($result);
        $this->assertSame('flash', $result['type']);
        $this->assertSame('flash', $result['variant']);
        $this->assertSame('Flash İndirim', $result['label']);
        $this->assertNotNull($result['ends_at']);
        $this->assertStringContainsString('202', $result['ends_at']);

        // Flash süresi dolmuşsa bir sonraki öncelik (ranking / en-cok-satan) devreye girer
        $past = Carbon::now()->subDay();
        $result = $resolver->resolve([
            'tags' => ['en-cok-satan', 'kampanya'],
            'flash_ends_at' => $past,
        ], 'tr');

        $this->assertNotNull($result);
        $this->assertSame('ranking', $result['variant']);
        $this->assertSame('En Çok Satan', $result['label']);
        $this->assertNull($result['ends_at']);

        // Kampanya
        $result = $resolver->resolve(['tags' => ['kampanya']], 'tr');
        $this->assertSame('campaign', $result['variant']);
        $this->assertSame('Kampanya', $result['label']);

        // Hızlı teslimat
        $result = $resolver->resolve(['tags' => ['hizli-teslimat']], 'tr');
        $this->assertSame('shipping', $result['variant']);
        $this->assertSame('Hızlı Teslimat', $result['label']);

        // Ücretsiz kargo
        $result = $resolver->resolve(['tags' => ['ucretsiz-kargo']], 'tr');
        $this->assertSame('free_shipping', $result['variant']);
        $this->assertSame('Ücretsiz Kargo', $result['label']);
    }

    public function test_product_card_strip_resolver_english_labels(): void
    {
        $resolver = new ProductCardStripResolver;

        $result = $resolver->resolve(['tags' => ['ucretsiz-kargo']], 'en');
        $this->assertSame('free_shipping', $result['variant']);
        $this->assertSame('Free Shipping', $result['label']);

        $result = $resolver->resolve(['tags' => ['en-cok-satan']], 'en');
        $this->assertSame('ranking', $result['variant']);
        $this->assertSame('Best Seller', $result['label']);
    }
}
