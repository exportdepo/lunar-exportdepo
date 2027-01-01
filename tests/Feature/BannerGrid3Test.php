<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * Banner Grid 3 bileşen testleri.
 *
 * - Dinamik ızgara sınıfı (1, 2, 3+ öğe)
 * - Bölüm başlığı <h2> hiyerarşisi
 * - role="list" / role="listitem" yapısı
 * - w-fit rozet (badge)
 * - .liquid-glass-card, wire:navigate, lazy loading koruma
 */
class BannerGrid3Test extends TestCase
{
    /**
     * Tek öğe için grid-cols-1 sınıfı uygulanmalı.
     */
    public function test_banner_grid_3_single_item_uses_single_column_grid(): void
    {
        $section = [
            'title' => 'Tekli Banner',
            'items' => [
                [
                    'title' => 'Tek Banner',
                    'image_url' => '/images/banner1.jpg',
                    'subtitle' => 'Alt metin',
                    'badge' => 'Yeni',
                    'cta_label' => 'Görüntüle',
                    'cta_url' => '/banner/1',
                ],
            ],
        ];

        $html = view('components.storefront.banner-grid-3', ['section' => $section])->render();
        $html = html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        // Dinamik ızgara: 1 öğe -> grid-cols-1 gap-2.5 sm:gap-4
        $this->assertStringContainsString('grid grid-cols-1 gap-2.5 sm:gap-4', $html);
        $this->assertStringNotContainsString('sm:grid-cols-2', $html);
        $this->assertStringNotContainsString('lg:grid-cols-2', $html);
        $this->assertStringNotContainsString('lg:grid-cols-3', $html);
    }

    /**
     * İki öğe için sm:grid-cols-2 lg:grid-cols-2 sınıfı uygulanmalı.
     */
    public function test_banner_grid_3_two_items_uses_two_column_grid(): void
    {
        $section = [
            'title' => 'İkili Banner',
            'items' => [
                [
                    'title' => 'Banner 1',
                    'image_url' => '/images/banner1.jpg',
                    'subtitle' => 'Alt metin 1',
                    'badge' => 'Yeni',
                    'cta_label' => 'Görüntüle',
                    'cta_url' => '/banner/1',
                ],
                [
                    'title' => 'Banner 2',
                    'image_url' => '/images/banner2.jpg',
                    'subtitle' => 'Alt metin 2',
                    'badge' => 'İndirim',
                    'cta_label' => 'Görüntüle',
                    'cta_url' => '/banner/2',
                ],
            ],
        ];

        $html = view('components.storefront.banner-grid-3', ['section' => $section])->render();
        $html = html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        // Dinamik ızgara: 2 öğe -> mobilde yatay kaydırma (flex gap-2.5 overflow-x-auto snap-x snap-proximity no-scrollbar), tablet+/masaüstünde grid (sm:grid-cols-2 lg:grid-cols-2)
        $this->assertStringContainsString('flex gap-2.5 overflow-x-auto snap-x snap-proximity no-scrollbar sm:grid sm:grid-cols-2 sm:gap-4 sm:overflow-visible', $html);
        $this->assertStringNotContainsString('lg:grid-cols-3', $html);
    }

    /**
     * Üç ve üzeri öğe için lg:grid-cols-3 sınıfı uygulanmalı.
     */
    public function test_banner_grid_3_three_or_more_items_uses_three_column_grid(): void
    {
        $section = [
            'title' => 'Üçlü Banner',
            'items' => [
                [
                    'title' => 'Banner 1',
                    'image_url' => '/images/banner1.jpg',
                    'subtitle' => 'Alt metin 1',
                    'badge' => 'Yeni',
                    'cta_label' => 'Görüntüle',
                    'cta_url' => '/banner/1',
                ],
                [
                    'title' => 'Banner 2',
                    'image_url' => '/images/banner2.jpg',
                    'subtitle' => 'Alt metin 2',
                    'badge' => 'İndirim',
                    'cta_label' => 'Görüntüle',
                    'cta_url' => '/banner/2',
                ],
                [
                    'title' => 'Banner 3',
                    'image_url' => '/images/banner3.jpg',
                    'subtitle' => 'Alt metin 3',
                    'badge' => 'Popüler',
                    'cta_label' => 'Görüntüle',
                    'cta_url' => '/banner/3',
                ],
            ],
        ];

        $html = view('components.storefront.banner-grid-3', ['section' => $section])->render();
        $html = html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        // Dinamik ızgara: 3+ öğe -> mobilde yatay kaydırma (flex gap-2.5 overflow-x-auto snap-x snap-proximity no-scrollbar), tablet+/masaüstünde grid (sm:grid-cols-2 lg:grid-cols-3)
        $this->assertStringContainsString('flex gap-2.5 overflow-x-auto snap-x snap-proximity no-scrollbar sm:grid sm:grid-cols-2 sm:gap-4 sm:overflow-visible lg:grid-cols-3', $html);
    }

