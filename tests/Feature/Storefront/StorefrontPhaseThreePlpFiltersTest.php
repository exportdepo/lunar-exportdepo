<?php

namespace Tests\Feature\Storefront;

use App\Enums\StorefrontSectionType;
use App\Livewire\Storefront\CollectionPage;
use App\Livewire\Storefront\ProductsPage;
use App\Models\ProductReview;
use App\Models\StorefrontCollectionSetting;
use App\Models\StorefrontSection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Lunar\FieldTypes\Text;
use Lunar\Models\Attribute;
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

class StorefrontPhaseThreePlpFiltersTest extends TestCase
{
    use RefreshDatabase;

    /** @return array{language: Language, currency: Currency, taxClass: TaxClass, productType: ProductType} */
    private function storefrontContext(): array
    {
        $taxZone = TaxZone::query()->where('default', true)->exists()
            ? TaxZone::query()->where('default', true)->first()
            : TaxZone::factory()->create(['default' => true]);

        $language = Language::factory()->create(['code' => 'tr-'.uniqid(), 'default' => true]);
        $currency = Currency::factory()->create(['code' => 'TRY'.uniqid(), 'default' => true]);
        $taxClass = TaxClass::factory()->create(['default' => true]);
        $productType = ProductType::factory()->create();

        return compact('language', 'currency', 'taxClass', 'productType');
    }

    /** Koleksiyon + 2 ürün + varyantlar + renk seçeneği kurar. */
    private function setupCollectionWithProducts(string $slug): array
    {
        $ctx = $this->storefrontContext();
        extract($ctx);

        $collection = Collection::factory()->create();
        $collection->urls()->create([
            'language_id' => $language->id,
            'slug' => $slug,
            'default' => true,
        ]);

        // Paylaşılan Renk option
        $renkOption = ProductOption::create([
            'handle' => 'renk-'.Str::ulid(),
            'name' => ['tr' => 'Renk', 'en' => 'Color'],
        ]);
        $siyah = $renkOption->values()->create(['name' => ['tr' => 'Siyah', 'en' => 'Black'], 'position' => 1]);
        $beyaz = $renkOption->values()->create(['name' => ['tr' => 'Beyaz', 'en' => 'White'], 'position' => 2]);

        // Ürün 1: Siyah Gömlek (stokta, etiket: ucretsiz-kargo)
        $product1 = Product::factory()->create(['status' => 'published']);
        $product1->update([
            'attribute_data' => collect(['name' => new Text('Siyah Gömlek')]),
        ]);
        $product1->urls()->create(['language_id' => $language->id, 'slug' => 'siyah-gomlek', 'default' => true]);
        $product1->tags()->sync([Tag::firstOrCreate(['value' => 'ucretsiz-kargo'])->id]);
        $collection->products()->attach($product1);

        $variant1 = $product1->variants()->create([
            'tax_class_id' => $taxClass->id,
            'sku' => 'SKU-1-'.Str::ulid(),
            'stock' => 10,
            'unit_quantity' => 1,
            'min_quantity' => 1,
            'quantity_increment' => 1,
            'shippable' => true,
            'purchasable' => 'always',
        ]);
        $variant1->values()->sync([$siyah->id]);
        $variant1->prices()->create(['currency_id' => $currency->id, 'price' => 10000, 'min_quantity' => 1]);

        // Ürün 2: Beyaz Gömlek (stok yok, etiket: kampanya)
        $product2 = Product::factory()->create(['status' => 'published']);
        $product2->update([
            'attribute_data' => collect(['name' => new Text('Beyaz Gömlek')]),
        ]);
        $product2->urls()->create(['language_id' => $language->id, 'slug' => 'beyaz-gomlek', 'default' => true]);
        $product2->tags()->sync([Tag::firstOrCreate(['value' => 'kampanya'])->id]);
        $collection->products()->attach($product2);

        $variant2 = $product2->variants()->create([
            'tax_class_id' => $taxClass->id,
            'sku' => 'SKU-2-'.Str::ulid(),
            'stock' => 0,
            'unit_quantity' => 1,
            'min_quantity' => 1,
            'quantity_increment' => 1,
            'shippable' => true,
            'purchasable' => 'always',
        ]);
        $variant2->values()->sync([$beyaz->id]);
        $variant2->prices()->create(['currency_id' => $currency->id, 'price' => 20000, 'min_quantity' => 1]);

        // Ürün 3: Kırmızı Tişört (stokta, etiket: yarin-kargoda, en-cok-satan, yüksek puanlı)
        $product3 = Product::factory()->create(['status' => 'published']);
        $product3->update([
            'attribute_data' => collect(['name' => new Text('Kırmızı Tişört')]),
        ]);
        $product3->urls()->create(['language_id' => $language->id, 'slug' => 'kirmizi-tisort', 'default' => true]);
        $product3->tags()->sync([
            Tag::firstOrCreate(['value' => 'yarin-kargoda'])->id,
            Tag::firstOrCreate(['value' => 'en-cok-satan'])->id,
        ]);
        $collection->products()->attach($product3);

        $variant3 = $product3->variants()->create([
            'tax_class_id' => $taxClass->id,
            'sku' => 'SKU-3-'.Str::ulid(),
            'stock' => 5,
            'unit_quantity' => 1,
            'min_quantity' => 1,
            'quantity_increment' => 1,
            'shippable' => true,
            'purchasable' => 'always',
        ]);
        $variant3->values()->sync([$renkOption->values()->create(['name' => ['tr' => 'Kırmızı', 'en' => 'Red'], 'position' => 3])->id]);
        $variant3->prices()->create(['currency_id' => $currency->id, 'price' => 15000, 'min_quantity' => 1]);

        return compact('collection', 'product1', 'product2', 'product3', 'renkOption', 'slug');
    }

