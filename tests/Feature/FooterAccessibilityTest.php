<?php

namespace Tests\Feature;

use DOMDocument;
use DOMElement;
use DOMXPath;
use Tests\Concerns\SeedsLunarDefaults;
use Tests\TestCase;

/**
 * Footer bileşeninin erişilebilirlik sözleşmesini doğrular.
 *
 * Kapsam: mobil üst-sol yatay ikon kapsülü (role="tablist", aria-orientation="horizontal")
 * ve sekme panellerinin ARIA öznitelikleri, klavye navigasyonu
 * (ArrowRight/ArrowLeft/Home/End), 44px dokunma hedefleri,
 * ikonlu etiketsiz düğmeler (aria-label + title), masaüstü düzeninin korunması
 * ve mobile-dock çakışma koruması (pb-24/md:pb-8).
 */
class FooterAccessibilityTest extends TestCase
{
    use SeedsLunarDefaults;

    protected function setUp(): void
    {
        parent::setUp();

        // Footer'daki bileşenler (newsletter, cart-indicator vb.) Lunar'ın
        // varsayılan para birimi / dil / kanal kayıtlarına bağlıdır.
        $this->seedLunarDefaults();
    }

    public function test_footer_root_has_mobile_dock_collision_protection(): void
    {
        $xpath = $this->parseHtml($this->get('/')->assertOk()->getContent());

        $footer = $this->firstNode($xpath, '//footer');

        $this->assertNotNull($footer, '<footer> elementi bulunamadı.');

        $classes = $footer->getAttribute('class');

        $this->assertStringContainsString(
            'pb-24',
            $classes,
            'Footer mobile-dock çakışma koruması için pb-24 sınıfını taşımalı.'
        );

        $this->assertStringContainsString(
            'md:pb-8',
            $classes,
            'Footer masaüstünde azaltılmış padding için md:pb-8 sınıfını taşımalı.'
        );
    }

    public function test_footer_has_horizontal_tablist_full_width_on_mobile(): void
    {
        $xpath = $this->parseHtml($this->get('/')->assertOk()->getContent());

        $tablist = $this->firstNode($xpath, '//footer//nav[@role="tablist"]');

        $this->assertNotNull($tablist, 'role="tablist" taşıyan nav elementi bulunamadı.');

        // Yatay yönelim
        $this->assertEquals(
            'horizontal',
            $tablist->getAttribute('aria-orientation'),
            'tablist aria-orientation="horizontal" olmalı (mobil yatay kapsül).'
        );

        // liquid-glass-card stili, tam genişlikte 3 eşit sütun grid, kompakt boşluk
        $this->assertStringContainsString(
            'liquid-glass-card',
            $tablist->getAttribute('class'),
            'tablist liquid-glass-card stilinde olmalı.'
        );
        $this->assertStringContainsString(
            'grid',
            $tablist->getAttribute('class'),
            'tablist grid düzeninde olmalı.'
        );
        $this->assertStringContainsString(
            'w-full',
            $tablist->getAttribute('class'),
            'tablist w-full (tam genişlik) olmalı.'
        );
        $this->assertStringContainsString(
            'grid-cols-3',
            $tablist->getAttribute('class'),
            'tablist 3 eşit sütun (grid-cols-3) olmalı.'
        );
        $this->assertStringContainsString(
            'items-center',
            $tablist->getAttribute('class'),
            'tablist dikeyde ortalı (items-center) olmalı.'
        );
        $this->assertStringContainsString(
            'gap-1',
            $tablist->getAttribute('class'),
            'tablist gap-1 (kompakt boşluk) olmalı.'
        );
        $this->assertStringContainsString(
            'p-1',
            $tablist->getAttribute('class'),
            'tablist p-1 (kompakt padding) olmalı.'
        );
        $this->assertStringContainsString(
            'rounded-2xl',
            $tablist->getAttribute('class'),
            'tablist rounded-2xl olmalı.'
        );

        // md:hidden wrapper div üzerinde (tablist'in parent'ında)
        $wrapper = $tablist->parentNode;
        $this->assertInstanceOf(DOMElement::class, $wrapper, 'tablist bir wrapper div içinde olmalı.');
        $this->assertStringContainsString(
            'md:hidden',
            $wrapper->getAttribute('class'),
            'tablist wrapper md:hidden olmalı (sadece mobilde görünür).'
        );
    }

