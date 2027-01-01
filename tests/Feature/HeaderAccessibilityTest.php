<?php

namespace Tests\Feature;

use App\Models\User;
use DOMDocument;
use DOMElement;
use DOMXPath;
use Lunar\Models\Collection;
use Lunar\Models\Language;
use Tests\Concerns\SeedsLunarDefaults;
use Tests\TestCase;

/**
 * Header'ın erişilebilirlik sözleşmesini doğrular.
 *
 * Kapsam: üyelik menüsünde Escape ile kapatma ve odak geri alma
 * (WCAG 2.1.1 / 2.4.3), ikon-only düğmelerde 44×44px dokunma hedefi
 * (WCAG 2.5.5) ve sekme sırasının görsel sırayla eşleşmesi (WCAG 2.4.3).
 */
class HeaderAccessibilityTest extends TestCase
{
    use SeedsLunarDefaults;

    /**
     * Tema düğmesinin etiketi Alpine ile bağlı (`:aria-label`), bu yüzden
     * statik `aria-label` üzerinden bulunamaz.
     */
    private const THEME_BUTTON = '//button[contains(@*[name()=":aria-label"], "temaya geç")]';

    protected function setUp(): void
    {
        parent::setUp();

        // Header'daki `livewire:storefront.cart-indicator` bileşeni Lunar'ın
        // varsayılan para birimi / dil / kanal kayıtlarına bağlıdır.
        $this->seedLunarDefaults();
    }

    public function test_authenticated_user_dropdown_closes_on_escape_and_restores_focus(): void
    {
        $user = User::factory()->create();

        $xpath = $this->parseHtml(
            $this->actingAs($user)->get('/')->assertOk()->getContent(),
        );

        $trigger = $this->firstNode($xpath, '//button[@aria-controls="user-dropdown"]');

        $this->assertNotNull($trigger, 'Üyelik menüsü tetikleyicisi bulunamadı.');

        $escape = $trigger->getAttribute('data-a11y-keydown.escape.window');

        $this->assertNotNull(
            $escape,
            'Giriş yapmış kullanıcının menüsünde Escape işleyicisi olmalı.',
        );
        $this->assertStringContainsString(
            'open = false',
            $escape,
            'Escape menüyü kapatmalı.',
        );
        $this->assertStringContainsString(
            'focus()',
            $escape,
            'Escape odağı menü tetikleyicisine döndürmeli.',
        );
    }

    public function test_user_dropdown_escape_does_not_steal_focus_when_closed(): void
    {
        $user = User::factory()->create();

        $xpath = $this->parseHtml(
            $this->actingAs($user)->get('/')->assertOk()->getContent(),
        );

        $trigger = $this->firstNode($xpath, '//button[@aria-controls="user-dropdown"]');

        $this->assertNotNull($trigger, 'Üyelik menüsü tetikleyicisi bulunamadı.');

        // Menü kapalıyken Escape odak bağlamadan çalışmalı; aksi halde
        // sayfanın herhangi bir yerinde Escape odakı tetikleyiciye çeker.
        $this->assertStringContainsString(
            'if (open)',
            $trigger->getAttribute('data-a11y-keydown.escape.window'),
            'Escape işleyicisi yalnızca menü açıkken odak çalmalı.',
        );
    }

    public function test_guest_dropdown_escape_closes_the_menu_and_restores_focus(): void
    {
        $xpath = $this->parseHtml($this->get('/')->assertOk()->getContent());

        $trigger = $this->firstNode($xpath, '//button[@aria-controls="guest-auth-dropdown"]');

        $this->assertNotNull($trigger, 'Misafir menüsü tetikleyicisi bulunamadı.');

        $escape = $trigger->getAttribute('data-a11y-keydown.escape.window');

        $this->assertNotNull($escape, 'Misafir menüsünde Escape işleyicisi olmalı.');
        $this->assertStringContainsString('if (open)', $escape);
        $this->assertStringContainsString('focus()', $escape);
    }

    public function test_user_dropdown_escape_restores_focus_to_the_user_trigger(): void
    {
        $user = User::factory()->create();

        $xpath = $this->parseHtml(
            $this->actingAs($user)->get('/')->assertOk()->getContent(),
        );

        $trigger = $this->firstNode($xpath, '//button[@aria-controls="user-dropdown"]');

        $this->assertNotNull($trigger, 'Üyelik menüsü tetikleyicisi bulunamadı.');

        // Odakın tam olarak nereye döndüğü önemlidir: tetikleyici dışındaki
        // bir hedefe (ör. `document.body`) odaklanmak menüyü kullanılamaz
        // bırakır (WCAG 2.4.3).
        $this->assertStringContainsString(
            '$refs.userTrigger.focus()',
            (string) $trigger->getAttribute('data-a11y-keydown.escape.window'),
            'Escape odağı tam olarak kullanıcı menüsü tetikleyicisine döndürmeli.',
        );
    }

