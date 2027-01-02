<?php

namespace Tests\Feature;

use App\Livewire\Storefront\HomePage;
use App\Livewire\Storefront\WishlistIndicator;
use App\Livewire\Storefront\WishlistPage;
use App\Models\User;
use App\Support\WishlistManager;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Lunar\FieldTypes\Text;
use Lunar\Models\Channel;
use Lunar\Models\Currency;
use Lunar\Models\CustomerGroup;
use Lunar\Models\Language;
use Lunar\Models\Product;
use Lunar\Models\TaxClass;
use Tests\Concerns\CreatesStorefrontProduct;
use Tests\Concerns\SeedsLunarDefaults;
use Tests\TestCase;

class WishlistTest extends TestCase
{
    use CreatesStorefrontProduct;
    use SeedsLunarDefaults;

    protected int $productId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedLunarDefaults();

        // Vitrin bölümlerini (product_carousel) oluştur ki ana sayfa ürün gösterse
        $this->artisan('db:seed', ['--class' => 'Database\Seeders\HomeProductCarouselSeeder']);
        $this->artisan('db:seed', ['--class' => 'Database\Seeders\HomeFeaturedProductsSeeder']);

        // Varsayılan dili kullanarak tam vitrin-hazır ürün oluştur
        $language = Language::where('default', true)->first();
        $currency = Currency::where('default', true)->first();
        $channel = Channel::where('default', true)->first();
        $customerGroup = CustomerGroup::where('default', true)->first();
        $taxClass = TaxClass::factory()->create();

        $product = Product::factory()->create([
            'status' => 'published',
            'attribute_data' => collect([
                'name' => new Text('LunarBook Pro 14'),
                'description' => new Text('Test ürün açıklaması'),
            ]),
        ]);
        $product->channels()->syncWithoutDetaching([$channel->id => ['enabled' => true]]);
        $product->customerGroups()->syncWithoutDetaching([$customerGroup->id => ['enabled' => true, 'purchasable' => true]]);
        $product->urls()->create([
            'language_id' => $language->id,
            'slug' => 'lunarbook-pro-14',
            'default' => true,
        ]);

        $variant = $product->variants()->create([
            'tax_class_id' => $taxClass->id,
            'sku' => 'LIST-'.Str::ulid(),
            'stock' => 5,
            'unit_quantity' => 1,
            'min_quantity' => 1,
            'quantity_increment' => 1,
            'shippable' => true,
            'purchasable' => 'in_stock',
        ]);
        $variant->prices()->create([
            'currency_id' => $currency->id,
            'price' => 10000, // 100.00 TL
            'min_quantity' => 1,
        ]);

        $this->productId = $product->id;
    }

    public function test_guest_can_toggle_products_in_the_session_wishlist(): void
    {
        Livewire::test(HomePage::class)
            ->call('toggle', $this->productId);

        $this->assertSame([$this->productId], session(WishlistManager::SESSION_KEY));

        Livewire::test(HomePage::class)
            ->call('toggle', $this->productId);

        $this->assertSame([], session(WishlistManager::SESSION_KEY));
    }

    public function test_wishlist_indicator_reflects_the_session_count(): void
    {
        session([WishlistManager::SESSION_KEY => [$this->productId]]);

        Livewire::test(WishlistIndicator::class)
            ->assertSet('count', 1)
            ->assertSee('İstek Listem');
    }

    public function test_wishlist_page_shows_empty_state_and_saved_products(): void
    {
        $this->get('/istek-listesi')
            ->assertOk()
            ->assertSee('İstek listeniz boş');

        session([WishlistManager::SESSION_KEY => [$this->productId]]);

        $this->get('/istek-listesi')
            ->assertOk()
            ->assertDontSee('İstek listeniz boş')
            ->assertSee('1 ürün')
            ->assertSee('/urun/');

        Livewire::test(WishlistPage::class)
            ->assertCount('items', 1)
            ->call('remove', $this->productId)
            ->assertCount('items', 0);

        $this->assertSame([], session(WishlistManager::SESSION_KEY));
    }

    public function test_storefront_pages_expose_wishlist_buttons(): void
    {
        // "İstek listesine ekle" metni yalnızca title/aria-label özniteliklerinde yer alır,
        // görünür metin olarak değil. assertSee(..., false) ile ham HTML (öznitelikler dahil) kontrol edilir.

        // Önce ana sayfada ürünün render edildiğini kontrol et
        $response = $this->get('/')->assertOk();
        $response->assertSee('LunarBook Pro 14', false);

        // Sonra istek listesi butonunun title/aria-label'ında "İstek listesine ekle" olduğunu kontrol et
        $response->assertSee('İstek listesine ekle', false);

        // Ürün sayfasında da aynı kontrol
        $this->get('/urun/lunarbook-pro-14')
            ->assertOk()
            ->assertSee('İstek listesine ekle', false);
    }

    public function test_authenticated_wishlist_is_persisted_in_the_database(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        Livewire::test(HomePage::class)
            ->call('toggle', $this->productId);

        $this->assertDatabaseHas('wishlist_items', [
            'user_id' => $user->id,
            'product_id' => $this->productId,
        ]);

        // Aynı ürün ikinci kez eklenirse kopya kayıt oluşmamalı.
        WishlistManager::add($this->productId);
        $this->assertSame(1, WishlistManager::count());

        Livewire::test(HomePage::class)
            ->call('toggle', $this->productId);

        $this->assertDatabaseMissing('wishlist_items', [
            'user_id' => $user->id,
            'product_id' => $this->productId,
        ]);
    }

    public function test_session_wishlist_is_merged_into_the_account_on_login(): void
    {
        $user = User::factory()->create();

        session([WishlistManager::SESSION_KEY => [$this->productId]]);

        Auth::login($user);

        $this->assertDatabaseHas('wishlist_items', [
            'user_id' => $user->id,
            'product_id' => $this->productId,
        ]);

        // Taşıma sonrası oturum listesi temizlenir.
        $this->assertNull(session(WishlistManager::SESSION_KEY));
        $this->assertSame(1, WishlistManager::count());
    }

    public function test_adding_the_same_product_twice_still_refreshes_the_cart_notice(): void
    {
        // addToCart satın alma zincirine bağlıdır: vergi sınıfı, fiyat satırı,
        // kanal ve müşteri grubu olmadan sessizce başarısız olur.
        $product = $this->publishedProductWithVariant(stock: 5);
        $this->productId = $product->id;

        session([WishlistManager::SESSION_KEY => [$this->productId]]);

        $component = Livewire::test(WishlistPage::class)
            ->assertSet('addedCount', 0)
            ->assertDontSee('Ürün sepete eklendi.');

        $component->call('addToCart', $this->productId)
            ->assertSet('addedCount', 1)
            ->assertSee('Ürün sepete eklendi.');

        // Aynı ürüne ikinci kez basmak da durumu değiştirmeli: sayaç 1'den
        // 2'ye çıkıp wire:key'i değiştirdiği için Livewire düğümü yeniden
        // kurar ve bildirim her seferinde yeniden işlenir.
        $component->call('addToCart', $this->productId)
            ->assertSet('addedCount', 2)
            ->assertSee('Ürün sepete eklendi.')
            ->assertSeeHtml('wire:key="wishlist-cart-alert-2"');
    }
}
