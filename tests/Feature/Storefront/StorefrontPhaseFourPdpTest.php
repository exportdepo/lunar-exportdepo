<?php

namespace Tests\Feature\Storefront;

use App\Enums\CollectionDisplayMode;
use App\Livewire\Storefront\ProductPage;
use App\Models\ProductReview;
use App\Models\StorefrontCollectionSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Lunar\FieldTypes\Text;
use Lunar\Models\Attribute;
use Lunar\Models\Brand;
use Lunar\Models\Channel;
use Lunar\Models\Collection;
use Lunar\Models\Currency;
use Lunar\Models\Language;
use Lunar\Models\Product;
use Lunar\Models\ProductOption;
use Lunar\Models\ProductType;
use Lunar\Models\Tag;
use Lunar\Models\TaxClass;
use Lunar\Models\TaxZone;
use Tests\TestCase;

class StorefrontPhaseFourPdpTest extends TestCase
{
    use RefreshDatabase;

    /** @return array{language: Language, currency: Currency, taxClass: TaxClass, productType: ProductType, channel: Channel, brand: Brand} */
    private function storefrontContext(): array
    {
        $taxZone = TaxZone::query()->where('default', true)->exists()
            ? TaxZone::query()->where('default', true)->first()
            : TaxZone::factory()->create(['default' => true]);

        $language = Language::factory()->create(['code' => 'tr-'.uniqid(), 'default' => true]);
        $currency = Currency::factory()->create(['code' => 'TRY'.uniqid(), 'default' => true]);
        $taxClass = TaxClass::factory()->create(['default' => true]);
        $productType = ProductType::factory()->create();

        $channel = Channel::query()->firstOrCreate(
            ['handle' => 'web'],
            ['name' => 'Web', 'url' => config('app.url'), 'default' => true]
        );

        $brand = Brand::factory()->create(['name' => 'Test Brand']);

        return compact('language', 'currency', 'taxClass', 'productType', 'channel', 'brand');
    }

    /** Koleksiyon + ürün + varyant + seçenekler + marka kurar. */
    private function setupProductWithBrandAndCollection(string $slug): array
    {
        $ctx = $this->storefrontContext();
        extract($ctx);

        $collection = Collection::factory()->create();
        $collection->urls()->create([
            'language_id' => $language->id,
            'slug' => $slug,
            'default' => true,
        ]);

        // Renk seçeneği
        $renkOption = ProductOption::create([
            'handle' => 'renk-'.Str::ulid(),
            'name' => ['tr' => 'Renk', 'en' => 'Color'],
        ]);
        $siyah = $renkOption->values()->create(['name' => ['tr' => 'Siyah', 'en' => 'Black'], 'position' => 1]);
        $beyaz = $renkOption->values()->create(['name' => ['tr' => 'Beyaz', 'en' => 'White'], 'position' => 2]);

        // Beden seçeneği
        $bedenOption = ProductOption::create([
            'handle' => 'beden-'.Str::ulid(),
            'name' => ['tr' => 'Beden', 'en' => 'Size'],
        ]);
        $s = $bedenOption->values()->create(['name' => ['tr' => 'S', 'en' => 'S'], 'position' => 1]);
        $m = $bedenOption->values()->create(['name' => ['tr' => 'M', 'en' => 'M'], 'position' => 2]);

        // Filterable öznitelikler (Materyal, Kumaş Tipi)
        $materialAttr = Attribute::factory()->create([
            'attribute_type' => 'product',
            'handle' => 'materyal-'.Str::ulid(),
            'name' => ['tr' => 'Materyal', 'en' => 'Material'],
            'filterable' => true,
        ]);
        $fabricAttr = Attribute::factory()->create([
            'attribute_type' => 'product',
            'handle' => 'kumas-tipi-'.Str::ulid(),
            'name' => ['tr' => 'Kumaş Tipi', 'en' => 'Fabric Type'],
            'filterable' => true,
        ]);

        // Ürün
        $product = Product::factory()->create(['status' => 'published', 'brand_id' => $brand->id]);
        $product->update([
            'attribute_data' => collect([
                'name' => new Text('Test Ürün'),
                $materialAttr->handle => new Text('Pamuk'),
                $fabricAttr->handle => new Text('Örgü'),
            ]),
        ]);
        $product->urls()->create(['language_id' => $language->id, 'slug' => 'test-urun', 'default' => true]);
        $product->tags()->sync([Tag::firstOrCreate(['value' => 'ucretsiz-kargo'])->id]);
        $collection->products()->attach($product);

        // Varyant 1: Siyah + S
        $variant1 = $product->variants()->create([
            'tax_class_id' => $taxClass->id,
            'sku' => 'SKU-1-'.Str::ulid(),
            'stock' => 10,
            'unit_quantity' => 1,
            'min_quantity' => 1,
            'quantity_increment' => 1,
            'shippable' => true,
            'purchasable' => 'always',
        ]);
        $variant1->values()->sync([$siyah->id, $s->id]);
        $variant1->prices()->create(['currency_id' => $currency->id, 'price' => 10000, 'min_quantity' => 1]);

        // Varyant 2: Beyaz + M
        $variant2 = $product->variants()->create([
            'tax_class_id' => $taxClass->id,
            'sku' => 'SKU-2-'.Str::ulid(),
            'stock' => 5,
            'unit_quantity' => 1,
            'min_quantity' => 1,
            'quantity_increment' => 1,
            'shippable' => true,
            'purchasable' => 'always',
        ]);
        $variant2->values()->sync([$beyaz->id, $m->id]);
        $variant2->prices()->create(['currency_id' => $currency->id, 'price' => 20000, 'min_quantity' => 1]);

        // Benzer ürünler (aynı koleksiyonda)
        $related1 = Product::factory()->create(['status' => 'published', 'brand_id' => $brand->id]);
        $related1->update(['attribute_data' => collect(['name' => new Text('Benzer Ürün 1')])]);
        $related1->urls()->create(['language_id' => $language->id, 'slug' => 'benzer-urun-1', 'default' => true]);
        $collection->products()->attach($related1);
        $rv1 = $related1->variants()->create([
            'tax_class_id' => $taxClass->id,
            'sku' => 'RSKU-1-'.Str::ulid(),
            'stock' => 3,
            'unit_quantity' => 1,
            'min_quantity' => 1,
            'quantity_increment' => 1,
            'shippable' => true,
            'purchasable' => 'always',
        ]);
        $rv1->prices()->create(['currency_id' => $currency->id, 'price' => 15000, 'min_quantity' => 1]);

        $related2 = Product::factory()->create(['status' => 'published', 'brand_id' => $brand->id]);
        $related2->update(['attribute_data' => collect(['name' => new Text('Benzer Ürün 2')])]);
        $related2->urls()->create(['language_id' => $language->id, 'slug' => 'benzer-urun-2', 'default' => true]);
        $collection->products()->attach($related2);
        $rv2 = $related2->variants()->create([
            'tax_class_id' => $taxClass->id,
            'sku' => 'RSKU-2-'.Str::ulid(),
            'stock' => 7,
            'unit_quantity' => 1,
            'min_quantity' => 1,
            'quantity_increment' => 1,
            'shippable' => true,
            'purchasable' => 'always',
        ]);
        $rv2->prices()->create(['currency_id' => $currency->id, 'price' => 25000, 'min_quantity' => 1]);

        $product->load('variants');

        return compact('collection', 'product', 'brand', 'slug', 'related1', 'related2', 'materialAttr', 'fabricAttr');
    }