    // ────────────────────────────────────────────────────────────
    // StorefrontCollectionSetting.filterable_attribute_ids testleri
    // ────────────────────────────────────────────────────────────

    /** filterable_attribute_ids doluysa yalnızca seçilen öznitelikler listelenir. */
    public function test_collection_page_respects_filterable_attribute_ids_setting(): void
    {
        $fx = $this->setupCollectionWithProducts('attr-filter-collection');

        // Materyal özniteliği ekle
        $materialAttr = Attribute::factory()->create([
            'attribute_type' => 'product',
            'handle' => 'materyal-'.Str::ulid(),
            'name' => ['tr' => 'Materyal', 'en' => 'Material'],
            'filterable' => true,
        ]);
        $fx['product1']->update(['attribute_data' => collect(['name' => new Text('Siyah Gömlek'), $materialAttr->handle => new Text('Pamuk')])]);
        $fx['product2']->update(['attribute_data' => collect(['name' => new Text('Beyaz Gömlek'), $materialAttr->handle => new Text('Keten')])]);

        // Diğer filterable öznitelik (Renk) - ayarlarda YOK
        $colorAttr = Attribute::factory()->create([
            'attribute_type' => 'product',
            'handle' => 'renk-attr-'.Str::ulid(),
            'name' => ['tr' => 'Renk', 'en' => 'Color'],
            'filterable' => true,
        ]);

        // Setting: sadece Materyal'e izin ver
        StorefrontCollectionSetting::create([
            'collection_id' => $fx['collection']->id,
            'display_mode' => 'plp',
            'show_quick_filters' => true,
            'filterable_attribute_ids' => [$materialAttr->id],
        ]);

        Livewire::test(CollectionPage::class, ['slug' => $fx['slug']])
            ->assertSet('attributeFilterOptions', function (array $options) use ($materialAttr, $colorAttr): bool {
                // Sadece Materyal gelmeli, Renk gelmemeli
                $handles = array_column($options, 'handle');

                return in_array($materialAttr->handle, $handles, true)
                    && ! in_array($colorAttr->handle, $handles, true);
            });
    }

    /** filterable_attribute_ids null/boşsa tüm filterable öznitelikler listelenir. */
    public function test_collection_page_lists_all_filterable_attributes_when_setting_null(): void
    {
        $fx = $this->setupCollectionWithProducts('attr-filter-all-collection');

        $materialAttr = Attribute::factory()->create([
            'attribute_type' => 'product',
            'handle' => 'materyal-'.Str::ulid(),
            'name' => ['tr' => 'Materyal', 'en' => 'Material'],
            'filterable' => true,
        ]);
        $colorAttr = Attribute::factory()->create([
            'attribute_type' => 'product',
            'handle' => 'renk-attr-'.Str::ulid(),
            'name' => ['tr' => 'Renk', 'en' => 'Color'],
            'filterable' => true,
        ]);
        $fx['product1']->update(['attribute_data' => collect(['name' => new Text('Siyah Gömlek'), $materialAttr->handle => new Text('Pamuk'), $colorAttr->handle => new Text('Siyah')])]);
        $fx['product2']->update(['attribute_data' => collect(['name' => new Text('Beyaz Gömlek'), $materialAttr->handle => new Text('Keten'), $colorAttr->handle => new Text('Beyaz')])]);

        // Setting YOK → tüm filterable öznitelikler
        Livewire::test(CollectionPage::class, ['slug' => $fx['slug']])
            ->assertSet('attributeFilterOptions', function (array $options) use ($materialAttr, $colorAttr): bool {
                $handles = array_column($options, 'handle');

                return in_array($materialAttr->handle, $handles, true)
                    && in_array($colorAttr->handle, $handles, true);
            });
    }

    /** show_quick_filters = false iken üst yatay hızlı filtre çubuğu gizlenir. */
    public function test_collection_page_hides_quick_filters_when_setting_false(): void
    {
        $fx = $this->setupCollectionWithProducts('hide-quick-filters-collection');

        StorefrontCollectionSetting::create([
            'collection_id' => $fx['collection']->id,
            'display_mode' => 'plp',
            'show_quick_filters' => false,
            'filterable_attribute_ids' => null,
        ]);

        $component = Livewire::test(CollectionPage::class, ['slug' => $fx['slug']]);
        $html = $component->html();

        // quick-filters bileşeni render edilmemeli
        $this->assertStringNotContainsString('storefront.quick_filters', $html);
        $this->assertFalse($component->get('showQuickFilters'));
    }

