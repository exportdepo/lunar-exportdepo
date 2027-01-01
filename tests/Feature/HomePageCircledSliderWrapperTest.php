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
     * product_carousel (Öne Çıkan Ürünler) bölümü max-w-7xl sarmalayıcısını kullanır.
     */
    public function test_home_page_sections_use_consistent_container_width(): void
    {
        $view = view('livewire.storefront.home-page', [
            'q' => null,
            'heroSlides' => [],
            'homeSections' => [
                [
                    'type' => 'product_carousel',
                    'title' => 'Öne Çıkan Ürünler',
                    'products' => [
                        ['id' => 1, 'name' => 'Test Ürün', 'image_url' => '/test.jpg', 'url' => '/test'],
                    ],
                    'config' => ['source' => 'featured', 'limit' => 8],
                ],
            ],
            'products' => [],
            'collections' => [],
            'wishlistIds' => [],
            'cartError' => null,
        ]);

        $html = $view->render();
        $html = html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        // product_carousel (Öne Çıkan Ürünler) bölümü mx-auto w-full max-w-7xl px-4 pt-10 sm:px-6 sm:pt-12 lg:px-8 kullanmalı
        $this->assertStringContainsString('mx-auto w-full max-w-7xl px-4', $html);
    }
}