    /** Test: Marka ve koleksiyon sahibi üründe breadcrumb'da "{Marka} {Koleksiyon}" bağlantısı render edilir. */
    public function test_breadcrumb_includes_brand_and_collection(): void
    {
        $fx = $this->setupProductWithBrandAndCollection('brand-collection-test');
        $collectionName = $fx['collection']->fresh('urls')->translateAttribute('name');

        $component = Livewire::test(ProductPage::class, ['slug' => 'test-urun']);
        $html = $component->html();

        // Breadcrumb'da "Test Brand {Koleksiyon Adı}" (Marka + Koleksiyon) bağlantısı olmalı
        $expectedBrandCollection = 'Test Brand '.$collectionName;
        $this->assertStringContainsString($expectedBrandCollection, $html);
        // Query string'de brand[test-brand]=1 olmalı
        $this->assertStringContainsString('brand[test-brand]=1', $html);
        // wire:navigate niteliği olmalı
        $this->assertStringContainsString('wire:navigate', $html);
    }

    /** Test: filterable_attribute_ids tanımlıysa PDP Teknik Özellikler tablosunda yalnızca seçilen öznitelikler görünür. */
    public function test_specifications_respects_filterable_attribute_ids_setting(): void
    {
        $fx = $this->setupProductWithBrandAndCollection('specs-filter-test');

        // Setting: sadece Materyal'e izin ver
        StorefrontCollectionSetting::create([
            'collection_id' => $fx['collection']->id,
            'display_mode' => CollectionDisplayMode::Plp,
            'show_quick_filters' => true,
            'filterable_attribute_ids' => [$fx['materialAttr']->id],
        ]);

        $component = Livewire::test(ProductPage::class, ['slug' => 'test-urun']);
        // Specs sekmesine tıkla
        $component->call('selectTab', 'specs');
        $html = $component->html();

        // Materyal görünmeli
        $this->assertStringContainsString('Materyal', $html);
        $this->assertStringContainsString('Pamuk', $html);

        // Kumaş Tipi görünmemeli
        $this->assertStringNotContainsString('Kumaş Tipi', $html);
        $this->assertStringNotContainsString('Örgü', $html);

        // Marka yine görünmeli (marka her zaman eklenir)
        $this->assertStringContainsString('Marka', $html);
        $this->assertStringContainsString('Test Brand', $html);
    }