    public function test_guest_dropdown_escape_restores_focus_to_the_guest_trigger(): void
    {
        $xpath = $this->parseHtml($this->get('/')->assertOk()->getContent());

        $trigger = $this->firstNode($xpath, '//button[@aria-controls="guest-auth-dropdown"]');

        $this->assertNotNull($trigger, 'Misafir menüsü tetikleyicisi bulunamadı.');

        $this->assertStringContainsString(
            '$refs.guestTrigger.focus()',
            (string) $trigger->getAttribute('data-a11y-keydown.escape.window'),
            'Escape odağı tam olarak misafir menüsü tetikleyicisine döndürmeli.',
        );
    }

    public function test_icon_only_header_buttons_have_44px_touch_targets(): void
    {
        $xpath = $this->parseHtml($this->get('/')->assertOk()->getContent());

        // 44px = 2.75rem = Tailwind `h-11 w-11` (veya `min-h-[44px] min-w-[44px]`).
        // Arama kutusu artık geniş bir input alanı olduğu için ikon-buton testinden çıkarılmıştır.
        foreach ([
            '//button[@id="mobile-menu-trigger"]' => ['h-11', 'w-11', 'Hamburger menü düğmesi'],
            self::THEME_BUTTON => ['h-11', 'w-11', 'Tema düğmesi'],
            '//button[@aria-controls="guest-auth-dropdown"]' => ['h-11', null, 'Misafir menü düğmesi'],
            '//button[@id="cart-trigger-button-header"]' => ['min-h-[44px]', 'min-w-[44px]', 'Sepet göstergesi (header)'],
        ] as $query => [$height, $width, $label]) {
            $button = $this->firstNode($xpath, $query);

            $this->assertNotNull($button, $label.' bulunamadı.');
            $this->assertStringContainsString(
                $height,
                $button->getAttribute('class'),
                $label.' 44px yüksekliğinde olmalı ('.$height.').',
            );

            if ($width !== null) {
                $this->assertStringContainsString(
                    $width,
                    $button->getAttribute('class'),
                    $label.' 44px genişliğinde olmalı ('.$width.').',
                );
            }
        }
    }

    public function test_icon_only_header_buttons_have_hover_background(): void
    {
        $xpath = $this->parseHtml($this->get('/')->assertOk()->getContent());

        foreach ([
            '//button[@id="mobile-menu-trigger"]' => 'Hamburger menü düğmesi',
            self::THEME_BUTTON => 'Tema düğmesi',
        ] as $query => $label) {
            $button = $this->firstNode($xpath, $query);

            $this->assertNotNull($button, $label.' bulunamadı.');
            $this->assertStringContainsString(
                'hover:bg-slate-100',
                $button->getAttribute('class'),
                $label.' fare üzerine gelindiğinde görünür bir arka plan almalı.',
            );
            $this->assertStringContainsString(
                'dark:hover:bg-slate-800',
                $button->getAttribute('class'),
                $label.' koyu temada da arka plan almalı.',
            );
        }
    }