    /** show_quick_filters = true (varsayılan) iken üst yatay hızlı filtre çubuğu görünür. */
    public function test_collection_page_shows_quick_filters_when_setting_true(): void
    {
        $fx = $this->setupCollectionWithProducts('show-quick-filters-collection');

        StorefrontCollectionSetting::create([
            'collection_id' => $fx['collection']->id,
            'display_mode' => 'plp',
            'show_quick_filters' => true,
            'filterable_attribute_ids' => null,
        ]);

        $component = Livewire::test(CollectionPage::class, ['slug' => $fx['slug']]);
        $html = $component->html();

        // quick-filters bileşeni render edilmeli
        $this->assertStringContainsString('wire:click="toggleQuickFilter', $html);
        $this->assertTrue($component->get('showQuickFilters'));
    }

    // ────────────────────────────────────────────────────────────
    // CollectionPage toggleQuickFilter testleri
    // ────────────────────────────────────────────────────────────

    /** in_stock filtresi yalnızca stoğu olan ürünleri gösterir. */
    public function test_collection_page_toggle_in_stock_filters_products(): void
    {
        $fx = $this->setupCollectionWithProducts('in-stock-collection');

        Livewire::test(CollectionPage::class, ['slug' => $fx['slug']])
            ->assertCount('products', 3)
            ->call('toggleQuickFilter', 'in_stock')
            ->assertSet('quickFilters.in_stock', true)
            ->assertCount('products', 2) // product2 stok 0
            ->assertSee('Siyah Gömlek')
            ->assertSee('Kırmızı Tişört')
            ->assertDontSee('Beyaz Gömlek')
            // Tekrar çağır → filtre kalkar
            ->call('toggleQuickFilter', 'in_stock')
            ->assertSet('quickFilters', [])
            ->assertCount('products', 3);
    }

    /** free_shipping filtresi 'ucretsiz-kargo' etiketli ürünleri gösterir. */
    public function test_collection_page_toggle_free_shipping_filters_products(): void
    {
        $fx = $this->setupCollectionWithProducts('free-shipping-collection');

        Livewire::test(CollectionPage::class, ['slug' => $fx['slug']])
            ->assertCount('products', 3)
            ->call('toggleQuickFilter', 'free_shipping')
            ->assertSet('quickFilters.free_shipping', true)
            ->assertCount('products', 1)
            ->assertSee('Siyah Gömlek')
            ->assertDontSee('Beyaz Gömlek')
            ->assertDontSee('Kırmızı Tişört')
            ->call('toggleQuickFilter', 'free_shipping')
            ->assertSet('quickFilters', [])
            ->assertCount('products', 3);
    }

    /** fast_shipping filtresi 'yarin-kargoda' etiketli ürünleri gösterir. */
    public function test_collection_page_toggle_fast_shipping_filters_products(): void
    {
        $fx = $this->setupCollectionWithProducts('fast-shipping-collection');

        Livewire::test(CollectionPage::class, ['slug' => $fx['slug']])
            ->assertCount('products', 3)
            ->call('toggleQuickFilter', 'fast_shipping')
            ->assertSet('quickFilters.fast_shipping', true)
            ->assertCount('products', 1)
            ->assertSee('Kırmızı Tişört')
            ->assertDontSee('Siyah Gömlek')
            ->assertDontSee('Beyaz Gömlek')
            ->call('toggleQuickFilter', 'fast_shipping')
            ->assertSet('quickFilters', [])
            ->assertCount('products', 3);
    }

    /** high_rated filtresi rating >= 4.0 ve reviews_count > 0 olan ürünleri gösterir. */
    public function test_collection_page_toggle_high_rated_filters_products(): void
    {
        $fx = $this->setupCollectionWithProducts('high-rated-collection');

        // ProductReview modelini kullanarak rating ekle
        for ($i = 0; $i < 5; $i++) {
            ProductReview::create([
                'product_id' => $fx['product3']->id,
                'user_id' => null,
                'name' => 'Test Yorumcu '.($i + 1),
                'rating' => 5,
                'title' => 'Harika',
                'body' => 'Çok beğendim',
                'is_approved' => true,
            ]);
        }

        Livewire::test(CollectionPage::class, ['slug' => $fx['slug']])
            ->assertCount('products', 3)
            ->call('toggleQuickFilter', 'high_rated')
            ->assertSet('quickFilters.high_rated', true)
            ->assertCount('products', 1)
            ->assertSee('Kırmızı Tişört')
            ->assertDontSee('Siyah Gömlek')
            ->assertDontSee('Beyaz Gömlek')
            ->call('toggleQuickFilter', 'high_rated')
            ->assertSet('quickFilters', [])
            ->assertCount('products', 3);
    }