    /** Test: filterable_attribute_ids null/boşsa PDP Teknik Özellikler tablosunda tüm dolu filterable öznitelikler görünür. */
    public function test_specifications_shows_all_filterable_when_setting_null(): void
    {
        $fx = $this->setupProductWithBrandAndCollection('specs-all-test');

        // Setting YOK → tüm filterable öznitelikler
        $component = Livewire::test(ProductPage::class, ['slug' => 'test-urun']);
        // Specs sekmesine tıkla
        $component->call('selectTab', 'specs');
        $html = $component->html();

        // Her ikisi de görünmeli
        $this->assertStringContainsString('Materyal', $html);
        $this->assertStringContainsString('Pamuk', $html);
        $this->assertStringContainsString('Kumaş Tipi', $html);
        $this->assertStringContainsString('Örgü', $html);

        // Marka da görünmeli
        $this->assertStringContainsString('Marka', $html);
        $this->assertStringContainsString('Test Brand', $html);
    }

    /** Test: buyNow() geçerli stokta ürünü sepete ekleyip /checkout rotasına yönlendirir. */
    public function test_buy_now_adds_to_cart_and_redirects_to_checkout(): void
    {
        $fx = $this->setupProductWithBrandAndCollection('buy-now-test');

        $component = Livewire::test(ProductPage::class, ['slug' => 'test-urun'])
            ->set('quantity', 1)
            ->call('buyNow');

        // Hata olmamalı
        $component->assertHasNoErrors();

        // Yönlendirme checkout olmalı
        $component->assertRedirect(route('checkout'));
    }

    /** Test: buyNow() stokta olmayan ürün için form gösterilmez, "stokta yok" mesajı render edilir. */
    public function test_buy_now_out_of_stock_shows_message_not_form(): void
    {
        $fx = $this->setupProductWithBrandAndCollection('buy-now-oos-test');

        // Stok 0 yap
        $fx['product']->variants->first()->update(['stock' => 0]);
        $fx['product'] = $fx['product']->fresh(['variants']);

        $component = Livewire::test(ProductPage::class, ['slug' => 'test-urun']);

        // "Bu ürün şu anda stokta yok" mesajı render edilmeli
        $html = $component->html();
        $this->assertStringContainsString('Bu ürün şu anda stokta yok', $html);

        // Sepete ekle formu render edilmemeli (adet input, butonlar)
        $this->assertStringNotContainsString('Sepete Ekle', $html);
        $this->assertStringNotContainsString('Şimdi Al', $html);
    }

    /** Test: Aynı koleksiyondaki diğer yayınlanmış ürünler "Benzer Ürünler" karuselinde görünür, mevcut ürün kendisi listelenmez. */
    public function test_related_products_excludes_current_product_includes_siblings(): void
    {
        $fx = $this->setupProductWithBrandAndCollection('related-test');

        $component = Livewire::test(ProductPage::class, ['slug' => 'test-urun']);

        // relatedProducts dizisinde 2 ürün olmalı (kendisi hariç)
        $relatedProducts = $component->get('relatedProducts');
        $this->assertCount(2, $relatedProducts);

        $relatedIds = collect($relatedProducts)->pluck('id')->all();
        $this->assertNotContains($fx['product']->id, $relatedIds);
        $this->assertContains($fx['related1']->id, $relatedIds);
        $this->assertContains($fx['related2']->id, $relatedIds);

        // Her birinde strip, price, rating olmalı
        foreach ($relatedProducts as $rp) {
            $this->assertArrayHasKey('strip', $rp);
            $this->assertArrayHasKey('price', $rp);
            $this->assertArrayHasKey('rating', $rp);
            $this->assertArrayHasKey('reviews_count', $rp);
        }
    }