    public function test_mobile_top_row_not_inside_hidden_ancestor(): void
    {
        $xpath = $this->parseHtml($this->get('/')->assertOk()->getContent());

        // Mobil üst satır (lg:hidden) - logo, arama, hamburger
        $mobileTopRow = $this->firstNode($xpath, '//header//div[contains(concat(" ", normalize-space(@class), " "), " lg:hidden ") and contains(concat(" ", normalize-space(@class), " "), " flex ") and .//button[@id="mobile-menu-trigger"]]');

        $this->assertNotNull($mobileTopRow, 'Mobil üst satır (logo + arama + hamburger) bulunamadı.');

        // Mobil üst satırın `hidden` sınıfı taşıyan bir atası (ancestor) OLMAYIYI doğrula.
        // XPath: `lg:hidden` kapsayıcısının `hidden` sınıflı bir ebeveyni var mı?
        $hasHiddenAncestor = $xpath->evaluate('boolean(//header//div[contains(concat(" ", normalize-space(@class), " "), " lg:hidden ") and contains(concat(" ", normalize-space(@class), " "), " flex ") and .//button[@id="mobile-menu-trigger"]]/ancestor::*[contains(concat(" ", normalize-space(@class), " "), " hidden ")][not(self::div[contains(concat(" ", normalize-space(@class), " "), " lg:hidden ")])])');

        $this->assertFalse(
            $hasHiddenAncestor,
            'Mobil üst satır (lg:hidden) bir `hidden` atası içinde olmamalı; aksi halde mobilde gizlenir.'
        );

        // Mobil satır içinde logo, arama input'u ve hamburger butonu varsa doğru render edilmiş demektir.
        // Logo link'i `url('/')` üretir, tam URL olabilir; aria-label ile bul.
        $logo = $this->firstNode($xpath, '//header//div[contains(concat(" ", normalize-space(@class), " "), " lg:hidden ") and contains(concat(" ", normalize-space(@class), " "), " flex ") and .//button[@id="mobile-menu-trigger"]]//a[@aria-label="ExportDepo ana sayfa"]');
        $this->assertNotNull($logo, 'Mobil üst satırda logo (link) bulunamadı.');

        $searchInput = $this->firstNode($xpath, '//header//div[contains(concat(" ", normalize-space(@class), " "), " lg:hidden ") and contains(concat(" ", normalize-space(@class), " "), " flex ") and .//button[@id="mobile-menu-trigger"]]//input[@name="q"]');
        $this->assertNotNull($searchInput, 'Mobil üst satırda satır içi arama input\'u bulunamadı.');

        $hamburger = $this->firstNode($xpath, '//header//div[contains(concat(" ", normalize-space(@class), " "), " lg:hidden ") and contains(concat(" ", normalize-space(@class), " "), " flex ") and .//button[@id="mobile-menu-trigger"]]//button[@id="mobile-menu-trigger"]');
        $this->assertNotNull($hamburger, 'Mobil üst satırda hamburger butonu bulunamadı.');
    }

    public function test_catalog_pages_show_back_button_instead_of_logo_on_mobile(): void
    {
        // /urunler sayfasında
        $xpath = $this->parseHtml($this->get('/urunler')->assertOk()->getContent());

        $mobileTopRow = $this->firstNode($xpath, '//header//div[contains(concat(" ", normalize-space(@class), " "), " lg:hidden ") and contains(concat(" ", normalize-space(@class), " "), " flex ") and .//button[@id="mobile-menu-trigger"]]');
        $this->assertNotNull($mobileTopRow, 'Mobil üst satır /urunler sayfasında bulunamadı.');

        // Geri butonu olmalı (aria-label="Geri dön")
        $backButton = $this->firstNode($xpath, '//header//div[contains(concat(" ", normalize-space(@class), " "), " lg:hidden ") and contains(concat(" ", normalize-space(@class), " "), " flex ") and .//button[@id="mobile-menu-trigger"]]//button[@aria-label="Geri dön"]');
        $this->assertNotNull($backButton, 'Katalog sayfasında mobil üst satırda "Geri dön" butonu bulunamadı.');

        // Logo linki OLMAYACAK
        $logo = $this->firstNode($xpath, '//header//div[contains(concat(" ", normalize-space(@class), " "), " lg:hidden ") and contains(concat(" ", normalize-space(@class), " "), " flex ") and .//button[@id="mobile-menu-trigger"]]//a[@aria-label="ExportDepo ana sayfa"]');
        $this->assertNull($logo, 'Katalog sayfasında mobil üst satırda logo olmamalı.');

        // Arama input'u ve hamburger hala olmalı
        $searchInput = $this->firstNode($xpath, '//header//div[contains(concat(" ", normalize-space(@class), " "), " lg:hidden ") and contains(concat(" ", normalize-space(@class), " "), " flex ") and .//button[@id="mobile-menu-trigger"]]//input[@name="q"]');
        $this->assertNotNull($searchInput, 'Katalog sayfasında mobil üst satırda arama input\'u bulunamadı.');

        $hamburger = $this->firstNode($xpath, '//header//div[contains(concat(" ", normalize-space(@class), " "), " lg:hidden ") and contains(concat(" ", normalize-space(@class), " "), " flex ") and .//button[@id="mobile-menu-trigger"]]//button[@id="mobile-menu-trigger"]');
        $this->assertNotNull($hamburger, 'Katalog sayfasında mobil üst satırda hamburger butonu bulunamadı.');

        // /koleksiyon/test-koleksiyon sayfasında da aynı davranış (collection oluştur)
        $language = Language::factory()->create(['code' => 'tr-'.uniqid(), 'default' => true]);
        $collection = Collection::factory()->create();
        $collection->urls()->create(['language_id' => $language->id, 'slug' => 'test-koleksiyon', 'default' => true]);

        $xpath = $this->parseHtml($this->get('/koleksiyon/test-koleksiyon')->assertOk()->getContent());

        $mobileTopRow = $this->firstNode($xpath, '//header//div[contains(concat(" ", normalize-space(@class), " "), " lg:hidden ") and contains(concat(" ", normalize-space(@class), " "), " flex ") and .//button[@id="mobile-menu-trigger"]]');
        $this->assertNotNull($mobileTopRow, 'Mobil üst satır /koleksiyon/test-koleksiyon sayfasında bulunamadı.');

        $backButton = $this->firstNode($xpath, '//header//div[contains(concat(" ", normalize-space(@class), " "), " lg:hidden ") and contains(concat(" ", normalize-space(@class), " "), " flex ") and .//button[@id="mobile-menu-trigger"]]//button[@aria-label="Geri dön"]');
        $this->assertNotNull($backButton, 'Koleksiyon sayfasında mobil üst satırda "Geri dön" butonu bulunamadı.');

        $logo = $this->firstNode($xpath, '//header//div[contains(concat(" ", normalize-space(@class), " "), " lg:hidden ") and contains(concat(" ", normalize-space(@class), " "), " flex ") and .//button[@id="mobile-menu-trigger"]]//a[@aria-label="ExportDepo ana sayfa"]');
        $this->assertNull($logo, 'Koleksiyon sayfasında mobil üst satırda logo olmamalı.');
    }