    /**
     * Bölüm başlığı <h2> ile render edilmeli (anasayfa "Öne Çıkan Ürünler" başlığıyla uyumlu).
     * Alt başlık (subtitle) desteği de olmalı.
     */
    public function test_banner_grid_3_section_title_renders_as_h2(): void
    {
        $section = [
            'title' => 'Kampanya Bannerları',
            'subtitle' => 'Özel fırsatlar ve kampanyalar',
            'items' => [
                [
                    'title' => 'Banner 1',
                    'image_url' => '/images/banner1.jpg',
                    'cta_url' => '/banner/1',
                ],
            ],
        ];

        $html = view('components.storefront.banner-grid-3', ['section' => $section])->render();
        $html = html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        // Yeni <h2> stili: mb-1 text-xl font-bold text-optical-base text-slate-900 sm:text-2xl dark:text-white
        $this->assertStringContainsString('<h2 class="mb-1 text-xl font-bold text-optical-base text-slate-900 sm:text-2xl dark:text-white">Kampanya Bannerları</h2>', $html);
        // Subtitle render edilmeli
        $this->assertStringContainsString('<p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Özel fırsatlar ve kampanyalar</p>', $html);
        // <h3> ETİKETİ YOK (eski yapı)
        $this->assertStringNotContainsString('<h3 class="mb-3 text-sm font-semibold text-slate-900 dark:text-white">Kampanya Bannerları</h3>', $html);
    }

    /**
     * role="list" kapsayıcısının doğrudan çocuk kartlarına role="listitem" eklenmeli.
     */
    public function test_banner_grid_3_items_have_role_listitem(): void
    {
        $section = [
            'title' => 'Test',
            'items' => [
                [
                    'title' => 'Banner 1',
                    'image_url' => '/images/banner1.jpg',
                    'cta_url' => '/banner/1',
                ],
                [
                    'title' => 'Banner 2',
                    'image_url' => '/images/banner2.jpg',
                    'cta_url' => '/banner/2',
                ],
            ],
        ];

        $html = view('components.storefront.banner-grid-3', ['section' => $section])->render();
        $html = html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        // role="list" kapsayıcısı
        $this->assertStringContainsString('role="list"', $html);

        // Her <a> kartında role="listitem"
        $this->assertStringContainsString('role="listitem"', $html);
        // İki kart olduğu için iki role="listitem" olmalı
        $listitemCount = substr_count($html, 'role="listitem"');
        $this->assertEquals(2, $listitemCount);
    }

    /**
     * Rozet (badge) elementine w-fit sınıfı eklenmeli (flex-col içinde tam genişliğe esnemesini önler).
     * Yeni stil: px-2.5 py-0.5 text-[11px]
     */
    public function test_banner_grid_3_badge_has_w_fit(): void
    {
        $section = [
            'title' => 'Test',
            'items' => [
                [
                    'title' => 'Banner 1',
                    'image_url' => '/images/banner1.jpg',
                    'badge' => 'Yeni Sezon',
                    'cta_url' => '/banner/1',
                ],
            ],
        ];

        $html = view('components.storefront.banner-grid-3', ['section' => $section])->render();
        $html = html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        // Badge span'inde w-fit sınıfı olmalı, yeni padding ve font boyutu
        $this->assertStringContainsString('class="inline-flex items-center gap-1.5 rounded-full border border-white/30 bg-white/10 px-2.5 py-0.5 text-[11px] font-semibold text-white backdrop-blur-sm w-fit"', $html);
    }