    /** campaign filtresi 'kampanya', 'kupon', 'flas', 'en-cok-satan' etiketli ürünleri gösterir. */
    public function test_collection_page_toggle_campaign_filters_products(): void
    {
        $fx = $this->setupCollectionWithProducts('campaign-collection');

        Livewire::test(CollectionPage::class, ['slug' => $fx['slug']])
            ->assertCount('products', 3)
            ->call('toggleQuickFilter', 'campaign')
            ->assertSet('quickFilters.campaign', true)
            ->assertCount('products', 2) // Beyaz Gömlek (kampanya) + Kırmızı Tişört (en-cok-satan)
            ->assertSee('Beyaz Gömlek')
            ->assertSee('Kırmızı Tişört')
            ->assertDontSee('Siyah Gömlek')
            ->call('toggleQuickFilter', 'campaign')
            ->assertSet('quickFilters', [])
            ->assertCount('products', 3);
    }

    /** clearFilters hızlı filtreleri de temizler. */
    public function test_collection_page_clear_filters_clears_quick_filters(): void
    {
        $fx = $this->setupCollectionWithProducts('clear-quick-filters-collection');

        Livewire::test(CollectionPage::class, ['slug' => $fx['slug']])
            ->call('toggleQuickFilter', 'in_stock')
            ->call('toggleQuickFilter', 'free_shipping')
            ->assertSet('quickFilters.in_stock', true)
            ->assertSet('quickFilters.free_shipping', true)
            ->call('clearFilters')
            ->assertSet('quickFilters', [])
            ->assertSet('searchTerm', '')
            ->assertSet('brandFilters', [])
            ->assertSet('tagFilters', [])
            ->assertSet('optionFilters', [])
            ->assertSet('attributeFilters', [])
            ->assertCount('products', 3);
    }

    /** Birden fazla hızlı filtre AND mantığıyla çalışır. */
    public function test_collection_page_multiple_quick_filters_combine_with_and(): void
    {
        $fx = $this->setupCollectionWithProducts('multi-quick-filters-collection');

        // product1: stokta + ucretsiz-kargo
        // product3: stokta + yarin-kargoda + en-cok-satan

        Livewire::test(CollectionPage::class, ['slug' => $fx['slug']])
            ->call('toggleQuickFilter', 'in_stock')
            ->call('toggleQuickFilter', 'free_shipping')
            ->assertSet('quickFilters.in_stock', true)
            ->assertSet('quickFilters.free_shipping', true)
            ->assertCount('products', 1) // sadece product1 her iki koşulu sağlar
            ->assertSee('Siyah Gömlek')
            ->assertDontSee('Beyaz Gömlek')
            ->assertDontSee('Kırmızı Tişört');
    }

    // ────────────────────────────────────────────────────────────
    // ProductsPage testleri
    // ────────────────────────────────────────────────────────────

    /** ProductsPage'de hızlı filtreler çalışır. */
    public function test_products_page_quick_filters_work(): void
    {
        $ctx = $this->storefrontContext();
        extract($ctx);

        $product1 = Product::factory()->create(['status' => 'published']);
        $product1->update(['attribute_data' => collect(['name' => new Text('Stokta Ürün')])]);
        $product1->urls()->create(['language_id' => $language->id, 'slug' => 'stokta-urun', 'default' => true]);
        $product1->tags()->sync([Tag::firstOrCreate(['value' => 'ucretsiz-kargo'])->id]);

        $variant1 = $product1->variants()->create([
            'tax_class_id' => $taxClass->id,
            'sku' => 'SKU-P1-'.Str::ulid(),
            'stock' => 10,
            'unit_quantity' => 1,
            'min_quantity' => 1,
            'quantity_increment' => 1,
            'shippable' => true,
            'purchasable' => 'always',
        ]);
        $variant1->prices()->create(['currency_id' => $currency->id, 'price' => 10000, 'min_quantity' => 1]);

        $product2 = Product::factory()->create(['status' => 'published']);
        $product2->update(['attribute_data' => collect(['name' => new Text('Stoksuz Ürün')])]);
        $product2->urls()->create(['language_id' => $language->id, 'slug' => 'stoksuz-urun', 'default' => true]);

        $variant2 = $product2->variants()->create([
            'tax_class_id' => $taxClass->id,
            'sku' => 'SKU-P2-'.Str::ulid(),
            'stock' => 0,
            'unit_quantity' => 1,
            'min_quantity' => 1,
            'quantity_increment' => 1,
            'shippable' => true,
            'purchasable' => 'always',
        ]);
        $variant2->prices()->create(['currency_id' => $currency->id, 'price' => 20000, 'min_quantity' => 1]);

        Livewire::test(ProductsPage::class)
            ->assertSee('Stokta Ürün')
            ->assertSee('Stoksuz Ürün')
            ->call('toggleQuickFilter', 'in_stock')
            ->assertSet('quickFilters.in_stock', true)
            ->assertSee('Stokta Ürün')
            ->assertDontSee('Stoksuz Ürün')
            ->call('clearFilters')
            ->assertSet('quickFilters', [])
            ->assertSee('Stokta Ürün')
            ->assertSee('Stoksuz Ürün');
    }