    public function test_catalog_pages_hide_mobile_category_navigation(): void
    {
        // /urunler sayfasında mobil kategori navigasyonu (hap menüsü) gizli olmalı
        $xpath = $this->parseHtml($this->get('/urunler')->assertOk()->getContent());

        // aria-label="Mobil kategori navigasyonu" olan nav elementi OLMAYACAK
        $mobileCategoryNav = $this->firstNode($xpath, '//nav[@aria-label="Mobil kategori navigasyonu"]');
        $this->assertNull($mobileCategoryNav, 'Katalog sayfasında mobil kategori navigasyonu (hap menüsü) gizli olmalı.');

        // Ana sayfada ise görünür olmalı
        $xpath = $this->parseHtml($this->get('/')->assertOk()->getContent());

        $mobileCategoryNav = $this->firstNode($xpath, '//nav[@aria-label="Mobil kategori navigasyonu"]');
        $this->assertNotNull($mobileCategoryNav, 'Ana sayfada mobil kategori navigasyonu (hap menüsü) görünür olmalı.');

        // Hap butonları da olmalı - contains ile metin kontrolü (encoding güvenli)
        $urunlerPill = $this->firstNode($xpath, '//nav[@aria-label="Mobil kategori navigasyonu"]//a[contains(text(), "Ürünler")]');
        $this->assertNotNull($urunlerPill, 'Ana sayfada mobil kategori navigasyonunda "Ürünler" hap butonu olmalı.');
    }

    public function test_home_page_shows_logo_and_mobile_category_navigation(): void
    {
        $xpath = $this->parseHtml($this->get('/')->assertOk()->getContent());

        // Mobil üst satırda logo olmalı
        $mobileTopRow = $this->firstNode($xpath, '//header//div[contains(concat(" ", normalize-space(@class), " "), " lg:hidden ") and contains(concat(" ", normalize-space(@class), " "), " flex ") and .//button[@id="mobile-menu-trigger"]]');
        $this->assertNotNull($mobileTopRow, 'Mobil üst satır ana sayfada bulunamadı.');

        $logo = $this->firstNode($xpath, '//header//div[contains(concat(" ", normalize-space(@class), " "), " lg:hidden ") and contains(concat(" ", normalize-space(@class), " "), " flex ") and .//button[@id="mobile-menu-trigger"]]//a[@aria-label="ExportDepo ana sayfa"]');
        $this->assertNotNull($logo, 'Ana sayfada mobil üst satırda logo (link) bulunamadı.');

        // Geri butonu OLMAYACAK
        $backButton = $this->firstNode($xpath, '//header//div[contains(concat(" ", normalize-space(@class), " "), " lg:hidden ") and contains(concat(" ", normalize-space(@class), " "), " flex ") and .//button[@id="mobile-menu-trigger"]]//button[@aria-label="Geri dön"]');
        $this->assertNull($backButton, 'Ana sayfada mobil üst satırda "Geri dön" butonu olmamalı.');

        // Mobil kategori navigasyonu görünür olmalı
        $mobileCategoryNav = $this->firstNode($xpath, '//nav[@aria-label="Mobil kategori navigasyonu"]');
        $this->assertNotNull($mobileCategoryNav, 'Ana sayfada mobil kategori navigasyonu (hap menüsü) görünür olmalı.');
    }

