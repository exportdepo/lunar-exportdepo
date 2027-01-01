<?php

namespace Tests\Feature\Storefront;

use App\Enums\CollectionDisplayMode;
use App\Enums\StorefrontSectionType;
use App\Livewire\Storefront\CollectionPage;
use App\Livewire\Storefront\HomePage;
use App\Models\StorefrontCollectionSetting;
use App\Models\StorefrontSection;
use App\Models\StorefrontSectionItem;
use App\Support\ProductCardStripResolver;
use Carbon\Carbon;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Lunar\FieldTypes\Text;
use Lunar\Models\Collection;
use Lunar\Models\Language;
use Lunar\Models\Product;
use Lunar\Models\Tag;
use Tests\Concerns\CreatesStorefrontProduct;
use Tests\Concerns\SeedsLunarDefaults;
use Tests\TestCase;

/**
 * Faz 2 — Ana Sayfa ve Hub Koleksiyon Vitrin Bileşenleri testi.
 *
 * Vitin bölüm yükleyicisi, modüler Blade bileşenleri, ürün kartı şeridi ve
 * HomePage / CollectionPage entegrasyonunun davranışlarını doğrular.
 */
class StorefrontPhaseTwoHubUiTest extends TestCase
{
    use CreatesStorefrontProduct;
    use SeedsLunarDefaults;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedLunarDefaults();