    public function test_footer_tablist_wrapper_has_correct_padding(): void
    {
        $xpath = $this->parseHtml($this->get('/')->assertOk()->getContent());

        // tablist'i içeren wrapper div: px-3 pt-3 pb-0 md:hidden
        $wrapper = $this->firstNode($xpath, '//footer//div[contains(@class, "px-3") and contains(@class, "pt-3") and contains(@class, "pb-0") and contains(@class, "md:hidden")]');
        $this->assertNotNull($wrapper, 'tablist wrapper (px-3 pt-3 pb-0 md:hidden) bulunamadı.');

        // wrapper'ın içinde tablist olmalı
        $tablist = $this->firstNode($xpath, './/nav[@role="tablist"]', $wrapper);
        $this->assertNotNull($tablist, 'wrapper içinde role="tablist" olmalı.');
    }

    public function test_footer_has_three_icon_only_tabs(): void
    {
        $xpath = $this->parseHtml($this->get('/')->assertOk()->getContent());

        $tablist = $this->firstNode($xpath, '//footer//nav[@role="tablist"]');
        $this->assertNotNull($tablist);

        $tabs = $xpath->query('.//button[@role="tab"]', $tablist);

        $this->assertEquals(3, $tabs->length, 'Sekme çubuğunda tam 3 adet role="tab" düğmesi olmalı.');

        // DOM sırası: soldan sağa 3 -> 2 -> 1 (İletişim & Menü -> Bülten & Takip -> Güvence)
        $expectedIds = ['footer-tab-3', 'footer-tab-2', 'footer-tab-1'];
        $expectedControls = ['footer-tabpanel-3', 'footer-tabpanel-2', 'footer-tabpanel-1'];
        $expectedLabels = [
            'storefront.footer.tabs.contact_menu' => ['İletişim & Menü', 'Contact & Menu'],
            'storefront.footer.tabs.services' => ['Bülten & Takip', 'News & Track'],
            'storefront.footer.tabs.trust' => ['Güvence', 'Assurance'],
        ];

        foreach ($tabs as $index => $tab) {
            if (! $tab instanceof DOMElement) {
                continue;
            }

            $this->assertEquals(
                $expectedIds[$index],
                $tab->getAttribute('id'),
                "Sekme #{$index} id='{$expectedIds[$index]}' olmalı (DOM sırası 3-2-1)."
            );

            $this->assertEquals(
                $expectedControls[$index],
                $tab->getAttribute('aria-controls'),
                "Sekme #{$index} aria-controls='{$expectedControls[$index]}' olmalı."
            );

            // 44px yükseklik, tam genişlik (w-full)
            $this->assertStringContainsString(
                'h-11',
                $tab->getAttribute('class'),
                "Sekme #{$index} h-11 (44px yükseklik) sınıfını taşımalı."
            );
            $this->assertStringContainsString(
                'w-full',
                $tab->getAttribute('class'),
                "Sekme #{$index} w-full (sütun genişliğini doldurur) sınıfını taşımalı."
            );

            // NO relative positioning (underline indicator removed)
            $this->assertStringNotContainsString(
                'relative',
                $tab->getAttribute('class'),
                "Sekme #{$index} relative positioning TASIMAMALI (alt vurgu kaldırıldı)."
            );

            // Etiketsiz: görünür <span> metni YOK, sadece aria-label ve title
            $visibleText = trim($tab->textContent);
            $this->assertEquals(
                '',
                $visibleText,
                "Sekme #{$index} etiketsiz olmalı (görünür metin içermemeli), sadece aria-label/title taşımalı."
            );

            // aria-label ve title çeviri anahtarından gelmeli
            $ariaLabel = $tab->getAttribute('aria-label');
            $title = $tab->getAttribute('title');

            $this->assertNotNull($ariaLabel, "Sekme #{$index} aria-label taşımalı.");
            $this->assertNotNull($title, "Sekme #{$index} title taşımalı.");
            $this->assertEquals($ariaLabel, $title, "Sekme #{$index} aria-label ve title eşleşmeli.");

            // Çeviri değerlerinden biri olmalı
            $labelKey = array_keys($expectedLabels)[$index];
            $expectedValues = $expectedLabels[$labelKey];
            $this->assertTrue(
                in_array($ariaLabel, $expectedValues, true),
                "Sekme #{$index} aria-label çeviri anahtarından gelmeli (beklenen: ".implode(' / ', $expectedValues).').'
            );

            // İkon SVG içermeli, sarmalayıcı span h-6 w-6 shrink-0 sınıflarını taşımalı (büyütülmüş)
            $iconSpan = $xpath->query('.//span[contains(@class, "h-6") and contains(@class, "w-6") and contains(@class, "shrink-0")]', $tab);
            $this->assertEquals(1, $iconSpan->length, "Sekme #{$index} içinde h-6 w-6 shrink-0 sınıflı ikon sarmalayıcı olmalı.");

            // ALT VURGU GÖSTERGESİ OLMAMALI (bottom-1, h-0.5, inset-x-3 ile ara)
            $underline = $xpath->query('.//span[contains(@class, "absolute") and contains(@class, "inset-x-3") and contains(@class, "bottom-1") and contains(@class, "h-0.5") and contains(@class, "rounded-full") and @aria-hidden="true"]', $tab);
            $this->assertEquals(0, $underline->length, "Sekme #{$index} içinde alt vurgu göstergesi (aria-hidden=true, bottom-1, inset-x-3) OLMAYAN. Alt çizgi kaldırıldı.");

            if ($iconSpan->length > 0) {
                $spanEl = $iconSpan->item(0);
                if ($spanEl instanceof DOMElement) {
                    // SVG varsa aria-hidden="true" olmalı
                    $svg = $xpath->query('.//svg', $spanEl);
                    $this->assertEquals(1, $svg->length, 'İkon sarmalayıcısı içinde SVG olmalı.');
                    if ($svg->length > 0) {
                        $svgEl = $svg->item(0);
                        if ($svgEl instanceof DOMElement) {
                            $this->assertEquals('true', $svgEl->getAttribute('aria-hidden'), 'SVG aria-hidden="true" olmalı (dekoratif ikon).');
                        }
                    }
                }
            }
        }
    }

