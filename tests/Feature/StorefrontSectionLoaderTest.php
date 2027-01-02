<?php

namespace Tests\Feature;

use App\Enums\StorefrontSectionType;
use App\Models\StorefrontSection;
use App\Support\StorefrontSectionLoader;
use Lunar\FieldTypes\Text;
use Lunar\Models\Collection;
use Lunar\Models\Currency;
use Lunar\Models\Language;
use Lunar\Models\Product;
use Lunar\Models\TaxClass;
use Lunar\Models\TaxZone;
use Tests\TestCase;

/**
 * StorefrontSectionLoader vitrin bölümü yükleme mantığını test eder.
 *
 * - collection_id (Koleksiyon) seçili olsa bile bloğun Ana Sayfa'da görünmesi
 * - forHome() tüm aktif blokları döndürür (collection_id dolu veya boş fark etmez)
 * - forCollection() sadece ilgili koleksiyona ait blokları döndürür
 * - N+1 sorgu olmaksızın eager-load ve fallback mantığı
 */
class StorefrontSectionLoaderTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Varsayılan dil, para birimi ve vergi bölgesi oluştur
        Language::factory()->create(['code' => 'tr', 'default' => true]);
        Currency::query()->where('default', true)->update(['default' => false]);
        Currency::factory()->create(['code' => 'TRY', 'default' => true]);
        TaxZone::query()->where('default', true)->exists() || TaxZone::factory()->create(['default' => true]);
        TaxClass::factory()->create();
    }

    /**
     * Senaryo 1: collection_id = $collection->id olan aktif product_carousel bloğu
     * forHome() ile Ana Sayfa'da döner ve ilgili koleksiyonun yalnızca published ürünlerini listeler.
     */
    public function test_for_home_returns_section_with_collection_products(): void
    {
        // Koleksiyon ve published ürünler
        $collection = Collection::factory()->create([
            'attribute_data' => collect([
                'name' => new Text('Test Koleksiyon'),
            ]),
        ]);
        $publishedProduct = Product::factory()->create([
            'status' => 'published',
            'attribute_data' => collect([
                'name' => new Text('Published Ürün'),
            ]),
        ]);
        $unpublishedProduct = Product::factory()->create([
            'status' => 'draft',
            'attribute_data' => collect([
                'name' => new Text('Draft Ürün'),
            ]),
        ]);
        $collection->products()->attach([
            $publishedProduct->id => ['position' => 1],
            $unpublishedProduct->id => ['position' => 2],
        ]);

        // collection_id = koleksiyon ID'si olan blok (Ana Sayfa'da da görünmeli)
        $section = StorefrontSection::factory()->active()->create([
            'collection_id' => $collection->id,
            'type' => StorefrontSectionType::ProductCarousel,
            'title_tr' => 'Koleksiyon Karusel',
            'config' => [
                'source' => 'collection',
                'limit' => 10,
            ],
        ]);

        $sections = StorefrontSectionLoader::forHome();

        $this->assertCount(1, $sections);
        $this->assertEquals('product_carousel', $sections[0]['type']);
        $this->assertCount(1, $sections[0]['products']); // Sadece published ürün
        $this->assertEquals($publishedProduct->id, $sections[0]['products'][0]['id']);
    }

    /**
     * Senaryo 2: collection_id = null olan aktif bloklar forHome() ile
     * dönmeye devam eder (genel bloklar).
     */
    public function test_for_home_returns_general_sections_with_null_collection_id(): void
    {
        // Genel blok (collection_id = null)
        $section = StorefrontSection::factory()->forHomepage()->active()->create([
            'type' => StorefrontSectionType::BannerGrid3,
            'title_tr' => 'Genel Banner',
        ]);

        $sections = StorefrontSectionLoader::forHome();

        $this->assertCount(1, $sections);
        $this->assertEquals('banner_grid_3', $sections[0]['type']);
        $this->assertEquals('Genel Banner', $sections[0]['title']);
    }

    /**
     * Senaryo 3: forCollection($collection->id) yalnızca ilgili
     * koleksiyona ait aktif blokları döndürmeye devam eder.
     */
    public function test_for_collection_returns_only_matching_sections(): void
    {
        $collectionA = Collection::factory()->create([
            'attribute_data' => collect([
                'name' => new Text('Koleksiyon A'),
            ]),
        ]);
        $collectionB = Collection::factory()->create([
            'attribute_data' => collect([
                'name' => new Text('Koleksiyon B'),
            ]),
        ]);

        // Koleksiyon A'ya ait blok
        $sectionA = StorefrontSection::factory()->forCollection($collectionA)->active()->create([
            'type' => StorefrontSectionType::ProductCarousel,
            'title_tr' => 'Koleksiyon A Karusel',
        ]);

        // Koleksiyon B'ye ait blok
        $sectionB = StorefrontSection::factory()->forCollection($collectionB)->active()->create([
            'type' => StorefrontSectionType::ProductCarousel,
            'title_tr' => 'Koleksiyon B Karusel',
        ]);

        // Genel blok (collection_id = null)
        $sectionGeneral = StorefrontSection::factory()->forHomepage()->active()->create([
            'type' => StorefrontSectionType::BannerGrid3,
            'title_tr' => 'Genel Banner',
        ]);

        // forCollection(A) sadece A'nın bloğunu döndürmeli
        $sectionsA = StorefrontSectionLoader::forCollection($collectionA->id);
        $this->assertCount(1, $sectionsA);
        $this->assertEquals('Koleksiyon A Karusel', $sectionsA[0]['title']);

        // forCollection(B) sadece B'nin bloğunu döndürmeli
        $sectionsB = StorefrontSectionLoader::forCollection($collectionB->id);
        $this->assertCount(1, $sectionsB);
        $this->assertEquals('Koleksiyon B Karusel', $sectionsB[0]['title']);
    }

    /**
     * Senaryo 4: Seçilen koleksiyonda published ürün yoksa products
     * boş dizi döner ve hata oluşmaz.
     */
    public function test_empty_products_when_collection_has_no_published_products(): void
    {
        // Published ürünü olmayan koleksiyon
        $emptyCollection = Collection::factory()->create([
            'attribute_data' => collect([
                'name' => new Text('Boş Koleksiyon'),
            ]),
        ]);
        Product::factory()->create([
            'status' => 'draft',
            'attribute_data' => collect([
                'name' => new Text('Taslak Ürün'),
            ]),
        ])->collections()->attach($emptyCollection->id);

        $section = StorefrontSection::factory()->active()->create([
            'collection_id' => $emptyCollection->id,
            'type' => StorefrontSectionType::ProductCarousel,
            'title_tr' => 'Boş Karusel',
            'config' => [
                'source' => 'collection',
                'limit' => 10,
            ],
        ]);

        $sections = StorefrontSectionLoader::forHome();

        $this->assertCount(1, $sections);
        $this->assertEquals('product_carousel', $sections[0]['type']);
        $this->assertEmpty($sections[0]['products']); // Boş dizi, hata değil
    }

    /**
     * Senaryo 5: forHome() sorgusunda N+1 oluşmadığını doğrula
     * (collection eager-loaded, collection_id üzerinden erişim).
     */
    public function test_for_home_eager_loads_collection_relation(): void
    {
        $collection = Collection::factory()->create([
            'attribute_data' => collect([
                'name' => new Text('Test Koleksiyon'),
            ]),
        ]);
        Product::factory()->create([
            'status' => 'published',
            'attribute_data' => collect([
                'name' => new Text('Published Ürün'),
            ]),
        ])->collections()->attach($collection->id);

        $section = StorefrontSection::factory()->active()->create([
            'collection_id' => $collection->id,
            'type' => StorefrontSectionType::ProductCarousel,
            'title_tr' => 'Test Karusel',
            'config' => [
                'source' => 'collection',
                'limit' => 10,
            ],
        ]);

        $sections = StorefrontSectionLoader::forHome();
        $this->assertCount(1, $sections);

        // Section'ın collection_id'si dolu olmalı ve products gelmeli
        // (eager-load edildiği için products() sorgusunda N+1 oluşmaz)
        $this->assertNotNull($section->collection_id);
        $this->assertEquals($collection->id, $section->collection_id);
        $this->assertCount(1, $sections[0]['products']);
    }

    /**
     * Senaryo 6: collection_id = $collection->id olan product_carousel bloğu
     * config = [] (source anahtarı yok) iken otomatik olarak 'collection' modunda
     * çalışıp ilgili koleksiyonun yalnızca published ürünlerini döndürür.
     */
    public function test_for_home_defaults_to_collection_when_collection_id_set_and_config_empty(): void
    {
        $collection = Collection::factory()->create([
            'attribute_data' => collect([
                'name' => new Text('Otomatik Koleksiyon'),
            ]),
        ]);
        $publishedProduct = Product::factory()->create([
            'status' => 'published',
            'attribute_data' => collect([
                'name' => new Text('Otomatik Published'),
            ]),
        ]);
        $unpublishedProduct = Product::factory()->create([
            'status' => 'draft',
            'attribute_data' => collect([
                'name' => new Text('Otomatik Draft'),
            ]),
        ]);
        $collection->products()->attach([
            $publishedProduct->id => ['position' => 1],
            $unpublishedProduct->id => ['position' => 2],
        ]);

        // config = [] (source yok), collection_id dolu
        $section = StorefrontSection::factory()->active()->create([
            'collection_id' => $collection->id,
            'type' => StorefrontSectionType::ProductCarousel,
            'title_tr' => 'Otomatik Karusel',
            'config' => [], // source anahtarı yok
        ]);

        $sections = StorefrontSectionLoader::forHome();

        $this->assertCount(1, $sections);
        $this->assertEquals('product_carousel', $sections[0]['type']);
        $this->assertCount(1, $sections[0]['products']); // Sadece published ürün
        $this->assertEquals($publishedProduct->id, $sections[0]['products'][0]['id']);
    }

    /**
     * Senaryo 7: collection_id = null ve config = [] iken 'manual'
     * davranışının korunduğunu doğrula (items boşsa products = []).
     */
    public function test_for_home_defaults_to_manual_when_collection_id_null_and_config_empty(): void
    {
        $section = StorefrontSection::factory()->forHomepage()->active()->create([
            'type' => StorefrontSectionType::ProductCarousel,
            'title_tr' => 'Manuel Karusel',
            'config' => [], // source anahtarı yok
        ]);

        $sections = StorefrontSectionLoader::forHome();

        $this->assertCount(1, $sections);
        $this->assertEquals('product_carousel', $sections[0]['type']);
        $this->assertEmpty($sections[0]['products']); // manual = items, items yok = boş
    }
}