    /** ProductsPage kategori seçildiğinde filterable_attribute_ids kısıtı çalışır. */
    public function test_products_page_category_scoped_filterable_attribute_ids(): void
    {
        $ctx = $this->storefrontContext();
        extract($ctx);

        // Kategori A
        $catA = Collection::factory()->create();
        $catA->urls()->create(['language_id' => $language->id, 'slug' => 'kategori-a', 'default' => true]);

        // Kategori B
        $catB = Collection::factory()->create();
        $catB->urls()->create(['language_id' => $language->id, 'slug' => 'kategori-b', 'default' => true]);

        // Materyal özniteliği (sadece Kategori A için izin verilecek)
        $materialAttr = Attribute::factory()->create([
            'attribute_type' => 'product',
            'handle' => 'materyal-'.Str::ulid(),
            'name' => ['tr' => 'Materyal', 'en' => 'Material'],
            'filterable' => true,
        ]);

        // Renk özniteliği (her iki kategoride de olacak)
        $colorAttr = Attribute::factory()->create([
            'attribute_type' => 'product',
            'handle' => 'renk-attr-'.Str::ulid(),
            'name' => ['tr' => 'Renk', 'en' => 'Color'],
            'filterable' => true,
        ]);

        // Setting: Kategori A için sadece Materyal
        StorefrontCollectionSetting::create([
            'collection_id' => $catA->id,
            'display_mode' => 'plp',
            'show_quick_filters' => true,
            'filterable_attribute_ids' => [$materialAttr->id],
        ]);

        // Setting: Kategori B için hiçbiri (null = tümü) - ama test için Renk ekleyelim
        StorefrontCollectionSetting::create([
            'collection_id' => $catB->id,
            'display_mode' => 'plp',
            'show_quick_filters' => true,
            'filterable_attribute_ids' => [$colorAttr->id],
        ]);

        // Ürün A (Kategori A, Materyal: Pamuk)
        $productA = Product::factory()->create(['status' => 'published']);
        $productA->update(['attribute_data' => collect(['name' => new Text('Ürün A'), $materialAttr->handle => new Text('Pamuk')])]);
        $productA->urls()->create(['language_id' => $language->id, 'slug' => 'urun-a', 'default' => true]);
        $catA->products()->attach($productA);
        $variantA = $productA->variants()->create([
            'tax_class_id' => $taxClass->id,
            'sku' => 'SKU-A-'.Str::ulid(),
            'stock' => 10,
            'unit_quantity' => 1,
            'min_quantity' => 1,
            'quantity_increment' => 1,
            'shippable' => true,
            'purchasable' => 'always',
        ]);
        $variantA->prices()->create(['currency_id' => $currency->id, 'price' => 10000, 'min_quantity' => 1]);

        // Ürün B (Kategori B, Renk: Kırmızı)
        $productB = Product::factory()->create(['status' => 'published']);
        $productB->update(['attribute_data' => collect(['name' => new Text('Ürün B'), $colorAttr->handle => new Text('Kırmızı')])]);
        $productB->urls()->create(['language_id' => $language->id, 'slug' => 'urun-b', 'default' => true]);
        $catB->products()->attach($productB);
        $variantB = $productB->variants()->create([
            'tax_class_id' => $taxClass->id,
            'sku' => 'SKU-B-'.Str::ulid(),
            'stock' => 10,
            'unit_quantity' => 1,
            'min_quantity' => 1,
            'quantity_increment' => 1,
            'shippable' => true,
            'purchasable' => 'always',
        ]);
        $variantB->prices()->create(['currency_id' => $currency->id, 'price' => 20000, 'min_quantity' => 1]);

        // Kategori A seçildiğinde → sadece Materyal özniteliği gelmeli
        Livewire::test(ProductsPage::class)
            ->set('selectedCategoryId', $catA->id)
            ->assertSet('attributeFilterOptions', function (array $options) use ($materialAttr, $colorAttr): bool {
                $handles = array_column($options, 'handle');

                return in_array($materialAttr->handle, $handles, true)
                    && ! in_array($colorAttr->handle, $handles, true);
            });

        // Kategori B seçildiğinde → sadece Renk özniteliği gelmeli
        Livewire::test(ProductsPage::class)
            ->set('selectedCategoryId', $catB->id)
            ->assertSet('attributeFilterOptions', function (array $options) use ($materialAttr, $colorAttr): bool {
                $handles = array_column($options, 'handle');

                return ! in_array($materialAttr->handle, $handles, true)
                    && in_array($colorAttr->handle, $handles, true);
            });

        // Kategori seçilmeden → tümü gelmeli (setting yoksa)
        Livewire::test(ProductsPage::class)
            ->set('selectedCategoryId', null)
            ->assertSet('attributeFilterOptions', function (array $options) use ($materialAttr, $colorAttr): bool {
                $handles = array_column($options, 'handle');

                return in_array($materialAttr->handle, $handles, true)
                    && in_array($colorAttr->handle, $handles, true);
            });
    }

