<?php

namespace Tests\Feature;

use App\Livewire\Storefront\ProductsPage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Lunar\FieldTypes\Text;
use Lunar\Models\Brand;
use Lunar\Models\Collection;
use Lunar\Models\Currency;
use Lunar\Models\Language;
use Lunar\Models\Price;
use Lunar\Models\Product;
use Lunar\Models\ProductOption;
use Lunar\Models\ProductType;
use Lunar\Models\ProductVariant;
use Lunar\Models\Tag;
use Lunar\Models\TaxClass;
use Lunar\Models\Url;
use Tests\TestCase;

class ProductsPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_products_page_renders_and_header_contains_products_tab(): void
    {
        $language = Language::factory()->create(['code' => 'tr', 'default' => true]);
        $currency = Currency::factory()->create(['code' => 'TRY', 'default' => true]);
        $taxClass = TaxClass::factory()->create(['default' => true]);
        $productType = ProductType::factory()->create();

        $product = Product::factory()->create([
            'product_type_id' => $productType->id,
            'status' => 'published',
            'attribute_data' => [
                'name' => new Text('Test Akıllı Saat'),
                'description' => new Text('Açıklama metni'),
            ],
        ]);

        Url::factory()->create([
            'element_type' => $product->getMorphClass(),
            'element_id' => $product->id,
            'language_id' => $language->id,
            'slug' => 'test-akilli-saat',
            'default' => true,
        ]);

        $variant = ProductVariant::factory()->create([
            'product_id' => $product->id,
            'tax_class_id' => $taxClass->id,
            'stock' => 10,
        ]);

        Price::factory()->create([
            'priceable_type' => $variant->getMorphClass(),
            'priceable_id' => $variant->id,
            'currency_id' => $currency->id,
            'price' => 150000,
        ]);

        $response = $this->get('/urunler');

        $response->assertStatus(200)
            ->assertSee('Tüm Ürünler')
            ->assertSee('Test Akıllı Saat')
            ->assertSee('/urunler');

        Livewire::test(ProductsPage::class)
            ->assertSee('Test Akıllı Saat')
            ->set('searchTerm', 'Olmayan Ürün')
            ->assertDontSee('Test Akıllı Saat');
        for ($i = 1; $i <= 15; $i++) {
            $p = Product::factory()->create([
                'product_type_id' => $productType->id,
                'status' => 'published',
                'attribute_data' => [
                    'name' => new Text("Sayfa Urunu {$i}"),
                    'description' => new Text("Aciklama {$i}"),
                ],
            ]);
            $v = ProductVariant::factory()->create([
                'product_id' => $p->id,
                'tax_class_id' => $taxClass->id,
                'stock' => 5,
            ]);
            Price::factory()->create([
                'priceable_type' => $v->getMorphClass(),
                'priceable_id' => $v->id,
                'currency_id' => $currency->id,
                'price' => 10000 * $i,
            ]);
        }

        $this->get('/urunler')
            ->assertStatus(200)
            ->assertSee('Gösterilen');
    }

    /**
     * Kategori seçilmediğinde tüm varyasyonlar listelenir;
     * kategori seçildiğinde yalnızca o kategoriye ait varyasyonlar (ve marka/etiket) kalır.
     *
     * Not: İki ürün aynı "Renk" ProductOption'unu paylaştığı için tek bir "Renk" grubu oluşur.
     * Kategori filtresi bu grubun İÇİNDEKİ değerleri (Kırmızı vs Mavi) filtreler.
     */
    public function test_category_scopes_facet_options(): void
    {
        $fx = $this->createTwoCategoriesWithDistinctOptions();

        // 1) Kategori yok: tek "Renk" grubu, iki değer (Kırmızı, Mavi)
        Livewire::test(ProductsPage::class)
            ->assertSet('options', fn (array $options): bool => count($options) === 1
                && $options[0]['name'] === 'Renk'
                && collect($options[0]['values'])->pluck('label')->all() === ['Kırmızı', 'Mavi'])
            ->assertSet('brands', fn (array $brands): bool => count($brands) === 2)
            ->assertSet('tags', fn (array $tags): bool => count($tags) === 2);

        // 2) Kategori A seçildiğinde: "Renk" grubunda yalnızca Kırmızı kalır
        Livewire::test(ProductsPage::class)
            ->set('selectedCategoryId', $fx['catA']->id)
            ->assertSet('options', fn (array $options): bool => count($options) === 1
                && $options[0]['name'] === 'Renk'
                && collect($options[0]['values'])->pluck('label')->all() === ['Kırmızı'])
            ->assertSet('brands', fn (array $brands): bool => count($brands) === 1
                && $brands[0]['name'] === 'Marka A')
            ->assertSet('tags', fn (array $tags): bool => count($tags) === 1
                && $tags[0]['value'] === 'ETIKET-A');

        // 3) Kategori B seçildiğinde: "Renk" grubunda yalnızca Mavi kalır
        Livewire::test(ProductsPage::class)
            ->set('selectedCategoryId', $fx['catB']->id)
            ->assertSet('options', fn (array $options): bool => count($options) === 1
                && $options[0]['name'] === 'Renk'
                && collect($options[0]['values'])->pluck('label')->all() === ['Mavi'])
            ->assertSet('brands', fn (array $brands): bool => count($brands) === 1
                && $brands[0]['name'] === 'Marka B')
            ->assertSet('tags', fn (array $tags): bool => count($tags) === 1
                && $tags[0]['value'] === 'ETIKET-B');
    }

    /**
     * Bir kategoride varyasyon filtresi seçiliyken başka kategoriye geçildiğinde
     * geçersiz kalan optionFilters temizlenmeli; Tüm Kategoriler veya clearFilters()
     * sonrası tüm varyasyonlar geri gelmeli.
     */
    public function test_category_change_prunes_invalid_option_filters(): void
    {
        $fx = $this->createTwoCategoriesWithDistinctOptions();

        // Kategori A'da "Kırmızı" seçili
        Livewire::test(ProductsPage::class)
            ->set('selectedCategoryId', $fx['catA']->id)
            ->assertSet('options', fn (array $options): bool => collect($options[0]['values'])->pluck('label')->all() === ['Kırmızı'])
            ->set('optionFilters.renk.kirmizi', true)
            ->assertSet('optionFilters.renk.kirmizi', true);

        // Kategori B'ye geçince: "kirmizi" değeri B'de yok → filtre temizlenmeli
        Livewire::test(ProductsPage::class)
            ->set('selectedCategoryId', $fx['catA']->id)
            ->set('optionFilters.renk.kirmizi', true)
            ->set('selectedCategoryId', $fx['catB']->id)
            ->assertSet('optionFilters', [])
            ->assertSet('options', fn (array $options): bool => collect($options[0]['values'])->pluck('label')->all() === ['Mavi']);

        // Tüm Kategoriler (null) → filtreler sıfırlanır, her iki kategori varyasyonu geri gelir
        Livewire::test(ProductsPage::class)
            ->set('selectedCategoryId', $fx['catA']->id)
            ->set('optionFilters.renk.kirmizi', true)
            ->set('selectedCategoryId', null)
            ->assertSet('optionFilters', [])
            ->assertSet('options', fn (array $options): bool => count($options) === 1
                && collect($options[0]['values'])->pluck('label')->all() === ['Kırmızı', 'Mavi']);

        // clearFilters() da aynı davranışı göstermeli
        Livewire::test(ProductsPage::class)
            ->set('selectedCategoryId', $fx['catA']->id)
            ->set('optionFilters.renk.kirmizi', true)
            ->call('clearFilters')
            ->assertSet('selectedCategoryId', null)
            ->assertSet('optionFilters', [])
            ->assertSet('options', fn (array $options): bool => count($options) === 1
                && collect($options[0]['values'])->pluck('label')->all() === ['Kırmızı', 'Mavi']);
    }

    /**
     * URL'den ?category={id} ile doğrudan gelindiğinde (mount sonrası hydrate)
     * yalnızca ilgili kategorinin varyasyonları yüklenmeli.
     */
    public function test_category_query_string_hydrates_scoped_options(): void
    {
        $fx = $this->createTwoCategoriesWithDistinctOptions();

        Livewire::withQueryParams(['category' => $fx['catA']->id])
            ->test(ProductsPage::class)
            ->assertSet('selectedCategoryId', $fx['catA']->id)
            ->assertSet('options', fn (array $options): bool => count($options) === 1
                && $options[0]['name'] === 'Renk'
                && collect($options[0]['values'])->pluck('label')->all() === ['Kırmızı'])
            ->assertSet('brands', fn (array $brands): bool => count($brands) === 1
                && $brands[0]['name'] === 'Marka A')
            ->assertSet('tags', fn (array $tags): bool => count($tags) === 1
                && $tags[0]['value'] === 'ETIKET-A');
    }

    /**
     * İki ayrı kategori, her birinde farklı varyasyon (Renk), marka ve etiket.
     *
     * @return array{catA: Collection, catB: Collection, productA: Product, productB: Product}
     */
    private function createTwoCategoriesWithDistinctOptions(): array
    {
        $language = Language::factory()->create(['code' => 'tr', 'default' => true]);
        $currency = Currency::factory()->create(['code' => 'TRY', 'default' => true]);
        $taxClass = TaxClass::factory()->create(['default' => true]);
        $productType = ProductType::factory()->create();

        // Kategori A
        $catA = Collection::factory()->create();
        $catA->urls()->create(['language_id' => $language->id, 'slug' => 'kategori-a', 'default' => true]);

        // Kategori B
        $catB = Collection::factory()->create();
        $catB->urls()->create(['language_id' => $language->id, 'slug' => 'kategori-b', 'default' => true]);

        // Renk option (paylaşılan handle, farklı değerler)
        $renkOption = ProductOption::create([
            'handle' => 'renk-'.Str::ulid(),
            'name' => ['tr' => 'Renk', 'en' => 'Color'],
        ]);
        $kirmizi = $renkOption->values()->create(['name' => ['tr' => 'Kırmızı', 'en' => 'Red'], 'position' => 1]);
        $mavi = $renkOption->values()->create(['name' => ['tr' => 'Mavi', 'en' => 'Blue'], 'position' => 2]);

        // Marka A ve B
        $brandA = Brand::factory()->create(['name' => 'Marka A']);
        $brandB = Brand::factory()->create(['name' => 'Marka B']);

        // Etiketler
        $tagA = Tag::firstOrCreate(['value' => 'ETIKET-A']);
        $tagB = Tag::firstOrCreate(['value' => 'ETIKET-B']);

        // Ürün A (Kategori A, Kırmızı, Marka A, ETIKET-A)
        $productA = Product::factory()->create([
            'product_type_id' => $productType->id,
            'status' => 'published',
            'brand_id' => $brandA->id,
            'attribute_data' => collect(['name' => new Text('Ürün A')]),
        ]);
        $productA->urls()->create(['language_id' => $language->id, 'slug' => 'urun-a', 'default' => true]);
        $catA->products()->attach($productA);
        $productA->tags()->sync([$tagA->id]);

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
        $variantA->values()->sync([$kirmizi->id]);
        $variantA->prices()->create(['currency_id' => $currency->id, 'price' => 10000, 'min_quantity' => 1]);

        // Ürün B (Kategori B, Mavi, Marka B, ETIKET-B)
        $productB = Product::factory()->create([
            'product_type_id' => $productType->id,
            'status' => 'published',
            'brand_id' => $brandB->id,
            'attribute_data' => collect(['name' => new Text('Ürün B')]),
        ]);
        $productB->urls()->create(['language_id' => $language->id, 'slug' => 'urun-b', 'default' => true]);
        $catB->products()->attach($productB);
        $productB->tags()->sync([$tagB->id]);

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
        $variantB->values()->sync([$mavi->id]);
        $variantB->prices()->create(['currency_id' => $currency->id, 'price' => 20000, 'min_quantity' => 1]);

        return ['catA' => $catA, 'catB' => $catB, 'productA' => $productA, 'productB' => $productB];
    }
}