    public function test_tabpanels_have_correct_aria_attributes(): void
    {
        $xpath = $this->parseHtml($this->get('/')->assertOk()->getContent());

        $expectedPanels = [
            ['id' => 'footer-tabpanel-1', 'labelledby' => 'footer-tab-1'],
            ['id' => 'footer-tabpanel-2', 'labelledby' => 'footer-tab-2'],
            ['id' => 'footer-tabpanel-3', 'labelledby' => 'footer-tab-3'],
        ];

        foreach ($expectedPanels as $panel) {
            $tabpanel = $this->firstNode($xpath, "//footer//div[@role='tabpanel' and @id='{$panel['id']}']");

            $this->assertNotNull($tabpanel, "role='tabpanel' ve id='{$panel['id']}' olan panel bulunamadı.");

            $this->assertEquals(
                'tabpanel',
                $tabpanel->getAttribute('role'),
                "Panel {$panel['id']} role='tabpanel' olmalı."
            );

            $this->assertEquals(
                $panel['labelledby'],
                $tabpanel->getAttribute('aria-labelledby'),
                "Panel {$panel['id']} aria-labelledby='{$panel['labelledby']}' olmalı."
            );
        }
    }

    public function test_default_active_tab_is_first_panel(): void
    {
        $xpath = $this->parseHtml($this->get('/')->assertOk()->getContent());

        // Tab 3 (İletişim & Menü) varsayılan aktif olmalı (activeTab: 3)
        $tab3 = $this->firstNode($xpath, "//footer//button[@role='tab' and @id='footer-tab-3']");

        $this->assertNotNull($tab3, 'Tab 3 bulunamadı.');

        // Alpine binding - activeTab === 3
        $ariaSelected3 = $tab3->getAttribute('aria-selected') ?: $tab3->getAttribute(':aria-selected') ?: $tab3->getAttribute('data-a11y-aria-selected');
        $this->assertStringContainsString(
            'activeTab === 3',
            $ariaSelected3 ?? '',
            'Tab 3 :aria-selected binding\'i activeTab === 3 içermeli (varsayılan açık).'
        );

        // Tab 3 :tabindex="0" (aktif), diğerleri -1
        $tabindex3 = $tab3->getAttribute('tabindex') ?: $tab3->getAttribute(':tabindex') ?: $tab3->getAttribute('data-a11y-tabindex');
        $this->assertStringContainsString(
            'activeTab === 3 ? 0 : -1',
            $tabindex3 ?? '',
            'Tab 3 :tabindex binding\'i aktifken 0, pasifken -1 olmalı.'
        );

        // Tab 1 ve Tab 2 pasif binding'leri
        foreach (['footer-tab-1', 'footer-tab-2'] as $tabId) {
            $tab = $this->firstNode($xpath, "//footer//button[@role='tab' and @id='{$tabId}']");

            $this->assertNotNull($tab, "{$tabId} bulunamadı.");

            $ariaSelected = $tab->getAttribute('aria-selected') ?: $tab->getAttribute(':aria-selected') ?: $tab->getAttribute('data-a11y-aria-selected');
            $this->assertStringContainsString(
                'activeTab ===',
                $ariaSelected ?? '',
                "{$tabId} :aria-selected binding'i activeTab karşılaştırması içermeli."
            );
        }

        // Panel 3 görünür (block), Panel 1 ve 2 gizli (hidden md:block) - :class object syntax ile
        $panel3 = $this->firstNode($xpath, "//footer//div[@role='tabpanel' and @id='footer-tabpanel-3']");
        $panel1 = $this->firstNode($xpath, "//footer//div[@role='tabpanel' and @id='footer-tabpanel-1']");
        $panel2 = $this->firstNode($xpath, "//footer//div[@role='tabpanel' and @id='footer-tabpanel-2']");

        $this->assertNotNull($panel1);
        $this->assertNotNull($panel2);
        $this->assertNotNull($panel3);

        // Panel 3 aktif - :class binding'i activeTab === 3 için block
        $this->assertStringContainsString(
            'activeTab === 3',
            $panel3->getAttribute(':class') ?? $panel3->getAttribute('data-a11y-class') ?? '',
            'Panel 3 :class binding\'i activeTab === 3 için block içermeli (varsayılan açık).'
        );
        $this->assertStringContainsString(
            'activeTab !== 3',
            $panel3->getAttribute(':class') ?? $panel3->getAttribute('data-a11y-class') ?? '',
            'Panel 3 :class binding\'i activeTab !== 3 için hidden md:block içermeli.'
        );
    }