    /** ProductsPage clearFilters hızlı filtreleri de temizler. */
    public function test_products_page_clear_filters_clears_quick_filters(): void
    {
        $ctx = $this->storefrontContext();
        extract($ctx);

        $product = Product::factory()->create(['status' => 'published']);
        $product->update(['attribute_data' => collect(['name' => new Text('Test Ürün')])]);
        $product->urls()->create(['language_id' => $language->id, 'slug' => 'test-urun', 'default' => true]);

        $variant = $product->variants()->create([
            'tax_class_id' => $taxClass->id,
            'sku' => 'SKU-T-'.Str::ulid(),
            'stock' => 10,
            'unit_quantity' => 1,
            'min_quantity' => 1,
            'quantity_increment' => 1,
            'shippable' => true,
            'purchasable' => 'always',
        ]);
        $variant->prices()->create(['currency_id' => $currency->id, 'price' => 10000, 'min_quantity' => 1]);

        Livewire::test(ProductsPage::class)
            ->call('toggleQuickFilter', 'in_stock')
            ->call('toggleQuickFilter', 'campaign')
            ->assertSet('quickFilters.in_stock', true)
            ->assertSet('quickFilters.campaign', true)
            ->call('clearFilters')
            ->assertSet('quickFilters', [])
            ->assertSet('searchTerm', '')
            ->assertSet('selectedCategoryId', null)
            ->assertSet('brandFilters', [])
            ->assertSet('tagFilters', [])
            ->assertSet('optionFilters', [])
            ->assertSet('attributeFilters', []);
    }

    // ────────────────────────────────────────────────────────────
    // Quick Filter UI Testleri (Phase 3 - Trendyol yapısı)
    // ────────────────────────────────────────────────────────────

    /** Hızlı filtre butonu aktifken aria-pressed="true" ve onay ikonu gösterir. */
    public function test_quick_filter_button_shows_aria_pressed_true_and_checkmark_when_active(): void
    {
        $fx = $this->setupCollectionWithProducts('ui-active-collection');

        Livewire::test(CollectionPage::class, ['slug' => $fx['slug']])
            // Başlangıçta hiçbir filtre aktif değil - aria-pressed="true" yok
            ->assertDontSee('aria-pressed="true"', false)
            // in_stock filtresini aktif et
            ->call('toggleQuickFilter', 'in_stock')
            // Buton aria-pressed="true" olmalı
            ->assertSee('aria-pressed="true"', false)
            // Onay ikonu (checkmark) SVG'si render edilmeli - aria-hidden="true" span içinde
            ->assertSee('aria-hidden="true"', false)
            ->assertSee('M4.5 12.75l6 6 9-13.5', false)
            // Buton sınıflarında aktif stil (border-2, font-semibold, indigo border/bg) olmalı
            ->assertSee('border-2', false)
            ->assertSee('border-indigo-600', false)
            ->assertSee('font-semibold', false);
    }

    /** Hızlı filtre aktifken "Temizle" butonu çubuğun sonunda görünür. */
    public function test_clear_button_appears_when_any_quick_filter_active(): void
    {
        $fx = $this->setupCollectionWithProducts('clear-btn-collection');

        $component = Livewire::test(CollectionPage::class, ['slug' => $fx['slug']]);

        // Başlangıçta "Temizle" butonu yok
        $html = $component->html();
        $this->assertStringNotContainsString('Hızlı filtreleri temizle', $html);
        $this->assertStringNotContainsString('wire:click="clearQuickFilters"', $html);

        // Bir filtre aktif et
        $component->call('toggleQuickFilter', 'in_stock');
        $html = $component->html();

        // "Temizle" butonu görünmeli
        $this->assertStringContainsString('wire:click="clearQuickFilters"', $html);
        $this->assertStringContainsString('Hızlı filtreleri temizle', $html);
        $this->assertStringContainsString('Temizle', $html);

        // Temizle butonuna tıkla
        $component->call('clearQuickFilters');
        $html = $component->html();

        // Filtreler temizlenmeli ve "Temizle" butonu kaybolmalı
        $this->assertStringNotContainsString('wire:click="clearQuickFilters"', $html);
        $component->assertSet('quickFilters', []);
    }

    /** Aktif filtre rozetleri (chip-close) satırında hızlı filtreler tekrarlanmaz. */
    public function test_active_filter_chips_do_not_duplicate_quick_filters(): void
    {
        $fx = $this->setupCollectionWithProducts('no-duplicate-chips-collection');

        $component = Livewire::test(CollectionPage::class, ['slug' => $fx['slug']]);

        // in_stock filtresini aktif et
        $component->call('toggleQuickFilter', 'in_stock');
        $html = $component->html();

        // Üst çubukta in_stock butonu aktif görünmeli (aria-pressed="true")
        $this->assertStringContainsString('aria-pressed="true"', $html);

        // ALT ROZET SATIRINDA (chip-close) in_stock için ikinci bir çip (📦 Stokta) YOK olmalı
        // chip-close butonları içinde "Stokta" metni arıyoruz - sadece arama/kategori/marka/etiket/varyant/öznitelik çipleri olmalı
        // Hızlı filtre ikonları: 📦 🚚 ⚡ ⭐ 🏷️ - bunlar chip-close'da YOK olmalı
        $this->assertStringNotContainsString('📦 Stokta', $html);
        $this->assertStringNotContainsString('🚚', $html);
        $this->assertStringNotContainsString('⚡', $html);
        $this->assertStringNotContainsString('⭐', $html);
        $this->assertStringNotContainsString('🏷️ Kampanyalı', $html);

        // Diğer filtrelerin (marka, etiket, vb.) çipleri hala çalışmalı
        // Bu test sadece hızlı filtrelerin tekrarlanmadığını doğrular
    }

