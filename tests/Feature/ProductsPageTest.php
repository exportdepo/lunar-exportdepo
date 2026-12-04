<?php

namespace Tests\Feature;

use App\Livewire\Storefront\ProductsPage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Lunar\FieldTypes\Text;
use Lunar\Models\Currency;
use Lunar\Models\Language;
use Lunar\Models\Price;
use Lunar\Models\Product;
use Lunar\Models\ProductType;
use Lunar\Models\ProductVariant;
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
}