    public function test_tab_buttons_have_horizontal_keyboard_navigation_handlers(): void
    {
        $xpath = $this->parseHtml($this->get('/')->assertOk()->getContent());

        $tabs = $xpath->query('//footer//nav[@role="tablist"]//button[@role="tab"]');

        $this->assertEquals(3, $tabs->length, '3 adet sekme düğmesi olmalı.');

        foreach ($tabs as $tab) {
            if (! $tab instanceof DOMElement) {
                continue;
            }

            // Alpine keydown işleyicileri data-a11y- öneki ile render edilir
            $arrowRight = $tab->getAttribute('data-a11y-keydown.arrow-right.prevent');
            $arrowLeft = $tab->getAttribute('data-a11y-keydown.arrow-left.prevent');
            $home = $tab->getAttribute('data-a11y-keydown.home.prevent');
            $end = $tab->getAttribute('data-a11y-keydown.end.prevent');

            // Yatay navigasyon için arrow-right/arrow-left ZORUNLU -> moveTab(±1)
            $this->assertNotNull($arrowRight, 'ArrowRight keydown işleyicisi tanımlı olmalı (yatay navigasyon).');
            $this->assertNotNull($arrowLeft, 'ArrowLeft keydown işleyicisi tanımlı olmalı (yatay navigasyon).');

            $this->assertNotNull($home, 'Home keydown işleyicisi tanımlı olmalı.');
            $this->assertNotNull($end, 'End keydown işleyicisi tanımlı olmalı.');

            // moveTab veya selectTab çağrısı içermeli
            foreach ([$arrowRight, $arrowLeft, $home, $end] as $handler) {
                $this->assertTrue(
                    str_contains($handler ?? '', 'moveTab') || str_contains($handler ?? '', 'selectTab'),
                    'Tüm keydown işleyicileri moveTab veya selectTab çağrısı yapmalı.'
                );
            }

            // ArrowRight -> moveTab(1), ArrowLeft -> moveTab(-1)
            $this->assertStringContainsString('moveTab(1)', $arrowRight ?? '', 'ArrowRight moveTab(1) çağrısı yapmalı (sıra 3→2→1).');
            $this->assertStringContainsString('moveTab(-1)', $arrowLeft ?? '', 'ArrowLeft moveTab(-1) çağrısı yapmalı (sıra 1→2→3).');

            // Home -> selectTab(3) (ilk sekme 3), End -> selectTab(1) (son sekme 1)
            $this->assertStringContainsString('selectTab(3)', $home ?? '', 'Home selectTab(3) çağrısı yapmalı (ilk sekme 3).');
            $this->assertStringContainsString('selectTab(1)', $end ?? '', 'End selectTab(1) çağrısı yapmalı (son sekme 1).');
        }
    }

