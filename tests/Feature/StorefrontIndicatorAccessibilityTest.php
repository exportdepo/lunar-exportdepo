<?php

namespace Tests\Feature;

use App\Livewire\Storefront\CartIndicator;
use App\Support\WishlistManager;
use DOMDocument;
use DOMElement;
use DOMXPath;
use Livewire\Livewire;
use Lunar\Facades\CartSession;
use Tests\Concerns\CreatesStorefrontProduct;
use Tests\Concerns\SeedsLunarDefaults;
use Tests\TestCase;

/**
 * Header'daki sepet ve istek listesi göstergelerinin erişilebilirlik
 * sözleşmesini doğrular.
 *
 * Kapsam: ikon-only düğmelerde 44×44px dokunma hedefi (WCAG 2.5.5) ve
 * sepet ürün sayısı değişikliklerinin kalıcı canlı bölge ile duyurulması
 * (WCAG 4.1.3).
 */
class StorefrontIndicatorAccessibilityTest extends TestCase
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

    public function test_wishlist_indicator_has_a_44px_touch_target(): void
    {
        $xpath = $this->parseHtml($this->get('/')->assertOk()->getContent());

        // İstek listesi hem header'da (masaüstü) hem de mobile-dock'ta (mobil) bulunur.
        // Header'daki wishlist-indicator: h-11 w-11 (md:inline-flex)
        $headerWishlist = $this->firstNode($xpath, '//header//a[starts-with(@aria-label, "İstek Listem")]');
        $this->assertNotNull($headerWishlist, 'Header\'daki istek listesi göstergesi bulunamadı.');
        $this->assertStringContainsString(
            'h-11',
            $headerWishlist->getAttribute('class'),
            'Header istek listesi 44px yüksekliğinde olmalı (h-11).',
        );
        $this->assertStringContainsString(
            'w-11',
            $headerWishlist->getAttribute('class'),
            'Header istek listesi 44px genişliğinde olmalı (w-11).',
        );

        // Mobile-dock'taki MobileDockWishlist: min-h-[44px] min-w-0 (grid kolonu genişliği)
        // Grid grid-cols-5 ile eşit genişlik; min-w-0 + truncate ile taşma yok.
        $mobileWishlist = $this->firstNode($xpath, '//nav[@aria-label="Mobil alt navigasyon"]//a[starts-with(@aria-label, "İstek Listem")]');
        $this->assertNotNull($mobileWishlist, 'Mobil alt navigasyondaki istek listesi göstergesi bulunamadı.');
        $this->assertStringContainsString(
            'min-h-[44px]',
            $mobileWishlist->getAttribute('class'),
            'Mobile-dock istek listesi 44px yüksekliğinde olmalı (min-h-[44px]).',
        );
        $this->assertStringContainsString(
            'min-w-0',
            $mobileWishlist->getAttribute('class'),
            'Mobile-dock istek listesi min-w-0 ile grid koluna sığmalı.',
        );
    }

    public function test_cart_indicator_has_a_44px_touch_target(): void
    {
        $xpath = $this->parseHtml($this->get('/')->assertOk()->getContent());

        // Header'daki cart-indicator (uniqueId=header): min-h-[44px] min-w-[44px] (md:inline-flex)
        $headerCart = $this->firstNode($xpath, '//header//button[@id="cart-trigger-button-header"]');
        $this->assertNotNull($headerCart, 'Header\'daki sepet göstergesi bulunamadı.');
        $this->assertStringContainsString(
            'min-h-[44px]',
            $headerCart->getAttribute('class'),
            'Header sepet göstergesi 44px yüksekliğinde olmalı (min-h-[44px]).',
        );
        $this->assertStringContainsString(
            'min-w-[44px]',
            $headerCart->getAttribute('class'),
            'Header sepet göstergesi 44px genişliğinde olmalı (min-w-[44px]).',
        );

        // Mobile-dock'taki MobileDockCart: basit buton, min-h-[44px] min-w-0 (grid kolonu)
        // Canlı bölge/popup yok; çekmece Alpine $store.cartDrawer ile yönetilir.
        $mobileCart = $this->firstNode($xpath, '//nav[@aria-label="Mobil alt navigasyon"]//button[starts-with(@aria-label, "Sepeti aç")]');
        $this->assertNotNull($mobileCart, 'Mobil alt navigasyondaki sepet butonu bulunamadı.');
        $this->assertStringContainsString(
            'min-h-[44px]',
            $mobileCart->getAttribute('class'),
            'Mobile-dock sepet butonu 44px yüksekliğinde olmalı (min-h-[44px]).',
        );
        $this->assertStringContainsString(
            'min-w-0',
            $mobileCart->getAttribute('class'),
            'Mobile-dock sepet butonu min-w-0 ile grid koluna sığmalı.',
        );
    }

    public function test_cart_indicator_has_a_persistent_live_region(): void
    {
        $xpath = $this->parseHtml($this->get('/')->assertOk()->getContent());

        // Sadece header'daki cart-indicator'ın live region'u olmalı
        // Mobile-dock'taki MobileDockCart sade buton, live region yok (Alpine store ile)
        $regions = $xpath->query('//*[@id="cart-live-region-header"]');

        $this->assertGreaterThan(
            0,
            $regions->length,
            'Header sepet göstergesi için kalıcı canlı bölge bulunmalı.',
        );

        $region = $regions->item(0);

        $this->assertSame('status', $region->getAttribute('role'));
        $this->assertSame('polite', $region->getAttribute('aria-live'));
    }

    public function test_cart_live_region_is_empty_on_first_render(): void
    {
        $xpath = $this->parseHtml($this->get('/')->assertOk()->getContent());

        // Sadece header live region'ı test edilir
        $region = $this->firstNode($xpath, '//*[@id="cart-live-region-header"]');

        $this->assertNotNull($region, 'Header canlı bölge bulunamadı.');
        $this->assertSame(
            '',
            trim($region->textContent),
            'Sayfa ilk yüklendiğinde header canlı bölge boş olmalı (gereksiz duyuru yapılmamalı).',
        );
    }

    public function test_cart_update_announces_the_new_item_count(): void
    {
        $product = $this->publishedProductWithVariant(stock: 5);
        $variant = $product->variants->first();

        CartSession::setChannel($variant->product->channels()->where('handle', 'web')->first());

        // Bileşen boş sepetle başlar: ilk yüklemede duyuru yapılmaz.
        // uniqueId='header' ile test et (varsayılan)
        $component = Livewire::test(CartIndicator::class, ['uniqueId' => 'header']);

        $before = $this->firstNode($this->parseHtml($component->html()), '//*[@id="cart-live-region-header"]');

        $this->assertNotNull($before, 'Canlı bölge bulunamadı.');
        $this->assertSame(
            '',
            trim($before->textContent),
            'İlk yüklemede canlı bölge boş olmalı.',
        );

        // Sepete ürün eklenir; `cart-updated` olayı metni günceller.
        CartSession::manager()->add($variant, 2);

        $xpath = $this->parseHtml($component->call('refreshCart')->html());

        $region = $this->firstNode($xpath, '//*[@id="cart-live-region-header"]');

        $this->assertNotNull($region, 'Canlı bölge bulunamadı.');
        $this->assertStringContainsString(
            '2',
            $region->textContent,
            'Canlı bölge yeni ürün sayısını bildirmeli.',
        );
    }

    public function test_cart_updated_event_announces_the_new_item_count(): void
    {
        $product = $this->publishedProductWithVariant(stock: 5);
        $variant = $product->variants->first();

        CartSession::setChannel($variant->product->channels()->where('handle', 'web')->first());

        $component = Livewire::test(CartIndicator::class, ['uniqueId' => 'header']);

        CartSession::manager()->add($variant, 2);

        $component->dispatch('cart-updated')
            ->assertSet('count', 2)
            ->assertSet('cartAnnouncement', 'Sepetinizde 2 ürün var.');
    }

    public function test_cart_indicator_accessible_name_includes_the_item_count(): void
    {
        $product = $this->publishedProductWithVariant(stock: 5);
        $variant = $product->variants->first();

        CartSession::setChannel($variant->product->channels()->where('handle', 'web')->first());
        CartSession::manager()->add($variant, 2);

        $xpath = $this->parseHtml($this->get('/')->assertOk()->getContent());

        // Header'daki cart-indicator
        $cart = $this->firstNode($xpath, '//header//button[@id="cart-trigger-button-header"]');

        $this->assertNotNull($cart, 'Header\'daki sepet göstergesi bulunamadı.');

        // Rozet üzerindeki sayı `aria-label` ile gizlenir; ekran okuyucu
        // kullanıcısına sayıyı ancak erişilebilir adda iletebiliriz.
        $label = (string) $cart->getAttribute('aria-label');

        $this->assertStringContainsString(
            '2',
            $label,
            'Sepet düğmesinin erişilebilir adı ürün sayısını içermeli.',
        );
        $this->assertStringContainsString(
            'ürün',
            $label,
            'Sepet düğmesinin erişilebilir adı sayının birimini içermeli.',
        );
    }

    public function test_wishlist_indicator_accessible_name_includes_the_item_count(): void
    {
        $product = $this->publishedProductWithVariant(stock: 5);

        WishlistManager::add($product->id);

        $xpath = $this->parseHtml($this->get('/')->assertOk()->getContent());

        // Header'daki wishlist-indicator
        $wishlist = $this->firstNode($xpath, '//header//a[starts-with(@aria-label, "İstek Listem")]');

        $this->assertNotNull($wishlist, 'Header\'daki istek listesi göstergesi bulunamadı.');

        $label = (string) $wishlist->getAttribute('aria-label');

        $this->assertStringContainsString(
            '1',
            $label,
            'İstek listesi bağlantısının erişilebilir adı ürün sayısını içermeli.',
        );
        $this->assertStringContainsString(
            'ürün',
            $label,
            'İstek listesi bağlantısının erişilebilir adı sayının birimini içermeli.',
        );
    }

    public function test_cart_indicator_clears_its_count_when_the_cart_disappears(): void
    {
        $product = $this->publishedProductWithVariant(stock: 5);
        $variant = $product->variants->first();

        CartSession::setChannel($variant->product->channels()->where('handle', 'web')->first());
        CartSession::manager()->add($variant, 2);

        $component = Livewire::test(CartIndicator::class, ['uniqueId' => 'header']);

        $this->assertSame(2, $component->get('count'), 'Sepette iki ürün olmalı.');

        $lineId = (int) CartSession::current()->lines->first()->id;

        // Sepet başka bir sekmede temizlenir → göstergede bayat sayı kalmamalı.
        CartSession::forget();

        $component->call('removeLine', $lineId);

        $this->assertSame(
            0,
            $component->get('count'),
            'Sepet kaybolduğunda gösterge sayısı sıfırlanmalı; aksi halde erişilebilir '
            .'adda var olmayan ürünler bildirilir.',
        );
        $this->assertSame([], $component->get('lines'), 'Sepet satırları temizlenmeli.');

        $cart = $this->firstNode($this->parseHtml($component->html()), '//button[@id="cart-trigger-button-header"]');

        $this->assertNotNull($cart, 'Sepet göstergesi bulunamadı.');
        $this->assertSame(
            'Sepeti aç',
            $cart->getAttribute('aria-label'),
            'Sepet boşken erişilebilir ad ürün sayısı bildirmemeli.',
        );
    }

    private function parseHtml(string $html): DOMXPath
    {
        $document = new DOMDocument;

        // Alpine'ın `@` ile başlayan nitelikleri HTML ayrıştırıcı tarafından
        // düşürülür; denetim yapılabilsin diye `data-a11y-` önekiyle
        // yeniden adlandırılır.
        $html = preg_replace('/(\s)@([a-zA-Z][\w.:-]*)=/', '$1data-a11y-$2=', $html) ?? $html;

        $previous = libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="utf-8" ?>'.$html, LIBXML_NOWARNING | LIBXML_NOERROR);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        return new DOMXPath($document);
    }

    private function firstNode(DOMXPath $xpath, string $query): ?DOMElement
    {
        $nodes = $xpath->query($query);

        if ($nodes === false || $nodes->length === 0) {
            return null;
        }

        $node = $nodes->item(0);

        return $node instanceof DOMElement ? $node : null;
    }
}
