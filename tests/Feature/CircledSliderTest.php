<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * Circled Slider bileşen testleri.
 *
 * - role="list" kapsayıcısının doğrudan çocuk kartlarına role="listitem" eklenmeli
 * - Mevcut Alpine.js kaydırma, liquid-glass, lazy loading yapısı korunmalı
 */
class CircledSliderTest extends TestCase
{
    /**
     * role="list" kapsayıcısının doğrudan çocuk kart <div> elemanlarına role="listitem" eklenmeli.
     */
    public function test_circled_slider_items_have_role_listitem(): void
    {
        $section = [
            'title' => 'Hızlı Erişim',
            'cta_label' => 'Tümünü Gör',
            'cta_url' => '/kategoriler',
            'items' => [
                [
                    'title' => 'Kategori 1',
                    'image_url' => '/images/cat1.jpg',
                    'cta_url' => '/kategori/1',
                ],
                [
                    'title' => 'Kategori 2',
                    'image_url' => '/images/cat2.jpg',
                    'cta_url' => '/kategori/2',
                ],
                [
                    'title' => 'Kategori 3',
                    'image_url' => '/images/cat3.jpg',
                    'cta_url' => '/kategori/3',
                ],
            ],
        ];

        $html = view('components.storefront.circled-slider', [
            'section' => $section,
            'wishlistIds' => [],
        ])->render();
        $html = html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        // role="list" kapsayıcısı
        $this->assertStringContainsString('role="list"', $html);

        // Her kart <div> role="listitem"
        $this->assertStringContainsString('role="listitem"', $html);
        // 3 kart olduğu için 3 role="listitem" olmalı
        $listitemCount = substr_count($html, 'role="listitem"');
        $this->assertEquals(3, $listitemCount);
    }

    /**
     * Mevcut Alpine.js kaydırma, liquid-glass, lazy loading yapısı korunmalı.
     */
    public function test_circled_slider_preserves_existing_structure(): void
    {
        $section = [
            'title' => 'Hızlı Erişim',
            'items' => [
                [
                    'title' => 'Kategori 1',
                    'image_url' => '/images/cat1.jpg',
                    'cta_url' => '/kategori/1',
                ],
            ],
        ];

        $html = view('components.storefront.circled-slider', [
            'section' => $section,
            'wishlistIds' => [],
        ])->render();
        $html = html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        // Alpine.js x-data ve x-init
        $this->assertStringContainsString('x-data="{ atStart: true, atEnd: true }"', $html);
        $this->assertStringContainsString('x-init="', $html);

        // x-ref="track"
        $this->assertStringContainsString('x-ref="track"', $html);

        // liquid-glass sınıfı (yuvarlak kartlarda)
        $this->assertStringContainsString('liquid-glass', $html);

        // wire:navigate
        $this->assertStringContainsString('wire:navigate', $html);

        // loading="lazy"
        $this->assertStringContainsString('loading="lazy"', $html);

        // decoding="async"
        $this->assertStringContainsString('decoding="async"', $html);

        // Yuvarlak görsel boyutları: h-[68px] w-[68px] rounded-full
        $this->assertStringContainsString('h-[68px] w-[68px] rounded-full', $html);

        // Sağ/Sol kaydırma okları (sadece md+)
        $this->assertStringContainsString('hidden md:flex', $html);
        $this->assertStringContainsString('x-ref="leftBtn"', $html);
        $this->assertStringContainsString('x-ref="rightBtn"', $html);

        // scroll snap
        $this->assertStringContainsString('snap-x snap-mandatory', $html);
        $this->assertStringContainsString('no-scrollbar', $html);
    }

    /**
     * Başlıksız bölümde aria-label fallback çalışmalı.
     */
    public function test_circled_slider_without_title_uses_fallback_aria_label(): void
    {
        $section = [
            'items' => [
                [
                    'title' => 'Kategori 1',
                    'image_url' => '/images/cat1.jpg',
                    'cta_url' => '/kategori/1',
                ],
            ],
        ];

        $html = view('components.storefront.circled-slider', [
            'section' => $section,
            'wishlistIds' => [],
        ])->render();
        $html = html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        // role="list" aria-label fallback
        $this->assertStringContainsString('aria-label="'.__('storefront.nav.aria_scroll').'"', $html);
    }

    /**
     * CTA linki render edilmeli.
     */
    public function test_circled_slider_cta_link_renders(): void
    {
        $section = [
            'title' => 'Hızlı Erişim',
            'cta_label' => 'Tümünü Gör',
            'cta_url' => '/kategoriler',
            'items' => [
                [
                    'title' => 'Kategori 1',
                    'image_url' => '/images/cat1.jpg',
                    'cta_url' => '/kategori/1',
                ],
            ],
        ];

        $html = view('components.storefront.circled-slider', [
            'section' => $section,
            'wishlistIds' => [],
        ])->render();
        $html = html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        // CTA linki
        $this->assertStringContainsString('href="/kategoriler"', $html);
        $this->assertStringContainsString('wire:navigate', $html);
        $this->assertStringContainsString('Tümünü Gör', $html);
        $this->assertStringContainsString('text-indigo-600 dark:text-indigo-400', $html);
    }
}