    public function test_tablist_has_aria_label_from_translation(): void
    {
        $xpath = $this->parseHtml($this->get('/')->assertOk()->getContent());

        $tablist = $this->firstNode($xpath, '//footer//nav[@role="tablist"]');

        $this->assertNotNull($tablist, 'role="tablist" bulunamadı.');

        $ariaLabel = $tablist->getAttribute('aria-label');

        $this->assertNotNull($ariaLabel, 'tablist aria-label taşımalı.');

        // Çeviri anahtarından gelmeli (TR: "Alt bilgi bölümleri", EN: "Footer sections")
        $this->assertTrue(
            in_array($ariaLabel, ['Alt bilgi bölümleri', 'Footer sections'], true),
            'aria-label çeviri anahtarından gelmeli (TR: "Alt bilgi bölümleri" veya EN: "Footer sections").'
        );
    }

    public function test_tab_active_styling_uses_class_object_syntax(): void
    {
        $xpath = $this->parseHtml($this->get('/')->assertOk()->getContent());

        $tabs = $xpath->query('//footer//nav[@role="tablist"]//button[@role="tab"]');

        foreach ($tabs as $tab) {
            if (! $tab instanceof DOMElement) {
                continue;
            }

            // :class object syntax ile aktif/pasif stil - statik class'ta renk sınıfları YOK
            $classAttr = $tab->getAttribute('class');
            $dynamicClass = $tab->getAttribute(':class') ?: $tab->getAttribute('data-a11y-class');

            // Statik class'ta motion-fast, h-11, w-full, rounded-xl, transition-colors olmalı (relative YOK - alt vurgu kaldırıldı)
            $this->assertStringContainsString('motion-fast', $classAttr);
            $this->assertStringContainsString('h-11', $classAttr);
            $this->assertStringContainsString('w-full', $classAttr);
            $this->assertStringContainsString('rounded-xl', $classAttr);
            $this->assertStringContainsString('transition-colors', $classAttr);
            $this->assertStringNotContainsString('relative', $classAttr, 'relative positioning TASIMAMALI (alt vurgu kaldırıldı).');

            // Statik class'ta bg-indigo, text-indigo, ring, hover:bg-slate YOK (bunlar :class'ta)
            $this->assertStringNotContainsString('bg-indigo-500/15', $classAttr, 'Aktif arka plan rengi statik class\'ta olmamalı (:class\'ta olmalı).');
            $this->assertStringNotContainsString('hover:bg-slate-100', $classAttr, 'Hover arka plan rengi statik class\'ta olmamalı (:class\'ta olmalı).');

            // :class object syntax varsa aktif/pasif koşulları içermeli
            if ($dynamicClass) {
                $this->assertStringContainsString('activeTab ===', $dynamicClass, ':class binding\'i activeTab koşulu içermeli.');
                $this->assertStringContainsString('bg-indigo-500/15', $dynamicClass, 'Aktif stil bg-indigo-500/15 içermeli.');
                $this->assertStringContainsString('ring-indigo-500/40', $dynamicClass, 'Aktif stil ring-indigo-500/40 içermeli.');
                $this->assertStringContainsString('hover:bg-slate-100', $dynamicClass, 'Pasif hover stil hover:bg-slate-100 içermeli.');
            }
        }
    }