    /** Test: getProductSchema() brand, sku, offers ve koşullu aggregateRating içerir. */
    public function test_product_schema_includes_brand_sku_offers_and_aggregate_rating(): void
    {
        $fx = $this->setupProductWithBrandAndCollection('schema-test');

        // Onaylı yorum ekle
        ProductReview::create([
            'product_id' => $fx['product']->id,
            'name' => 'Test Kullanıcı',
            'rating' => 5,
            'title' => 'Harika',
            'body' => 'Çok beğendim, herkese tavsiye ederim.',
            'is_approved' => true,
        ]);

        $component = Livewire::test(ProductPage::class, ['slug' => 'test-urun']);
        $page = $component->invade();
        $schema = $page->getProductSchema();

        // Brand
        $this->assertArrayHasKey('brand', $schema);
        $this->assertEquals('Brand', $schema['brand']['@type']);
        $this->assertEquals('Test Brand', $schema['brand']['name']);

        // SKU (varyant SKU'su)
        $this->assertArrayHasKey('sku', $schema);

        // Offers
        $this->assertArrayHasKey('offers', $schema);
        $this->assertEquals('Offer', $schema['offers']['@type']);
        $this->assertEquals('TRY', $schema['offers']['priceCurrency']);

        // AggregateRating
        $this->assertArrayHasKey('aggregateRating', $schema);
        $this->assertEquals('AggregateRating', $schema['aggregateRating']['@type']);
        $this->assertEquals(5.0, $schema['aggregateRating']['ratingValue']);
        $this->assertEquals(1, $schema['aggregateRating']['reviewCount']);
    }

    /** Test: getProductSchema() yorum yoksa aggregateRating içermez. */
    public function test_product_schema_excludes_aggregate_rating_when_no_reviews(): void
    {
        $fx = $this->setupProductWithBrandAndCollection('schema-no-rating-test');

        $component = Livewire::test(ProductPage::class, ['slug' => 'test-urun']);
        $page = $component->invade();
        $schema = $page->getProductSchema();

        $this->assertArrayNotHasKey('aggregateRating', $schema);
    }

    /** Test: getBreadcrumbSchema() geçerli BreadcrumbList döner. */
    public function test_breadcrumb_schema_returns_valid_breadcrumb_list(): void
    {
        $fx = $this->setupProductWithBrandAndCollection('breadcrumb-schema-test');
        $collectionName = $fx['collection']->fresh('urls')->translateAttribute('name');

        $component = Livewire::test(ProductPage::class, ['slug' => 'test-urun']);
        $page = $component->invade();
        $schema = $page->getBreadcrumbSchema();

        $this->assertEquals('https://schema.org', $schema['@context']);
        $this->assertEquals('BreadcrumbList', $schema['@type']);
        $this->assertArrayHasKey('itemListElement', $schema);
        $items = $schema['itemListElement'];

        // En az 3 öğe: Ana Sayfa, Koleksiyon (Marka+Koleksiyon), Ürün
        $this->assertCount(3, $items);

        // 1. Ana Sayfa
        $this->assertEquals(1, $items[0]['position']);
        $this->assertEquals('Ana Sayfa', $items[0]['name']);
        $this->assertEquals(url('/'), $items[0]['item']);

        // 2. Koleksiyon (Marka + Koleksiyon)
        $this->assertEquals(2, $items[1]['position']);
        $this->assertEquals('Test Brand '.$collectionName, $items[1]['name']);
        $this->assertStringContainsString('brand[test-brand]=1', $items[1]['item']);

        // 3. Ürün
        $this->assertEquals(3, $items[2]['position']);
        $this->assertEquals('Test Ürün', $items[2]['name']);
        $this->assertEquals(url()->current(), $items[2]['item']);
    }

    /** Test: Breadcrumb schema marka yoksa sadece koleksiyon adı içerir. */
    public function test_breadcrumb_schema_without_brand(): void
    {
        $ctx = $this->storefrontContext();
        extract($ctx);

        $collection = Collection::factory()->create();
        $collection->urls()->create([
            'language_id' => $language->id,
            'slug' => 'no-brand-collection',
            'default' => true,
        ]);
        $collectionName = $collection->fresh('urls')->translateAttribute('name');

        $product = Product::factory()->create(['status' => 'published', 'brand_id' => null]); // brand_id null
        $product->update(['attribute_data' => collect(['name' => new Text('No Brand Product')])]);
        $product->urls()->create(['language_id' => $language->id, 'slug' => 'no-brand-product', 'default' => true]);
        $collection->products()->attach($product);

        $variant = $product->variants()->create([
            'tax_class_id' => $taxClass->id,
            'sku' => 'NB-'.Str::ulid(),
            'stock' => 10,
            'unit_quantity' => 1,
            'min_quantity' => 1,
            'quantity_increment' => 1,
            'shippable' => true,
            'purchasable' => 'always',
        ]);
        $variant->prices()->create(['currency_id' => $currency->id, 'price' => 10000, 'min_quantity' => 1]);

        $component = Livewire::test(ProductPage::class, ['slug' => 'no-brand-product']);
        $page = $component->invade();
        $schema = $page->getBreadcrumbSchema();
        $items = $schema['itemListElement'];

        // 3 öğe: Ana Sayfa, Koleksiyon (sadece koleksiyon adı), Ürün
        $this->assertCount(3, $items);
        // Marka yoksa sadece koleksiyon adı
        $this->assertEquals($collectionName, $items[1]['name']);
        $this->assertStringNotContainsString('brand[', $items[1]['item']);
    }
}