    /**
     * Mevcut .liquid-glass-card, wire:navigate ve lazy loading yapısı korunmalı.
     * Yeni kart yüksekliği: block w-full h-[145px] sm:h-[160px] lg:h-[175px]
     */
    public function test_banner_grid_3_preserves_existing_structure(): void
    {
        $section = [
            'title' => 'Test',
            'items' => [
                [
                    'title' => 'Banner 1',
                    'image_url' => '/images/banner1.jpg',
                    'subtitle' => 'Alt metin',
                    'badge' => 'Yeni',
                    'cta_label' => 'Görüntüle',
                    'cta_url' => '/banner/1',
                ],
            ],
        ];

        $html = view('components.storefront.banner-grid-3', ['section' => $section])->render();
        $html = html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        // .liquid-glass-card sınıfı
        $this->assertStringContainsString('liquid-glass-card', $html);

        // wire:navigate
        $this->assertStringContainsString('wire:navigate', $html);

        // loading="lazy"
        $this->assertStringContainsString('loading="lazy"', $html);

        // decoding="async"
        $this->assertStringContainsString('decoding="async"', $html);

        // Yeni sabit yükseklik sınıfları (aspect-ratio yerine)
        $this->assertStringContainsString('block w-full h-[145px] sm:h-[160px] lg:h-[175px]', $html);

        // Yeni soldan sağa gradyan
        $this->assertStringContainsString('bg-gradient-to-r from-slate-950/85 via-slate-950/50 to-transparent', $html);

        // Kart başlığı stili: text-base font-bold text-white leading-snug line-clamp-1
        $this->assertStringContainsString('<h3 class="text-base font-bold text-white leading-snug line-clamp-1">Banner 1</h3>', $html);

        // CTA rengi: text-cyan-200
        $this->assertStringContainsString('class="mt-1 inline-flex items-center gap-1 text-xs font-semibold text-cyan-200">', $html);
    }

    /**
     * Başlıksız bölümde aria-label fallback çalışmalı.
     */
    public function test_banner_grid_3_without_title_uses_fallback_aria_label(): void
    {
        $section = [
            'items' => [
                [
                    'title' => 'Banner 1',
                    'image_url' => '/images/banner1.jpg',
                    'cta_url' => '/banner/1',
                ],
            ],
        ];

        $html = view('components.storefront.banner-grid-3', ['section' => $section])->render();
        $html = html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        // role="list" aria-label fallback
        $this->assertStringContainsString('aria-label="'.__('storefront.nav.aria_scroll').'"', $html);
    }

    /**
     * Bileşen hero-carousel ve product-grid ile aynı yatay hizada olmalı:
     * mx-auto w-full max-w-7xl px-4 pt-6 sm:px-6 sm:pt-8 lg:px-8 sarmalayıcısı.
     */
    public function test_banner_grid_3_has_max_w_7xl_alignment_container(): void
    {
        $section = [
            'title' => 'Test',
            'items' => [
                [
                    'title' => 'Banner 1',
                    'image_url' => '/images/banner1.jpg',
                    'cta_url' => '/banner/1',
                ],
            ],
        ];

        $html = view('components.storefront.banner-grid-3', ['section' => $section])->render();
        $html = html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        // <section> ile mx-auto w-full max-w-7xl px-4 pt-4 sm:px-6 sm:pt-8 lg:px-8
        $this->assertStringContainsString('class="mx-auto w-full max-w-7xl px-4 pt-4 sm:px-6 sm:pt-8 lg:px-8"', $html);
    }

    /**
     * Boş $items dizisinde başlık varsa <section> ve <h2> render edilir, grid render edilmez.
     */
    public function test_banner_grid_3_empty_items_renders_title_only(): void
    {
        $section = [
            'title' => 'Test',
            'items' => [],
        ];

        $html = view('components.storefront.banner-grid-3', ['section' => $section])->render();
        $html = html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        // <section> etiketi olmalı (max-w-7xl kapsayıcı)
        $this->assertStringContainsString('class="mx-auto w-full max-w-7xl px-4 pt-4 sm:px-6 sm:pt-8 lg:px-8"', $html);
        // Yeni <h2> başlığı stili
        $this->assertStringContainsString('<h2 class="mb-1 text-xl font-bold text-optical-base text-slate-900 sm:text-2xl dark:text-white">Test</h2>', $html);
        // Grid ve role="list" olmamalı
        $this->assertStringNotContainsString('role="list"', $html);
    }

    /**
     * Boş $items VE boş title durumunda hiçbir <section> render edilmez.
     */
    public function test_banner_grid_3_empty_items_and_title_renders_nothing(): void
    {
        $section = [
            'items' => [],
        ];

        $html = view('components.storefront.banner-grid-3', ['section' => $section])->render();
        $html = html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        // Hiçbir <section> etiketi olmamalı
        $this->assertStringNotContainsString('<section', $html);
        // Hiçbir grid div'i olmamalı
        $this->assertStringNotContainsString('role="list"', $html);
        // Çıktı boş string olmalı (sadece whitespace)
        $this->assertEquals('', trim($html));
    }