    public function test_desktop_layout_preserved_no_mobile_tablist_on_md(): void
    {
        $xpath = $this->parseHtml($this->get('/')->assertOk()->getContent());

        // Masaüstünde (md:) tablist wrapper gizli olmalı (md:hidden), paneller hepsi görünür (md:block)
        $tablist = $this->firstNode($xpath, '//footer//nav[@role="tablist"]');
        $this->assertNotNull($tablist);

        // md:hidden wrapper div üzerinde (tablist'in parent'ında)
        $wrapper = $tablist->parentNode;
        $this->assertInstanceOf(DOMElement::class, $wrapper, 'tablist bir wrapper div içinde olmalı.');
        $this->assertStringContainsString('md:hidden', $wrapper->getAttribute('class'), 'Tablist wrapper md:hidden olmalı.');

        // Paneller masaüstünde hepsi görünür (md:block)
        for ($i = 1; $i <= 3; $i++) {
            $panel = $this->firstNode($xpath, "//footer//div[@role='tabpanel' and @id='footer-tabpanel-{$i}']");
            $this->assertNotNull($panel);

            // :class binding'inde activeTab !== N için 'hidden md:block' olmalı
            $dynamicClass = $panel->getAttribute(':class') ?: $panel->getAttribute('data-a11y-class');
            $this->assertStringContainsString('md:block', $dynamicClass ?? '', "Panel {$i} masaüstünde md:block ile görünür olmalı.");
        }
    }

