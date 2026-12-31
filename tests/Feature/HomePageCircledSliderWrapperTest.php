<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * Ana sayfa circled_slider sarmalayıcı (wrapper) testi.
 *
 * - circled_slider bölümlerinin mx-auto max-w-7xl px-4 pt-4 sm:px-6 lg:px-8 sarmalayıcısı içinde render edilmesi
 * - Diğer bölümlerle aynı yatay hizalamada olması
 */
class HomePageCircledSliderWrapperTest extends TestCase
{
    /**
     * Sardalayıcı sınıflarının varlığını doğrula (bileşen seviyesinde).
     * Not: Bu test, home-page.blade.php şablonundaki sarmalayıcıyı doğrular.
     */
    public function test_home_page_blade_template_has_circled_slider_wrapper(): void
    {
        // Blade şablonunu doğrudan render et
        $view = view('livewire.storefront.home-page', [
            'q' => null,
            'heroSlides' => [],
            'homeSections' => [
                [
                    'type' => 'circled_slider',
                    'title' => 'Hızlı Erişim',
                    'items' => [
                        ['title' => 'Test', 'image_url' => '/test.jpg', 'cta_url' => '/test'],
                    ],
                ],
            ],
            'products' => [],
            'collections' => [],
            'wishlistIds' => [],
            'cartError' => null,
        ]);

        $html = $view->render();
        $html = html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        // circled_slider sarmalayıcısı: mx-auto max-w-7xl px-4 pt-4 sm:px-6 lg:px-8
        $this->assertStringContainsString('mx-auto max-w-7xl px-4 pt-4 sm:px-6 lg:px-8', $html);

        // İçinde circled-slider bileşeni
        $this->assertStringContainsString('x-data="{ atStart: true, atEnd: true }"', $html);
    }

    /**
     * Hero carousel ve diğer bölümler de aynı sarmalayıcıyı kullanmalı (tutarlılık testi).
     */
    public function test_home_page_sections_use_consistent_container_width(): void
    {
        $view = view('livewire.storefront.home-page', [
            'q' => null,
            'heroSlides' => [],
            'homeSections' => [],
            'products' => [],
            'collections' => [],
            'wishlistIds' => [],
            'cartError' => null,
        ]);

        $html = $view->render();
        $html = html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        // Hero carousel (fallback) ve diğer bölümler max-w-7xl kullanmalı
        // Featured products section: mx-auto max-w-7xl px-4 pt-16 sm:px-6 lg:px-8
        $this->assertStringContainsString('mx-auto max-w-7xl px-4', $html);

        // Categories section: mx-auto max-w-7xl px-4 pt-16 sm:px-6 lg:px-8
        // All products section: mx-auto max-w-7xl px-4 py-16 sm:px-6 lg:px-8

        // circled_slider wrapper: mx-auto max-w-7xl px-4 pt-4 sm:px-6 lg:px-8
        // pt-4 yerine pt-16 diğer bölümlerde, bu circled_slider'ın hero carousel'ın hemen üstünde olması için
    }
}
