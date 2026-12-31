<?php

namespace Tests\Unit;

use App\Support\StorefrontPricing;
use Lunar\Models\Channel;
use Lunar\Models\Currency;
use Lunar\Models\CustomerGroup;
use Lunar\Models\Price;
use Lunar\Models\Product;
use Lunar\Models\ProductVariant;
use Lunar\Models\TaxClass;
use Lunar\Models\TaxRate;
use Lunar\Models\TaxRateAmount;
use Lunar\Models\TaxZone;
use Tests\Concerns\SeedsLunarDefaults;
use Tests\TestCase;

class StorefrontPricingTest extends TestCase
{
    use SeedsLunarDefaults;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedLunarDefaults();

        // Varsayılan vergi bölgesi, vergi sınıfı, vergi oranı ve vergi oranı tutarını oluştur
        $taxZone = TaxZone::where('default', true)->first();
        $taxClass = TaxClass::factory()->create([
            'name' => 'Standard',
        ]);

        $taxRate = TaxRate::factory()->create([
            'name' => 'KDV %20',
            'tax_zone_id' => $taxZone->id,
        ]);

        TaxRateAmount::factory()->create([
            'tax_class_id' => $taxClass->id,
            'tax_rate_id' => $taxRate->id,
            'percentage' => 20,
        ]);
    }

    protected function createVariantWithPrice(int $price, ?int $comparePrice = null): ProductVariant
    {
        $currency = Currency::where('default', true)->first();
        $taxClass = TaxClass::where('name', 'Standard')->first();

        $product = Product::factory()->create(['status' => 'published']);
        $product->channels()->syncWithoutDetaching([
            Channel::where('default', true)->first()->id => ['enabled' => true],
        ]);
        $product->customerGroups()->syncWithoutDetaching([
            CustomerGroup::where('default', true)->first()->id => ['enabled' => true, 'purchasable' => true],
        ]);

        $variant = $product->variants()->create([
            'tax_class_id' => $taxClass->id,
            'sku' => 'TEST-'.uniqid(),
            'stock' => 10,
            'unit_quantity' => 1,
            'min_quantity' => 1,
            'quantity_increment' => 1,
            'shippable' => true,
            'purchasable' => 'in_stock',
        ]);

        $variant->prices()->create([
            'currency_id' => $currency->id,
            'price' => $price,
            'compare_price' => $comparePrice ?? 0,
            'min_quantity' => 1,
        ]);

        return $variant->fresh('prices.currency');
    }

    public function test_compare_price_for_variant_incl_tax_returns_null_when_no_price(): void
    {
        $currency = Currency::where('default', true)->first();
        $taxClass = TaxClass::where('name', 'Standard')->first();

        $product = Product::factory()->create(['status' => 'published']);
        $product->channels()->syncWithoutDetaching([
            Channel::where('default', true)->first()->id => ['enabled' => true],
        ]);
        $product->customerGroups()->syncWithoutDetaching([
            CustomerGroup::where('default', true)->first()->id => ['enabled' => true, 'purchasable' => true],
        ]);

        $variant = $product->variants()->create([
            'tax_class_id' => $taxClass->id,
            'sku' => 'TEST-'.uniqid(),
            'stock' => 10,
            'unit_quantity' => 1,
            'min_quantity' => 1,
            'quantity_increment' => 1,
            'shippable' => true,
            'purchasable' => 'in_stock',
        ]);

        $result = StorefrontPricing::comparePriceForVariantInclTax($variant);

        $this->assertNull($result);
    }

    public function test_compare_price_for_variant_incl_tax_returns_null_when_compare_price_zero(): void
    {
        $variant = $this->createVariantWithPrice(10000, 0);

        $result = StorefrontPricing::comparePriceForVariantInclTax($variant);

        $this->assertNull($result);
    }

    public function test_compare_price_for_variant_incl_tax_returns_null_when_compare_price_less_than_price(): void
    {
        $variant = $this->createVariantWithPrice(12000, 10000);

        $result = StorefrontPricing::comparePriceForVariantInclTax($variant);

        $this->assertNull($result);
    }

    public function test_compare_price_for_variant_incl_tax_returns_null_when_compare_price_equals_price(): void
    {
        $variant = $this->createVariantWithPrice(10000, 10000);

        $result = StorefrontPricing::comparePriceForVariantInclTax($variant);

        $this->assertNull($result);
    }

    public function test_compare_price_for_variant_incl_tax_returns_value_when_compare_price_greater_than_price(): void
    {
        $variant = $this->createVariantWithPrice(10000, 15000);

        $result = StorefrontPricing::comparePriceForVariantInclTax($variant);

        $this->assertNotNull($result);
        // KDV dahil compare_price = 15000 * 1.20 = 18000 kuruş
        $this->assertEquals(18000, $result);
    }

    public function test_for_variant_incl_tax_returns_price_with_tax(): void
    {
        $variant = $this->createVariantWithPrice(10000);

        $result = StorefrontPricing::forVariantInclTax($variant);

        $this->assertNotNull($result);
        // KDV dahil price = 10000 * 1.20 = 12000 kuruş
        $this->assertEquals(12000, $result);
    }
}
