<?php

namespace Tests\Feature;

use App\Livewire\Storefront\CartDrawer;
use App\Livewire\Storefront\CartIndicator;
use App\Livewire\Storefront\MobileDockCart;
use Livewire\Livewire;
use Lunar\Facades\CartSession;
use Tests\Concerns\CreatesStorefrontProduct;
use Tests\Concerns\SeedsLunarDefaults;
use Tests\TestCase;

/**
 * Sepete 1 ürün eklendiğinde tüm sepet bileşenlerinin tutarlı sayı
 * bildirdiğini ve veritabanında tam olarak 1 CartLine (quantity = 1)
 * oluştuğunu doğrular.
 *
 * Kök neden düzeltmesi: `cart-updated` olayı artık `count` parametresiyle
 * yayınlanır; tüm bileşenler aynı `lines()->sum('quantity')` kaynağını kullanır.
 */
class CartCountConsistencyTest extends TestCase
{
    use CreatesStorefrontProduct;
    use SeedsLunarDefaults;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedLunarDefaults();
    }

    protected function tearDown(): void
    {
        CartSession::forget();

        parent::tearDown();
    }

    public function test_adding_one_product_creates_exactly_one_cart_line_with_quantity_one(): void
    {
        $product = $this->publishedProductWithVariant(stock: 5);
        $variant = $product->variants->first();

        CartSession::setChannel($variant->product->channels()->where('handle', 'web')->first());
        CartSession::manager()->add($variant, 1);

        $cart = CartSession::current();

        $this->assertNotNull($cart, 'Sepet oluşturulmalı.');
        $this->assertSame(1, $cart->lines->count(), 'Tek ürün eklemesi tek CartLine oluşturmalı.');
        $this->assertSame(1, (int) $cart->lines->first()->quantity, 'CartLine quantity = 1 olmalı.');
        $this->assertSame(1, (int) $cart->lines()->sum('quantity'), 'Sepet toplam adedi = 1 olmalı.');
    }

    public function test_all_cart_components_report_count_one_after_adding_one_product(): void
    {
        $product = $this->publishedProductWithVariant(stock: 5);
        $variant = $product->variants->first();

        CartSession::setChannel($variant->product->channels()->where('handle', 'web')->first());
        CartSession::manager()->add($variant, 1);

        $count = (int) CartSession::current()->lines()->sum('quantity');
        $this->assertSame(1, $count, 'Kaynak sayı 1 olmalı.');

        // CartIndicator: count parametresiyle olay tetiklendiğinde DB'ye gitmeden 1 kullanmalı
        Livewire::test(CartIndicator::class, ['uniqueId' => 'header'])
            ->dispatch('cart-updated', count: $count)
            ->assertSet('count', 1);

        // MobileDockCart: aynı şekilde 1 kullanmalı
        Livewire::test(MobileDockCart::class)
            ->dispatch('cart-updated', count: $count)
            ->assertSet('count', 1);

        // CartDrawer: olaydan count alıp başlığı güncellemeli, tekrar cart-updated yayınlamamalı
        $drawer = Livewire::test(CartDrawer::class)
            ->dispatch('cart-updated', count: $count)
            ->assertSet('count', 1)
            ->assertSet('title', 'Sepetim (1 ürün)');

        // CartDrawer kendi içinden cart-updated yayınlanmadığını doğrula:
        // removeLine çağrılmadı, dispatch yok. Olay dinleyicisi yeniden tetiklenmez.
        $drawer->assertNotDispatched('cart-updated');
    }

    public function test_adding_the_same_product_twice_keeps_one_line_with_quantity_two(): void
    {
        $product = $this->publishedProductWithVariant(stock: 5);
        $variant = $product->variants->first();

        CartSession::setChannel($variant->product->channels()->where('handle', 'web')->first());
        CartSession::manager()->add($variant, 1);
        CartSession::manager()->add($variant, 1);

        $cart = CartSession::current();

        $this->assertSame(1, $cart->lines->count(), 'Aynı ürün iki kez eklendiğinde tek satır kalmalı.');
        $this->assertSame(2, (int) $cart->lines->first()->quantity, 'Satır adedi 2 olmalı (şişme olmamalı).');
    }

    public function test_cart_indicator_remove_line_does_not_re_dispatch_cart_updated(): void
    {
        $product = $this->publishedProductWithVariant(stock: 5);
        $variant = $product->variants->first();

        CartSession::setChannel($variant->product->channels()->where('handle', 'web')->first());
        CartSession::manager()->add($variant, 1);

        $lineId = (int) CartSession::current()->lines->first()->id;

        // removeLine çağrısı cart-updated olayını yeniden yayınlamamalı
        // (döngü riski düzeltmesi).
        Livewire::test(CartIndicator::class, ['uniqueId' => 'header'])
            ->call('removeLine', $lineId)
            ->assertNotDispatched('cart-updated');
    }

    public function test_cart_updated_with_count_refreshes_lines_and_totals_in_components(): void
    {
        $product = $this->publishedProductWithVariant(stock: 5);
        $variant = $product->variants->first();

        CartSession::setChannel($variant->product->channels()->where('handle', 'web')->first());
        CartSession::manager()->add($variant, 1);

        $count = (int) CartSession::current()->lines()->sum('quantity');
        $this->assertSame(1, $count);

        // CartIndicator: olayla count geldiğinde $lines ve $total güncellenmeli
        $indicator = Livewire::test(CartIndicator::class, ['uniqueId' => 'header'])
            ->dispatch('cart-updated', count: $count)
            ->assertSet('count', 1);

        $this->assertNotEmpty($indicator->get('lines'), 'CartIndicator $lines dolu olmalı.');
        $this->assertGreaterThan(0, $indicator->get('total'), 'CartIndicator $total > 0 olmalı.');

        // CartDrawer: olayla count geldiğinde $lines ve $total güncellenmeli
        $drawer = Livewire::test(CartDrawer::class)
            ->dispatch('cart-updated', count: $count)
            ->assertSet('count', 1)
            ->assertSet('title', 'Sepetim (1 ürün)');

        $this->assertNotEmpty($drawer->get('lines'), 'CartDrawer $lines dolu olmalı.');
        $this->assertGreaterThan(0, $drawer->get('total'), 'CartDrawer $total > 0 olmalı.');
    }
}