    /** CollectionPage'de clearQuickFilters metodu çalışır. */
    public function test_collection_page_clear_quick_filters_method_works(): void
    {
        $fx = $this->setupCollectionWithProducts('clear-qf-method-collection');

        Livewire::test(CollectionPage::class, ['slug' => $fx['slug']])
            ->call('toggleQuickFilter', 'in_stock')
            ->call('toggleQuickFilter', 'free_shipping')
            ->assertSet('quickFilters.in_stock', true)
            ->assertSet('quickFilters.free_shipping', true)
            ->call('clearQuickFilters')
            ->assertSet('quickFilters', [])
            ->assertCount('products', 3); // Tüm ürünler geri gelmeli
    }

    /** ProductsPage'de clearQuickFilters metodu çalışır. */
    public function test_products_page_clear_quick_filters_method_works(): void
    {
        $ctx = $this->storefrontContext();
        extract($ctx);

        $product1 = Product::factory()->create(['status' => 'published']);
        $product1->update(['attribute_data' => collect(['name' => new Text('Stokta Ürün')])]);
        $product1->urls()->create(['language_id' => $language->id, 'slug' => 'stokta-urun-2', 'default' => true]);
        $product1->tags()->sync([Tag::firstOrCreate(['value' => 'ucretsiz-kargo'])->id]);

        $variant1 = $product1->variants()->create([
            'tax_class_id' => $taxClass->id,
            'sku' => 'SKU-P1-'.Str::ulid(),
            'stock' => 10,
            'unit_quantity' => 1,
            'min_quantity' => 1,
            'quantity_increment' => 1,
            'shippable' => true,
            'purchasable' => 'always',
        ]);
        $variant1->prices()->create(['currency_id' => $currency->id, 'price' => 10000, 'min_quantity' => 1]);

        $product2 = Product::factory()->create(['status' => 'published']);
        $product2->update(['attribute_data' => collect(['name' => new Text('Stoksuz Ürün')])]);
        $product2->urls()->create(['language_id' => $language->id, 'slug' => 'stoksuz-urun-2', 'default' => true]);

        $variant2 = $product2->variants()->create([
            'tax_class_id' => $taxClass->id,
            'sku' => 'SKU-P2-'.Str::ulid(),
            'stock' => 0,
            'unit_quantity' => 1,
            'min_quantity' => 1,
            'quantity_increment' => 1,
            'shippable' => true,
            'purchasable' => 'always',
        ]);
        $variant2->prices()->create(['currency_id' => $currency->id, 'price' => 20000, 'min_quantity' => 1]);

        Livewire::test(ProductsPage::class)
            ->call('toggleQuickFilter', 'in_stock')
            ->assertSet('quickFilters.in_stock', true)
            ->assertSee('Stokta Ürün')
            ->assertDontSee('Stoksuz Ürün')
            ->call('clearQuickFilters')
            ->assertSet('quickFilters', [])
            ->assertSee('Stokta Ürün')
            ->assertSee('Stoksuz Ürün');
    }

    /** Tüm 5 hızlı filtre için aktif renk stilleri doğru render edilir. */
    public function test_all_five_quick_filters_have_distinct_active_colors(): void
    {
        $fx = $this->setupCollectionWithProducts('colors-collection');

        $component = Livewire::test(CollectionPage::class, ['slug' => $fx['slug']]);

        // Her filtre için aktif renk sınıflarını kontrol et
        $filterColors = [
            'in_stock' => 'border-indigo-600',
            'free_shipping' => 'border-emerald-600',
            'fast_shipping' => 'border-amber-600',
            'high_rated' => 'border-rose-600',
            'campaign' => 'border-purple-600',
        ];

        foreach ($filterColors as $key => $borderClass) {
            $component->call('toggleQuickFilter', $key);
            $html = $component->html();
            $this->assertStringContainsString($borderClass, $html, "{$key} filtresi için {$borderClass} sınıfı bulunamadı");
            // Filtreyi kapat
            $component->call('toggleQuickFilter', $key);
        }
    }