        Language::factory()->create([
            'code' => 'en',
            'default' => false,
        ]);
    }

    protected function makeProduct(string $name, array $tags = []): Product
    {
        $product = $this->publishedProductWithVariant(5);

        $language = Language::where('default', true)->first();
        $product->update([
            'attribute_data' => collect([
                'name' => new Text($name),
                'description' => new Text('Test açıklaması.'),
            ]),
        ]);

        if (! $product->urls()->where('language_id', $language->id)->exists()) {
            $product->urls()->create([
                'language_id' => $language->id,
                'slug' => Str::slug($name).'-'.Str::ulid(),
                'default' => true,
            ]);
        }

        foreach ($tags as $tagValue) {
            $tag = Tag::firstOrCreate(['value' => $tagValue], ['value' => $tagValue]);
            $product->tags()->attach($tag->id);
        }

        return $product->fresh(['variants.prices.currency', 'urls', 'tags']);
    }

    protected function createSection(array $attributes): StorefrontSection
    {
        return StorefrontSection::create(array_merge([
            'type' => StorefrontSectionType::ProductCarousel,
            'title_tr' => 'Test Bölümü',
            'config' => [],
            'is_active' => true,
            'sort_order' => 1,
        ], $attributes));
    }

    protected function attachItem(StorefrontSection $section, ?Product $product = null, array $attributes = []): StorefrontSectionItem
    {
        return StorefrontSectionItem::create(array_merge([
            'storefront_section_id' => $section->id,
            'product_id' => $product?->id,
            'label_tr' => $product ? null : 'Öge Başlığı',
            'is_active' => true,
            'sort_order' => 1,
        ], $attributes));
    }

    public function test_home_page_renders_active_sections_and_hides_inactive_or_expired(): void
    {
        $product = $this->makeProduct('Test Ürün', ['en-cok-satan']);

        // Aktif bölümler
        $this->createSection([
            'type' => StorefrontSectionType::CircledSlider,
            'title_tr' => 'Yuvarlak Slider',
            'sort_order' => 1,
        ]);
        $this->createSection([
            'type' => StorefrontSectionType::BannerGrid3,
            'title_tr' => 'Banner İçgörü',
            'sort_order' => 2,
        ]);

        $carousel = $this->createSection([
            'type' => StorefrontSectionType::ProductCarousel,
            'title_tr' => 'Ürün Karuseli',
            'config' => ['source' => 'manual', 'limit' => 12],
            'sort_order' => 3,
        ]);
        $this->attachItem($carousel, $product);

        $this->createSection([
            'type' => StorefrontSectionType::PopularCategories,
            'title_tr' => 'Popüler Kategoriler',
            'sort_order' => 4,
        ]);

        // Pasif bölüm (render edilmemeli)
        $this->createSection([
            'type' => StorefrontSectionType::BannerGrid3,
            'title_tr' => 'Pasif Bölüm',
            'is_active' => false,
            'sort_order' => 5,
        ]);

        // Süresi dolmuş bölüm (render edilmemeli)
        $this->createSection([
            'type' => StorefrontSectionType::PopularCategories,
            'title_tr' => 'Süresi Dolmuş',
            'is_active' => true,
            'ends_at' => Carbon::now()->subDay(),
            'sort_order' => 6,
        ]);

        $response = $this->get('/');
        $response->assertOk();

        $response->assertSee('Yuvarlak Slider');
        $response->assertSee('Banner İçgörü');
        $response->assertSee('Ürün Karuseli');
        $response->assertSee('Popüler Kategoriler');

        $response->assertDontSee('Pasif Bölüm');
        $response->assertDontSee('Süresi Dolmuş');
    }

    public function test_home_page_works_without_any_sections(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee("ExportDepo'ya Hoş Geldiniz");
    }

    public function test_home_page_strip_and_product_pipeline(): void
    {
        // Vitrin bloklarını seed et (banner_grid_3, product_carousel Çok Satanlar, product_carousel Öne Çıkan Ürünler)
        $this->artisan('db:seed', ['--class' => 'Database\Seeders\HomeBannerSectionSeeder']);
        $this->artisan('db:seed', ['--class' => 'Database\Seeders\HomeProductCarouselSeeder']);
        $this->artisan('db:seed', ['--class' => 'Database\Seeders\HomeFeaturedProductsSeeder']);

        $this->makeProduct('Öne Çıkan Ürün', ['en-cok-satan']);

        $response = $this->get('/');

        $response->assertOk();
        // "Öne Çıkan Ürünler" product_carousel (source=featured) üzerinden gelen ürün kartında "En Çok Satan" şeridi görünmeli
        $response->assertSee('En Çok Satan');
    }

    public function test_collection_hub_mode_hides_filters_and_shows_hub_sections(): void
    {
        $language = Language::where('default', true)->first();
        $collection = Collection::factory()->create();
        $collection->urls()->create([
            'language_id' => $language->id,
            'slug' => 'hub-koleksiyon',
            'default' => true,
        ]);

        $product = $this->makeProduct('Hub Ürün');

        $section = $this->createSection([
            'collection_id' => $collection->id,
            'type' => StorefrontSectionType::ProductCarousel,
            'title_tr' => 'Hub Karusel',
            'config' => ['source' => 'manual', 'limit' => 12],
            'sort_order' => 1,
        ]);
        $this->attachItem($section, $product);

        StorefrontCollectionSetting::create([
            'collection_id' => $collection->id,
            'display_mode' => CollectionDisplayMode::Hub,
        ]);

        // HUB modu: #plp-filters yok, hub bölümü render edilir
        Livewire::test(CollectionPage::class, ['slug' => 'hub-koleksiyon'])
            ->assertDontSee('plp-filters')
            ->assertSee('Hub Karusel');

        // PLP modu (varsayılan): #plp-filters render edilir
        StorefrontCollectionSetting::where('collection_id', $collection->id)
            ->update(['display_mode' => CollectionDisplayMode::Plp]);

        Livewire::test(CollectionPage::class, ['slug' => 'hub-koleksiyon'])
            ->assertSee('plp-filters');
    }

    public function test_collection_plp_is_default_when_no_setting_exists(): void
    {
        $language = Language::where('default', true)->first();
        $collection = Collection::factory()->create();
        $collection->urls()->create([
            'language_id' => $language->id,
            'slug' => 'plp-koleksiyon',
            'default' => true,
        ]);

        $this->assertSame('plp', StorefrontCollectionSetting::displayModeFor($collection->id)->value);
    }

    public function test_product_card_strip_is_visible_for_tagged_product(): void
    {
        $product = $this->makeProduct('Şeritli Ürün', ['en-cok-satan']);

        $strip = (new ProductCardStripResolver)->resolve([
            'tags' => $product->tags->pluck('value')->all(),
        ], 'tr');

        $this->assertNotNull($strip);
        $this->assertSame('ranking', $strip['variant']);
        $this->assertSame('En Çok Satan', $strip['label']);

        $html = view('components.product-card', [
            'product' => array_merge($this->productArray($product), ['strip' => $strip]),
            'addToCart' => false,
            'showWishlist' => true,
            'inWishlist' => false,
        ])->render();

        $this->assertStringContainsString('En Çok Satan', $html);
    }

    public function test_product_card_without_add_to_cart_shows_detail_link_only(): void
    {
        $product = $this->makeProduct('Karusel Ürün');

        $html = view('components.product-card', [
            'product' => $this->productArray($product),
            'addToCart' => false,
            'showWishlist' => true,
            'inWishlist' => false,
        ])->render();

        $this->assertStringNotContainsString('Sepete Ekle', $html);
        $this->assertStringContainsString('ürününü incele', $html);
    }

    protected function productArray(Product $product): array
    {
        return [
            'id' => $product->id,
            'name' => (string) ($product->translateAttribute('name') ?? ''),
            'description' => (string) ($product->translateAttribute('description') ?? ''),
            'url' => $product->urls->first()?->slug,
            'image_url' => $product->media->first()?->getUrl(),
            'stock' => $product->variants->first()?->stock,
            'price' => null,
            'tags' => $product->tags->pluck('value')->all(),
            'rating' => null,
            'reviews_count' => 0,
        ];
    }
}