    /**
     * 1 öğe için kart yüksekliği block w-full h-[145px] sm:h-[160px] lg:h-[175px] olmalı.
     */
    public function test_banner_grid_3_single_item_card_aspect_ratio(): void
    {
        $section = [
            'title' => 'Test',
            'items' => [
                [
                    'title' => 'Banner 1',
                    'image_url' => '/images/banner1.jpg',
                    'cta_url' => '/banner/1',
                ],
            ],
        ];

        $html = view('components.storefront.banner-grid-3', ['section' => $section])->render();
        $html = html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        $this->assertStringContainsString('block w-full h-[145px] sm:h-[160px] lg:h-[175px]', $html);
    }

    /**
     * 2 öğe için kart genişliği w-[82%] shrink-0 snap-start sm:w-full, yükseklik h-[145px] sm:h-[160px] lg:h-[175px] olmalı.
     */
    public function test_banner_grid_3_two_items_card_aspect_ratio(): void
    {
        $section = [
            'title' => 'Test',
            'items' => [
                [
                    'title' => 'Banner 1',
                    'image_url' => '/images/banner1.jpg',
                    'cta_url' => '/banner/1',
                ],
                [
                    'title' => 'Banner 2',
                    'image_url' => '/images/banner2.jpg',
                    'cta_url' => '/banner/2',
                ],
            ],
        ];

        $html = view('components.storefront.banner-grid-3', ['section' => $section])->render();
        $html = html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        $this->assertStringContainsString('w-[82%] shrink-0 snap-start sm:w-full h-[145px] sm:h-[160px] lg:h-[175px]', $html);
    }

    /**
     * 3+ öğe için kart genişliği w-[82%] shrink-0 snap-start sm:w-full, yükseklik h-[145px] sm:h-[160px] lg:h-[175px] olmalı.
     */
    public function test_banner_grid_3_three_items_card_aspect_ratio(): void
    {
        $section = [
            'title' => 'Test',
            'items' => [
                [
                    'title' => 'Banner 1',
                    'image_url' => '/images/banner1.jpg',
                    'cta_url' => '/banner/1',
                ],
                [
                    'title' => 'Banner 2',
                    'image_url' => '/images/banner2.jpg',
                    'cta_url' => '/banner/2',
                ],
                [
                    'title' => 'Banner 3',
                    'image_url' => '/images/banner3.jpg',
                    'cta_url' => '/banner/3',
                ],
            ],
        ];

        $html = view('components.storefront.banner-grid-3', ['section' => $section])->render();
        $html = html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        $this->assertStringContainsString('w-[82%] shrink-0 snap-start sm:w-full h-[145px] sm:h-[160px] lg:h-[175px]', $html);
    }

    /**
     * Kart içi overlay full-height flex katmanı: relative z-10 flex h-full flex-col p-3.5 sm:p-4
     * Rozet sol üstte, içerik grubu my-auto flex max-w-[78%] flex-col gap-1 pt-1
     */
    public function test_banner_grid_3_inner_content_flex_layout(): void
    {
        $section = [
            'title' => 'Test',
            'items' => [
                [
                    'title' => 'Banner 1',
                    'image_url' => '/images/banner1.jpg',
                    'cta_url' => '/banner/1',
                ],
            ],
        ];

        $html = view('components.storefront.banner-grid-3', ['section' => $section])->render();
        $html = html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        // Yeni full-height flex overlay: relative z-10 flex h-full flex-col p-3.5 sm:p-4
        $this->assertStringContainsString('class="relative z-10 flex h-full flex-col p-3.5 sm:p-4"', $html);

        // İçerik grubu: my-auto flex max-w-[78%] flex-col gap-1 pt-1
        $this->assertStringContainsString('class="my-auto flex max-w-[78%] flex-col gap-1 pt-1"', $html);
    }

    /**
     * Bölüm subtitle (alt başlık) render edilmeli.
     */
    public function test_banner_grid_3_section_subtitle_renders(): void
    {
        $section = [
            'title' => 'Kampanyalar',
            'subtitle' => 'Seçili ürünlerde indirim fırsatları',
            'items' => [
                [
                    'title' => 'Banner 1',
                    'image_url' => '/images/banner1.jpg',
                    'cta_url' => '/banner/1',
                ],
            ],
        ];

        $html = view('components.storefront.banner-grid-3', ['section' => $section])->render();
        $html = html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        $this->assertStringContainsString('<p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Seçili ürünlerde indirim fırsatları</p>', $html);
    }
}