    /** ProductsPage render çıktısında ürünlerin 'strip' alanı bulunur. */
    public function test_products_page_products_have_strip_field(): void
    {
        $ctx = $this->storefrontContext();
        extract($ctx);

        $product = Product::factory()->create(['status' => 'published']);
        $product->update(['attribute_data' => collect(['name' => new Text('Test Ürün')])]);
        $product->urls()->create(['language_id' => $language->id, 'slug' => 'test-urun-strip', 'default' => true]);
        $product->tags()->sync([Tag::firstOrCreate(['value' => 'en-cok-satan'])->id]);

        $variant = $product->variants()->create([
            'tax_class_id' => $taxClass->id,
            'sku' => 'SKU-STRIP-'.Str::ulid(),
            'stock' => 10,
            'unit_quantity' => 1,
            'min_quantity' => 1,
            'quantity_increment' => 1,
            'shippable' => true,
            'purchasable' => 'always',
        ]);
        $variant->prices()->create(['currency_id' => $currency->id, 'price' => 10000, 'min_quantity' => 1]);

        $component = Livewire::test(ProductsPage::class);
        $viewData = $component->viewData('products');

        $this->assertNotEmpty($viewData);
        $this->assertArrayHasKey('strip', $viewData[0]);
        $this->assertEquals('ranking', $viewData[0]['strip']['variant'] ?? null);
    }

    /** CollectionPage HTML çıktısında mobil bottom-sheet bileşenleri render edilir. */
    public function test_collection_page_mobile_bottom_sheets_are_rendered(): void
    {
        $fx = $this->setupCollectionWithProducts('mobile-sheet-test-collection');

        $component = Livewire::test(CollectionPage::class, ['slug' => $fx['slug']]);

        // Snapshot JSON'ında bottom-sheet bileşenlerinin Alpine.js event listener'larını kontrol et
        // x-on:open-sheet-mobile-filters.window ve x-on:open-sheet-mobile-sort.window
        $html = $component->html();

        // Event listener'ları snapshot'ta olmalı
        $this->assertStringContainsString('open-sheet-mobile-filters', $html);
        $this->assertStringContainsString('open-sheet-mobile-sort', $html);

        // ID'ler de snapshot'ta olmalı
        $this->assertStringContainsString('plp-filters-modal', $html);
        $this->assertStringContainsString('plp-sort-modal', $html);
    }

    /** ProductsPage HTML çıktısında mobil bottom-sheet bileşenleri render edilir. */
    public function test_products_page_mobile_bottom_sheets_are_rendered(): void
    {
        $ctx = $this->storefrontContext();
        extract($ctx);

        $product = Product::factory()->create(['status' => 'published']);
        $product->update(['attribute_data' => collect(['name' => new Text('Test Ürün')])]);
        $product->urls()->create(['language_id' => $language->id, 'slug' => 'test-urun', 'default' => true]);

        $variant = $product->variants()->create([
            'tax_class_id' => $taxClass->id,
            'sku' => 'SKU-T-'.Str::ulid(),
            'stock' => 10,
            'unit_quantity' => 1,
            'min_quantity' => 1,
            'quantity_increment' => 1,
            'shippable' => true,
            'purchasable' => 'always',
        ]);
        $variant->prices()->create(['currency_id' => $currency->id, 'price' => 10000, 'min_quantity' => 1]);

        $component = Livewire::test(ProductsPage::class);

        // Snapshot JSON'ında bottom-sheet bileşenlerinin Alpine.js event listener'larını kontrol et
        $html = $component->html();

        // Event listener'ları snapshot'ta olmalı
        $this->assertStringContainsString('open-sheet-mobile-filters', $html);
        $this->assertStringContainsString('open-sheet-mobile-sort', $html);

        // ID'ler de snapshot'ta olmalı
        $this->assertStringContainsString('plp-filters-modal', $html);
        $this->assertStringContainsString('plp-sort-modal', $html);
    }

    /** Hub modunda (displayMode === 'hub') mobil bottom-sheet'ler render edilmez. */
    public function test_collection_page_hub_mode_does_not_render_mobile_bottom_sheets(): void
    {
        $fx = $this->setupCollectionWithProducts('hub-mode-collection');

        // Hub modu için setting oluştur
        StorefrontCollectionSetting::create([
            'collection_id' => $fx['collection']->id,
            'display_mode' => 'hub',
            'show_quick_filters' => true,
            'filterable_attribute_ids' => null,
        ]);

        // Hub section ekle (StorefrontSection modeli üzerinden)
        StorefrontSection::create([
            'collection_id' => $fx['collection']->id,
            'type' => StorefrontSectionType::CircledSlider,
            'title_tr' => 'Test Hero',
            'is_active' => true,
            'sort_order' => 1,
            'config' => [],
        ]);

        $component = Livewire::test(CollectionPage::class, ['slug' => $fx['slug']]);
        $html = $component->html();

        // Hub modunda bottom-sheet'ler render edilmemeli
        $this->assertStringNotContainsString('id="plp-filters-modal"', $html);
        $this->assertStringNotContainsString('id="plp-sort-modal"', $html);
        $this->assertStringNotContainsString('mobile-filters', $html);
        $this->assertStringNotContainsString('mobile-sort', $html);
    }
}
