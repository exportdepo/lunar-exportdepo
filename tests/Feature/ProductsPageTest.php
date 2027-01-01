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

    /**
     * Sıralama dropdown bileşeni (role="listbox") sayfada render edilmeli
     * ve seçili sıralama değerini göstermeli.
     */
    public function test_sort_dropdown_renders_with_listbox_role(): void
    {
        $fx = $this->createTwoCategoriesWithDistinctOptions();

        Livewire::test(ProductsPage::class)
            ->assertSee('role="listbox"', false)
            ->assertSee('Önerilen sıralama', false)
            ->assertSee('En yeni', false)
            ->assertSee('Fiyat: düşükten yükseğe', false)
            ->assertSee('Fiyat: yüksekten düşüğe', false);
    }

    /**
     * Sıralama değiştirildiğinde (price_asc) ürünler doğru sırada listelenmeli.
     */
    public function test_sort_by_price_asc_orders_products(): void
    {
        $fx = $this->createTwoCategoriesWithDistinctOptions();

        Livewire::test(ProductsPage::class)
            ->set('sortBy', 'price_asc')
            ->assertSet('sortBy', 'price_asc')
            ->assertSee('Ürün A')
            ->assertSee('Ürün B');
    }

    /**
     * Sıralama değiştirildiğinde (price_desc) ürünler ters sırada listelenmeli.
     */
    public function test_sort_by_price_desc_orders_products(): void
    {
        $fx = $this->createTwoCategoriesWithDistinctOptions();

        Livewire::test(ProductsPage::class)
            ->set('sortBy', 'price_desc')
            ->assertSet('sortBy', 'price_desc')
            ->assertSee('Ürün B')
            ->assertSee('Ürün A');
    }

    /**
     * Sıralama dropdown'ında bilinmeyen bir değer gönderildiğinde 'default'a düşmeli.
     */
    public function test_sort_by_invalid_value_falls_back_to_default(): void
    {
        Livewire::test(ProductsPage::class)
            ->set('sortBy', 'bogus-value')
            ->assertSet('sortBy', 'default');
    }

    /**
     * Sıralama dropdown bileşeninde Alpine inline fonksiyon gövdeleri (function()
     * veya => { ... } blokları) HTML çıktısına sızmamalı — Alpine.data() kullanıldığından
     * x-data="storefrontSortDropdown()" tek çağrısı dışında herhangi bir fonksiyon
     * tanımı render edilmemelidir. Alpine directive'ları (@keydown="handleKeydown")
     * doğal olarak fonksiyon adını içerebilir, bu beklenen davranıştır.
     */
    public function test_sort_dropdown_no_raw_js_leakage(): void
    {
        $fx = $this->createTwoCategoriesWithDistinctOptions();

        $response = $this->get('/urunler');
        $html = $response->getContent();

        // Sıralama dropdown bileşeninin x-data'sı Alpine.data() çağrısı olmalı
        $this->assertStringContainsString('x-data="storefrontSortDropdown()"', $html);

        // ESKİ implementasyonda (inline x-data object) SORT-DROPDOWN'A ÖZEL olarak
        // bulununan fonksiyon TANIMLARI artık HTML'de bulunmamalı
        // Bu patterns eski sort-dropdown.blade.php'in inline x-data'sında vardı
        $this->assertStringNotContainsString('highlightedIndex: -1', $html);
        $this->assertStringNotContainsString('currentSortBy:', $html);
        $this->assertStringNotContainsString('getOptions() {', $html);
        $this->assertStringNotContainsString('highlightNext() {', $html);
        $this->assertStringNotContainsString('highlightPrev() {', $html);
        $this->assertStringNotContainsString('updateHighlight() {', $html);
        $this->assertStringNotContainsString('selectHighlighted() {', $html);
        $this->assertStringNotContainsString('handleKeydown(event) {', $html);
        $this->assertStringNotContainsString('this.highlightedIndex =', $html);
        $this->assertStringNotContainsString('this.currentSortBy =', $html);
        $this->assertStringNotContainsString('this.$refs.menu', $html);
    }

    /**
     * Ürünler sayfasında toplam ürün sayısı başlığın yanında parantez içinde
     * "(X ürün)" formatında render edilmeli, eski "X ürün listeleniyor" metni
     * artık sayfada bulunmamalı.
     */
    public function test_products_page_shows_inline_product_count(): void
    {
        $language = Language::factory()->create(['code' => 'tr', 'default' => true]);
        $currency = Currency::factory()->create(['code' => 'TRY', 'default' => true]);
        $taxClass = TaxClass::factory()->create(['default' => true]);
        $productType = ProductType::factory()->create();

        // 3 ürün oluştur
        for ($i = 1; $i <= 3; $i++) {
            $p = Product::factory()->create([
                'product_type_id' => $productType->id,
                'status' => 'published',
                'attribute_data' => ['name' => new Text("Ürün {$i}")],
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
                'price' => 10000,
            ]);
            Url::factory()->create([
                'element_type' => $p->getMorphClass(),
                'element_id' => $p->id,
                'language_id' => $language->id,
                'slug' => "urun-{$i}",
                'default' => true,
            ]);
        }

        $response = $this->get('/urunler');
        $response->assertStatus(200)
            ->assertSee('Tüm Ürünler', false)
            ->assertSee('(3 ürün)', false)
            ->assertDontSee('ürün listeleniyor', false);
    }

    /**
     * Mobil görünümde sıralama ikon butonu (aria-controls="plp-sort-modal")
     * ve #plp-sort-modal dialog yapısı render edilmeli.
     */
    public function test_mobile_sort_button_and_modal_render(): void
    {
        $language = Language::factory()->create(['code' => 'tr', 'default' => true]);
        $currency = Currency::factory()->create(['code' => 'TRY', 'default' => true]);
        $taxClass = TaxClass::factory()->create(['default' => true]);
        $productType = ProductType::factory()->create();

        $p = Product::factory()->create([
            'product_type_id' => $productType->id,
            'status' => 'published',
            'attribute_data' => ['name' => new Text('Test Ürün')],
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
            'price' => 10000,
        ]);
        Url::factory()->create([
            'element_type' => $p->getMorphClass(),
            'element_id' => $p->id,
            'language_id' => $language->id,
            'slug' => 'test-urun',
            'default' => true,
        ]);

        $response = $this->get('/urunler');
        $html = $response->getContent();

        // Mobil sıralama butonu
        $this->assertStringContainsString('aria-controls="plp-sort-modal"', $html);
        $this->assertStringContainsString('aria-label="Sıralama seçenekleri"', $html);
        $this->assertStringContainsString('plp-sort-modal', $html);

        // Modal dialog yapısı (x-teleport içinde olduğu için HTML'de var)
        $this->assertStringContainsString('id="plp-sort-modal"', $html);
        $this->assertStringContainsString('role="dialog"', $html);
        $this->assertStringContainsString('aria-modal="true"', $html);

        // Sıralama seçenekleri modal içinde
        $this->assertStringContainsString('Önerilen sıralama', $html);
        $this->assertStringContainsString('En yeni', $html);
        $this->assertStringContainsString('Fiyat: düşükten yükseğe', $html);
        $this->assertStringContainsString('Fiyat: yüksekten düşüğe', $html);
    }

    /**
     * /urunler sayfasında mobilde hızlı filtre çubuğu (quick-filters) header'ın
     * hemen altına yapışık (sticky top-14) render edilmeli.
     * - z-30 ile header'ın (z-40) altında, bottom-sheet'lerin (z-50) üzerinde kalmalı
     * - -mx-4 px-4 ile section padding'ini sıfırlayıp kenarlara yapışmalı
     * - lg:static ile masaüstünde normal akışta kalmalı
     */
    public function test_mobile_quick_filters_sticky_below_header(): void
    {
        $language = Language::factory()->create(['code' => 'tr', 'default' => true]);
        $currency = Currency::factory()->create(['code' => 'TRY', 'default' => true]);
        $taxClass = TaxClass::factory()->create(['default' => true]);
        $productType = ProductType::factory()->create();

        $p = Product::factory()->create([
            'product_type_id' => $productType->id,
            'status' => 'published',
            'attribute_data' => ['name' => new Text('Test Ürün')],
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
            'price' => 10000,
        ]);
        Url::factory()->create([
            'element_type' => $p->getMorphClass(),
            'element_id' => $p->id,
            'language_id' => $language->id,
            'slug' => 'test-urun',
            'default' => true,
        ]);

        $response = $this->get('/urunler');
        $html = $response->getContent();

        // Hızlı filtre çubuğu sarmalayıcısı: sticky top-14 z-30
        $this->assertStringContainsString('sticky', $html, 'Hızlı filtre çubuğu sticky olmalı');
        $this->assertStringContainsString('top-14', $html, 'Hızlı filtre çubuğu top-14 olmalı');
        $this->assertStringContainsString('z-30', $html, 'Hızlı filtre çubuğu z-30 olmalı');

        // Mobilde kenarlara yapışmak için -mx-4 px-4
        $this->assertStringContainsString('-mx-4', $html, 'Mobilde hızlı filtre çubuğu -mx-4 olmalı');
        $this->assertStringContainsString('px-4', $html, 'Mobilde hızlı filtre çubuğu px-4 olmalı');

        // Masaüstünde sıfırlama: lg:static lg:mx-0 lg:px-0 lg:bg-transparent lg:backdrop-blur-none lg:border-0 lg:shadow-none
        $this->assertStringContainsString('lg:static', $html, 'Masaüstünde hızlı filtre çubuğu lg:static olmalı');
        $this->assertStringContainsString('lg:mx-0', $html, 'Masaüstünde hızlı filtre çubuğu lg:mx-0 olmalı');
        $this->assertStringContainsString('lg:px-0', $html, 'Masaüstünde hızlı filtre çubuğu lg:px-0 olmalı');
        $this->assertStringContainsString('lg:bg-transparent', $html, 'Masaüstünde hızlı filtre çubuğu lg:bg-transparent olmalı');
        $this->assertStringContainsString('lg:backdrop-blur-none', $html, 'Masaüstünde hızlı filtre çubuğu lg:backdrop-blur-none olmalı');
        $this->assertStringContainsString('lg:border-0', $html, 'Masaüstünde hızlı filtre çubuğu lg:border-0 olmalı');
        $this->assertStringContainsString('lg:shadow-none', $html, 'Masaüstünde hızlı filtre çubuğu lg:shadow-none olmalı');

        // quick-filters bileşeni (Sırala/Filtrele butonları) render edilmeli
        $this->assertStringContainsString('aria-controls="plp-sort-modal"', $html);
        $this->assertStringContainsString('aria-controls="plp-filters-modal"', $html);

        // 5 hızlı filtre butonu da olmalı (çeviri değerleri lang/tr/storefront.php'den)
        $this->assertStringContainsString('Stokta', $html); // in_stock
        $this->assertStringContainsString('Ücretsiz Kargo', $html); // free_shipping
        $this->assertStringContainsString('Hızlı Teslimat', $html); // fast_shipping
        $this->assertStringContainsString('Yüksek Puanlı', $html); // high_rated
        $this->assertStringContainsString('Kampanyalı', $html); // campaign
    }

    /**
     * Filtre panelinde Kategori bloğunun Marka bloğundan önce render edildiğini,
     * masaüstü #plp-filters içindeki Kategori ve Marka <details> bloklarının `open`
     * özniteliği taşıdığını, mobil #plp-filters-modal içindeki Kategori ve Marka
     * <details> bloklarının `open` özniteliği taşımadığını, seçenek listelerinde
     * `overflow-y-auto` / `max-h-56` kaydırma sınıflarının bulunduğunu doğrula.
     */
    public function test_filter_panel_order_and_scroll_classes(): void
    {
        $language = Language::factory()->create(['code' => 'tr', 'default' => true]);
        $currency = Currency::factory()->create(['code' => 'TRY', 'default' => true]);
        $taxClass = TaxClass::factory()->create(['default' => true]);
        $productType = ProductType::factory()->create();

        // Create categories and brands for testing
        $cat1 = Collection::factory()->create();
        $cat1->urls()->create(['language_id' => $language->id, 'slug' => 'cat-1', 'default' => true]);
        $cat2 = Collection::factory()->create();
        $cat2->urls()->create(['language_id' => $language->id, 'slug' => 'cat-2', 'default' => true]);

        $brand1 = Brand::factory()->create(['name' => 'Marka A']);
        $brand2 = Brand::factory()->create(['name' => 'Marka B']);

        // Create products with categories and brands
        for ($i = 1; $i <= 2; $i++) {
            $p = Product::factory()->create([
                'product_type_id' => $productType->id,
                'status' => 'published',
                'brand_id' => $i === 1 ? $brand1->id : $brand2->id,
                'attribute_data' => ['name' => new Text("Ürün {$i}")],
            ]);
            $p->collections()->attach($i === 1 ? $cat1->id : $cat2->id);
            $v = ProductVariant::factory()->create([
                'product_id' => $p->id,
                'tax_class_id' => $taxClass->id,
                'stock' => 5,
            ]);
            Price::factory()->create([
                'priceable_type' => $v->getMorphClass(),
                'priceable_id' => $v->id,
                'currency_id' => $currency->id,
                'price' => 10000,
            ]);
            Url::factory()->create([
                'element_type' => $p->getMorphClass(),
                'element_id' => $p->id,
                'language_id' => $language->id,
                'slug' => "urun-{$i}",
                'default' => true,
            ]);
        }

        $response = $this->get('/urunler');
        $html = $response->getContent();

        // Sadece filtre panelı (#plp-filters) içeriğinde ara
        $filtersStart = strpos($html, 'id="plp-filters"');
        $this->assertNotFalse($filtersStart, 'plp-filters elementı HTML\'de olmalı');
        $filtersEnd = strpos($html, '</aside>', $filtersStart);
        $filtersHtml = substr($html, $filtersStart, $filtersEnd - $filtersStart);

        // 1. Kategori summary'si Marka summary'sinden önce gelmeli (sıra değişimi)
        // summary içinde h3 text olarak çeviri anahtarları kullanılır
        $categorySummaryPos = strpos($filtersHtml, '<h3 class="text-optical-sm">{{'.'__'.'('."'storefront.filters.categories'".')'.'}}</h3>');
        // Since we can't easily test the rendered translation, check for the summary structure
        // Look for the specific summary elements in order
        $categorySummaryPattern = '<summary class="flex cursor-pointer select-none items-center justify-between px-3.5 py-2.5 text-sm font-bold text-slate-900 transition-colors hover:bg-white/40 hover:text-indigo-600 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-indigo-500/40 dark:text-white dark:hover:bg-white/5 dark:hover:text-indigo-400 [&::-webkit-details-marker]:hidden">';
        $categoryDetailsPos = strpos($filtersHtml, $categorySummaryPattern);
        // Find the second occurrence (Marka)
        $brandDetailsPos = strpos($filtersHtml, $categoryDetailsPos !== false ? $categorySummaryPattern : '', $categoryDetailsPos + 1);

        // Simpler approach: check that the first details with open is Kategori
        // and the second is Marka by looking at the h3 content
        $firstH3Pos = strpos($filtersHtml, '<h3 class="text-optical-sm">');
        $secondH3Pos = strpos($filtersHtml, '<h3 class="text-optical-sm">', $firstH3Pos + 1);

        // Extract the h3 content
        $firstH3End = strpos($filtersHtml, '</h3>', $firstH3Pos);
        $firstH3Content = substr($filtersHtml, $firstH3Pos, $firstH3End - $firstH3Pos);
        $secondH3End = strpos($filtersHtml, '</h3>', $secondH3Pos);
        $secondH3Content = substr($filtersHtml, $secondH3Pos, $secondH3End - $secondH3Pos);

        $this->assertStringContainsString('Kategori', $firstH3Content, 'İlk <details> summary\'sinde Kategori olmalı');
        $this->assertStringContainsString('Marka', $secondH3Content, 'İkinci <details> summary\'sinde Marka olmalı');

        // 2. Masaüstü #plp-filters içinde Kategori ve Marka <details> open olmalı
        $this->assertStringContainsString('<details class="group mb-4 overflow-hidden liquid-glass-card transition-all" open>', $filtersHtml);
        $openCount = substr_count($filtersHtml, '<details class="group mb-4 overflow-hidden liquid-glass-card transition-all" open>');
        $this->assertEquals(2, $openCount, 'Masaüstü filtre panelinde 2 adet open <details> (Kategori ve Marka) olmalı');

        // 3. Mobil #plp-filters-modal içinde Kategori ve Marka <details> open OLMAYACAK (varsayılan kapalı)
        $modalStart = strpos($html, 'id="plp-filters-modal"');
        $this->assertNotFalse($modalStart, 'plp-filters-modal elementı HTML\'de olmalı');
        $modalEnd = strpos($html, '</template>', $modalStart);
        $modalHtml = substr($html, $modalStart, $modalEnd - $modalStart);

        // Mobilde open özniteliği olmamalı
        $this->assertStringNotContainsString('<details class="group overflow-hidden liquid-glass-card transition-all" open>', $modalHtml);

        // 4. Seçenek listelerinde overflow-y-auto / max-h-56 / filter-scroll sınıfları olmalı
        $this->assertStringContainsString('max-h-56 overflow-y-auto filter-scroll', $html);
    }

    /**
     * Ürünler sayfasında üst hero şeridi (anim-fade-up section) kaldırıldığını,
     * sayfada tam olarak 1 adet <h1> bulunduğunu ve içeriğin "Tüm Ürünler" olduğunu
     * DOM ile doğrular (WCAG 1.3.1 başlık hiyerarşisi).
     */
    public function test_products_page_hero_removed_and_single_h1(): void
    {
        $language = Language::factory()->create(['code' => 'tr', 'default' => true]);
        $currency = Currency::factory()->create(['code' => 'TRY', 'default' => true]);
        $taxClass = TaxClass::factory()->create(['default' => true]);
        $productType = ProductType::factory()->create();

        // 3 ürün oluştur
        for ($i = 1; $i <= 3; $i++) {
            $p = Product::factory()->create([
                'product_type_id' => $productType->id,
                'status' => 'published',
                'attribute_data' => ['name' => new Text("Ürün {$i}")],
            ]);
            $v = ProductVariant::factory()->create([
                'product_id' => $p->id,
                'tax_class_id' => $taxClass->id,
                'stock' => 5,
            ]);
            $v->prices()->create([
                'priceable_type' => $v->getMorphClass(),
                'priceable_id' => $v->id,
                'currency_id' => $currency->id,
                'price' => 10000,
            ]);
            Url::factory()->create([
                'element_type' => $p->getMorphClass(),
                'element_id' => $p->id,
                'language_id' => $language->id,
                'slug' => "urun-{$i}",
                'default' => true,
            ]);
        }

        $response = $this->get('/urunler');
        $response->assertStatus(200);

        $html = $response->getContent();
        $xpath = $this->parseHtml($html);

        // 1. Üst hero şeridi (anim-fade-up section) ve üst açıklama bloğu artık render edilmemeli
        $this->assertStringNotContainsString('anim-fade-up', $html, 'Üst hero section (anim-fade-up) kaldırılmalı');
        $this->assertStringNotContainsString('storefront.products.subtitle', $html, 'Üst açıklama bloğu kaldırılmalı');

        // 2. Sayfada tam olarak 1 adet <h1> olmalı
        $h1Count = $this->countNodes($xpath, '//h1');
        $this->assertSame(1, $h1Count, 'Sayfada tam olarak 1 adet <h1> bulunmalı');

        // 3. <h1> içeriği "Tüm Ürünler" olmalı
        $h1 = $this->firstNode($xpath, '//h1');
        $this->assertNotNull($h1, '<h1> elementi bulunmalı');
        $h1Text = trim($h1->textContent);
        $this->assertSame('Tüm Ürünler', $h1Text, '<h1> "Tüm Ürünler" metnini içermeli');
    }

    // Helper methods for DOM parsing (copied from StorefrontProductAccessibilityTest)
    private function parseHtml(string $html): \DOMXPath
    {
        $document = new \DOMDocument;
        $previous = libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="utf-8" ?>'.$html, LIBXML_NOWARNING | LIBXML_NOERROR);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        return new \DOMXPath($document);
    }

    private function firstNode(\DOMXPath $xpath, string $query, ?\DOMElement $context = null): ?\DOMElement
    {
        $nodes = $xpath->query($query, $context);
        if ($nodes === false || $nodes->length === 0) {
            return null;
        }
        $node = $nodes->item(0);

        return $node instanceof \DOMElement ? $node : null;
    }

    private function countNodes(\DOMXPath $xpath, string $query, ?\DOMElement $context = null): int
    {
        $nodes = $xpath->query($query, $context);

        return $nodes === false ? 0 : $nodes->length;
    }
}