    public function test_panel1_trust_badges_mobile_compact_grid(): void
    {
        $xpath = $this->parseHtml($this->get('/')->assertOk()->getContent());

        $panel1 = $this->firstNode($xpath, "//footer//div[@role='tabpanel' and @id='footer-tabpanel-1']");
        $this->assertNotNull($panel1);

        // İç grid: mobilde tek sütun (grid-cols-1), lg: 4 sütun (lg:grid-cols-4)
        $grid = $xpath->query('.//div[contains(@class, "grid") and contains(@class, "grid-cols-1") and contains(@class, "lg:grid-cols-4")]', $panel1);
        $this->assertEquals(1, $grid->length, 'Panel 1 güven rozetleri mobilde tek sütun (grid-cols-1), lg: 4 sütun (lg:grid-cols-4) grid yapısında olmalı.');

        // Kartlar compact: p-3 sm:p-5, ikon kutusu h-9 w-9 sm:h-11 sm:w-11
        $cards = $xpath->query('.//div[contains(@class, "liquid-glass-card") and contains(@class, "p-3") and contains(@class, "sm:p-5")]', $panel1);
        $this->assertEquals(4, $cards->length, 'Panel 1\'de 4 adet compact kart olmalı (p-3 sm:p-5).');

        foreach ($cards as $card) {
            if (! $card instanceof DOMElement) {
                continue;
            }
            $iconBox = $xpath->query('.//span[contains(@class, "h-9") and contains(@class, "w-9") and contains(@class, "sm:h-11") and contains(@class, "sm:w-11")]', $card);
            $this->assertEquals(1, $iconBox->length, 'Her kartta compact ikon kutusu (h-9 w-9 sm:h-11 sm:w-11) olmalı.');
        }

        // Mobilde metinlerin tam okunabilmesi için truncate sınıfı yok
        $titles = $xpath->query('.//p[contains(@class, "font-semibold") and contains(@class, "truncate")]', $panel1);
        $this->assertEquals(0, $titles->length, 'Mobilde başlıklarda truncate sınıfı olmamalı.');

        $descs = $xpath->query('.//p[contains(@class, "text-xs") and contains(@class, "truncate")]', $panel1);
        $this->assertEquals(0, $descs->length, 'Mobilde açıklamalarda truncate sınıfı olmamalı.');
    }

    public function test_panel2_newsletter_tracking_padding_and_border(): void
    {
        $xpath = $this->parseHtml($this->get('/')->assertOk()->getContent());

        $panel2 = $this->firstNode($xpath, "//footer//div[@role='tabpanel' and @id='footer-tabpanel-2']");
        $this->assertNotNull($panel2);

        // Dış wrapper div (panel2'nin ilk child'ı): p-3 sm:px-6 lg:px-8 md:pb-6 lg:pb-8 md:border-t md:border-white/20 dark:md:border-white/10
        $wrapper = $xpath->query('./div[1]', $panel2);
        $this->assertEquals(1, $wrapper->length, 'Panel 2 wrapper div bulunamadı.');

        if ($wrapper->length > 0) {
            $wrapperEl = $wrapper->item(0);
            if ($wrapperEl instanceof DOMElement) {
                $classAttr = $wrapperEl->getAttribute('class');
                // Padding sınıfları
                $this->assertStringContainsString('p-3', $classAttr, 'Wrapper p-3 padding taşımalı.');
                $this->assertStringContainsString('sm:px-6', $classAttr, 'Wrapper sm:px-6 padding taşımalı.');
                $this->assertStringContainsString('lg:px-8', $classAttr, 'Wrapper lg:px-8 padding taşımalı.');
                $this->assertStringContainsString('md:pb-6', $classAttr, 'Wrapper md:pb-6 padding taşımalı.');
                $this->assertStringContainsString('lg:pb-8', $classAttr, 'Wrapper lg:pb-8 padding taşımalı.');
                // Border sınıfları
                $this->assertStringContainsString('md:border-t', $classAttr, 'Wrapper md:border-t taşımalı.');
                $this->assertStringContainsString('md:border-white/20', $classAttr, 'Wrapper md:border-white/20 taşımalı.');
                $this->assertStringContainsString('md:dark:border-white/10', $classAttr, 'Wrapper md:dark:border-white/10 taşımalı.');
            }
        }
    }