    public function test_header_tab_order_matches_visual_order(): void
    {
        $xpath = $this->parseHtml($this->get('/')->assertOk()->getContent());

        // Masaüstü grid kapsayıcısı (hidden lg:grid ... - artık h-14 mobil satırda ayrı).
        $grid = $this->firstNode($xpath, '//header//div[contains(concat(" ", normalize-space(@class), " "), " hidden ") and contains(concat(" ", normalize-space(@class), " "), " lg:grid ")]');

        $this->assertNotNull($grid, 'Masaüstü grid kapsayıcısı bulunamadı.');

        // Masaüstü sekme sırası: yalnızca lg ve üzerinde görünen öğeler.
        // Mobil özel öğeler (lg:hidden kapsayıcının içindekiler) hariç tutulur.
        // XPath: odaklanabilir öğelerden, `lg:hidden` sınıflı bir atası OLMAYANları seç.
        $focusableQuery = './/a[@href][not(ancestor::*[contains(concat(" ", normalize-space(@class), " "), " lg:hidden ")])]'
            .' | .//button[not(@disabled)][not(ancestor::*[contains(concat(" ", normalize-space(@class), " "), " lg:hidden ")])]'
            .' | .//*[@tabindex and @tabindex != "-1"][not(ancestor::*[contains(concat(" ", normalize-space(@class), " "), " lg:hidden ")])]';

        $focusable = $xpath->query($focusableQuery, $grid);

        $labels = [];

        foreach ($focusable as $node) {
            if (! $node instanceof DOMElement) {
                continue;
            }

            // Kapalıyken `x-show` ile gizlenen yüzeyler (sepet önizleme kartı,
            // sepet çekmecesi, üyelik menüleri) statik HTML'de bulunur ama
            // sekme sırasına girmez.
            if ($this->isInsideHiddenSurface($node)) {
                continue;
            }

            $labels[] = match (true) {
                $node->getAttribute('id') !== '' => $node->getAttribute('id'),
                $node->getAttribute('aria-label') !== '' => $node->getAttribute('aria-label'),
                $node->getAttribute(':aria-label') !== '' => 'tema',
                default => trim($node->textContent),
            };
        }

        // Beklenen sıra (masaüstü): logo → masaüstü arama submit butonu → tema →
        // istek listesi → sepet → kullanıcı menüsü.
        // Not: mobil menü tetikleyicisi (hamburger) artık mobil üst satırda (lg:hidden)
        // yer alıyor; masaüstünde görünmediği için sekme sırasına girmez.
        // İstek listesi ve sepet artık masaüstünde (md:inline-flex) tekrar header'da görünür.
        // Mobilde (md:hidden) gizli olurlar, mobil-dock'ta yer alırlar.
        // Masaüstü arama formu: <input type="search"> (tabindex yok, odaklanmaz) + submit butonu (büyüteç ikonlu, aria-label="Ara").
        // Mobil inline arama formu (md:hidden) masaüstünde gizlidir, sekme sırasına girmez.
        $expected = [
            'ExportDepo ana sayfa',
            'Ara',                              // masaüstü arama submit butonu
            'tema',
            'İstek Listem',                     // wishlist-indicator (md:inline-flex)
            'cart-trigger-button-header',       // cart-indicator uniqueId=header (md:inline-flex)
            'Giriş ve üyelik seçenekleri',
        ];

        $this->assertSame(
            $expected,
            $labels,
            'Header sekme sırası görsel sırayla eşleşmeli.',
        );
    }

    /**
     * Düğme, `x-show` ile gizlenen bir yüzeyin içinde mi?
     */
    private function isInsideHiddenSurface(DOMElement $node): bool
    {
        $hidden = [
            'cart-drawer',
            'header-cart-popup-header',
            'header-cart-popup-mobile',
            'guest-auth-dropdown',
            'user-dropdown',
        ];

        for ($parent = $node->parentNode; $parent instanceof DOMElement; $parent = $parent->parentNode) {
            if (in_array($parent->getAttribute('id'), $hidden, true)) {
                return true;
            }
        }

        return false;
    }

    private function parseHtml(string $html): DOMXPath
    {
        $document = new DOMDocument;

        // Alpine'ın `@` ile başlayan nitelikleri (`:focusin` gibi) HTML
        // ayrıştırıcı tarafından düşürülür; denetim yapılabilsin diye
        // nitelik adları geçici olarak `data-a11y-` önekiyle yeniden adlandırılır.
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