    public function test_panel3_brand_contact_padding(): void
    {
        $xpath = $this->parseHtml($this->get('/')->assertOk()->getContent());

        $panel3 = $this->firstNode($xpath, "//footer//div[@role='tabpanel' and @id='footer-tabpanel-3']");
        $this->assertNotNull($panel3);

        // Dış wrapper: p-3 sm:p-6 lg:p-8
        $wrapper = $xpath->query('.//div[contains(@class, "p-3") and contains(@class, "sm:p-6") and contains(@class, "lg:p-8")]', $panel3);
        $this->assertEquals(1, $wrapper->length, 'Panel 3 wrapper p-3 sm:p-6 lg:p-8 padding sınıflarını taşımalı.');

        // İçerik tamamen korunmuş olmalı: "Bizi Takip Edin" metni
        $followText = $xpath->query('.//span[contains(text(), "Bizi Takip Edin")]', $panel3);
        $this->assertEquals(1, $followText->length, 'Panel 3 "Bizi Takip Edin" sosyal medya başlığını korumalı.');

        // 4 accordion sütunu: Kategoriler, Kurumsal, Hesabım + Marka sütunu
        $columns = $xpath->query('.//div[contains(@class, "lg:grid-cols-[1.35fr_1fr_1fr_1fr]")]', $panel3);
        $this->assertEquals(1, $columns->length, 'Panel 3 4 sütunlu grid yapısını korumalı.');
    }

    public function test_bottom_bar_visible_across_all_tabs(): void
    {
        $xpath = $this->parseHtml($this->get('/')->assertOk()->getContent());

        // Alt bant (telif + ödeme rozetleri) sekme panellerinin dışında olmalı
        $copyright = $this->firstNode($xpath, "//footer//span[contains(text(), '©') and contains(text(), 'ExportDepo')]");

        $this->assertNotNull($copyright, 'Telif metni (© ExportDepo) bulunamadı.');

        // Ödeme yöntemi rozetlerinden en az biri (Kapıda Ödeme her zaman var)
        $codBadge = $this->firstNode($xpath, "//footer//span[contains(text(), 'Kapıda Ödeme')]");

        $this->assertNotNull($codBadge, 'Kapıda Ödeme rozeti bulunamadı.');

        // Bu öğeler tablist veya tabpanel içindeki bir elementin içinde DEĞİL, footer doğrudan altında olmalı
        $this->assertFalse(
            $this->isInsideElement($copyright, 'role', 'tablist', $xpath),
            'Telif metni tablist içinde olmamalı (tüm sekmelerde görünmeli).'
        );
        $this->assertFalse(
            $this->isInsideElement($copyright, 'role', 'tabpanel', $xpath),
            'Telif metni tabpanel içinde olmamalı (tüm sekmelerde görünmeli).'
        );

        // Alt bant panellerin altında tam genişlikte (md:mt-6 ile ayrı)
        $bottomBar = $this->firstNode($xpath, '//footer//div[contains(@class, "border-t") and contains(@class, "md:mt-6")]');
        $this->assertNotNull($bottomBar, 'Alt bant panellerin altında md:mt-6 ile ayrı olmalı.');
    }

    /**
     * Belirli bir özniteliğe sahip bir atanın içinde mi kontrol eder.
     */
    private function isInsideElement(DOMElement $node, string $attrName, string $attrValue, DOMXPath $xpath): bool
    {
        for ($parent = $node->parentNode; $parent instanceof DOMElement; $parent = $parent->parentNode) {
            if ($parent->getAttribute($attrName) === $attrValue) {
                return true;
            }
        }

        return false;
    }

    private function parseHtml(string $html): DOMXPath
    {
        $document = new DOMDocument;

        // Alpine'ın `@` ile başlayan niteliklerini (`:aria-label` gibi) HTML
        // ayrıştırıcı tarafından düşürülür; denetim yapılabilsin diye
        // nitelik adları geçici olarak `data-a11y-` önekiyle yeniden adlandırılır.
        $html = preg_replace('/(\s)@([a-zA-Z][\w.:-]*)=/', '$1data-a11y-$2=', $html) ?? $html;

        $previous = libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="utf-8" ?>'.$html, LIBXML_NOWARNING | LIBXML_NOERROR);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        return new DOMXPath($document);
    }

    private function firstNode(DOMXPath $xpath, string $query, ?DOMElement $context = null): ?DOMElement
    {
        $nodes = $context ? $xpath->query($query, $context) : $xpath->query($query);

        if ($nodes === false || $nodes->length === 0) {
            return null;
        }

        $node = $nodes->item(0);

        return $node instanceof DOMElement ? $node : null;
    }
}
