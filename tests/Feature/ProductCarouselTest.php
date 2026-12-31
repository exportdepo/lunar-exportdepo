<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Str;
use Lunar\Models\Currency;
use Lunar\Models\Language;
use Lunar\Models\Product;
use Lunar\Models\TaxClass;
use Lunar\Models\TaxZone;
use Tests\TestCase;

/**
 * ProductCarousel bileşeni testleri.
 *
 * - max-w-7xl kapsayıcı
 * - <h2> başlık
 * - role="listitem"
 * - oklar "hidden md:inline-flex" (çıplak inline-flex yok)
 * - boş $products koruması
 * - anasayfada render doğrulaması
 * - Alpine.js x-data yapısı: init(), update(), scrollPrev(), scrollNext(), destroy()
 * - @scroll.passive="update()" bağlantısı
 * - snap-proximity sınıfı
 * - z-30 ok butonları
 */
class ProductCarouselTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Varsayılan dil, para birimi ve vergi bölgesi oluştur (Lunar URL generator için)
        Language::factory()->create(['code' => 'tr-'.Str::ulid(), 'default' => true]);
        Currency::query()->where('default', true)->update(['default' => false]);
        Currency::factory()->create(['code' => 'TRY'.Str::ulid(), 'default' => true]);
        TaxZone::query()->where('default', true)->exists() || TaxZone::factory()->create(['default' => true]);
        TaxClass::factory()->create();
    }

    /**
     * Bileşen boş products ile hiç çıktı üretmemeli.
     */
    public function test_component_outputs_nothing_when_products_empty(): void
    {
        $html = view('components.storefront.product-carousel', [
            'section' => [
                'title' => 'Test Başlık',
                'cta_label' => 'Tümünü Gör',
                'cta_url' => '/urunler',
                'products' => [],
            ],
            'wishlistIds' => [],
        ])->render();

        $html = html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        // Hiç HTML üretmemeli (sadece boşluk/yeniler satırı)
        $this->assertEquals('', trim($html));
    }

    /**
     * Bileşen max-w-7xl kapsayıcılı section render etmeli.
     */
    public function test_component_renders_max_w_7xl_container(): void
    {
        $html = view('components.storefront.product-carousel', [
            'section' => [
                'title' => 'Çok Satanlar',
                'subtitle' => 'Alt başlık test',
                'cta_label' => 'Tümünü Gör',
                'cta_url' => '/urunler',
                'products' => [
                    [
                        'id' => 1,
                        'name' => 'Test Ürün',
                        'price' => 10000,
                        'stock' => 10,
                        'image_url' => '/images/test.jpg',
                        'url' => 'test-urun',
                    ],
                ],
            ],
            'wishlistIds' => [],
        ])->render();

        $html = html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        // max-w-7xl kapsayıcı
        $this->assertStringContainsString('max-w-7xl', $html);
        // px-4 pt-10 sm:px-6 sm:pt-12 lg:px-8
        $this->assertStringContainsString('pt-10', $html);
        $this->assertStringContainsString('sm:pt-12', $html);
    }

    /**
     * Başlık <h2> etiketiyle render edilmeli.
     */
    public function test_component_renders_h2_title(): void
    {
        $html = view('components.storefront.product-carousel', [
            'section' => [
                'title' => 'Çok Satanlar',
                'cta_label' => 'Tümünü Gör',
                'cta_url' => '/urunler',
                'products' => [
                    [
                        'id' => 1,
                        'name' => 'Test Ürün',
                        'price' => 10000,
                        'stock' => 10,
                        'image_url' => '/images/test.jpg',
                        'url' => 'test-urun',
                    ],
                ],
            ],
            'wishlistIds' => [],
        ])->render();

        $html = html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        // <h2 class="text-xl font-bold text-optical-base text-slate-900 sm:text-2xl dark:text-white">
        $this->assertStringContainsString('<h2', $html);
        $this->assertStringContainsString('text-xl', $html);
        $this->assertStringContainsString('font-bold', $html);
        $this->assertStringContainsString('text-slate-900', $html);
        $this->assertStringContainsString('sm:text-2xl', $html);
        $this->assertStringContainsString('dark:text-white', $html);
        $this->assertStringContainsString('Çok Satanlar', $html);
    }

    /**
     * Alt başlık (subtitle) artık render edilmemeli (kaldırıldı).
     */
    public function test_component_does_not_render_subtitle(): void
    {
        $html = view('components.storefront.product-carousel', [
            'section' => [
                'title' => 'Test Başlık',
                'subtitle' => 'Alt başlık test',
                'cta_label' => 'Tümünü Gör',
                'cta_url' => '/urunler',
                'products' => [
                    [
                        'id' => 1,
                        'name' => 'Test Ürün',
                        'price' => 10000,
                        'stock' => 10,
                        'image_url' => '/images/test.jpg',
                        'url' => 'test-urun',
                    ],
                ],
            ],
            'wishlistIds' => [],
        ])->render();

        $html = html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        // Subtitle artık render edilmemeli
        $this->assertStringNotContainsString('Alt başlık test', $html);
    }

    /**
     * Her ürün role="listitem" ile render edilmeli.
     */
    public function test_each_product_has_role_listitem(): void
    {
        $html = view('components.storefront.product-carousel', [
            'section' => [
                'title' => 'Test',
                'cta_label' => 'Tümünü Gör',
                'cta_url' => '/urunler',
                'products' => [
                    [
                        'id' => 1,
                        'name' => 'Ürün 1',
                        'price' => 10000,
                        'stock' => 10,
                        'image_url' => '/images/test1.jpg',
                        'url' => 'urun-1',
                    ],
                    [
                        'id' => 2,
                        'name' => 'Ürün 2',
                        'price' => 20000,
                        'stock' => 5,
                        'image_url' => '/images/test2.jpg',
                        'url' => 'urun-2',
                    ],
                ],
            ],
            'wishlistIds' => [],
        ])->render();

        $html = html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        // Her ürün için role="listitem"
        $this->assertStringContainsString('role="listitem"', $html);
        // İki ürün olduğu için iki kez geçmeli
        $this->assertEquals(2, substr_count($html, 'role="listitem"'));
    }

    /**
     * Kaydırma okları "hidden md:inline-flex" olmalı, çıplak "inline-flex" veya "flex" olmamalı.
     */
    public function test_arrows_use_hidden_md_inline_flex_not_bare_inline_flex(): void
    {
        $html = view('components.storefront.product-carousel', [
            'section' => [
                'title' => 'Test',
                'cta_label' => 'Tümünü Gör',
                'cta_url' => '/urunler',
                'products' => [
                    [
                        'id' => 1,
                        'name' => 'Ürün 1',
                        'price' => 10000,
                        'stock' => 10,
                        'image_url' => '/images/test1.jpg',
                        'url' => 'urun-1',
                    ],
                ],
            ],
            'wishlistIds' => [],
        ])->render();

        $html = html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        // "hidden md:inline-flex" olmalı
        $this->assertStringContainsString('hidden md:inline-flex', $html);

        // Çıplak "inline-flex" veya "flex" sınıfı (butonlarda) olmamalı
        // Eski hali: class="... hidden md:flex inline-flex ..."
        $this->assertStringNotContainsString('hidden md:flex inline-flex', $html);
    }

    /**
     * Geri sayım rozeti (ends_at) render edilmeli.
     */
    public function test_countdown_badge_renders_when_ends_at_present(): void
    {
        $futureDate = now()->addDays(1)->toIso8601String();

        $html = view('components.storefront.product-carousel', [
            'section' => [
                'title' => 'Flash Satış',
                'cta_label' => 'Tümünü Gör',
                'cta_url' => '/urunler',
                'ends_at' => $futureDate,
                'products' => [
                    [
                        'id' => 1,
                        'name' => 'Flash Ürün',
                        'price' => 5000,
                        'stock' => 3,
                        'image_url' => '/images/flash.jpg',
                        'url' => 'flash-urun',
                    ],
                ],
            ],
            'wishlistIds' => [],
        ])->render();

        $html = html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        // Geri sayım rozeti sınıfları
        $this->assertStringContainsString('bg-white/10', $html);
        $this->assertStringContainsString('backdrop-blur-sm', $html);
        $this->assertStringContainsString('dark:bg-white/5', $html);
        $this->assertStringContainsString('aria-label', $html);
    }

    /**
     * CTA bağlantısı wire:navigate ile render edilmeli.
     */
    public function test_cta_link_renders_with_wire_navigate(): void
    {
        $html = view('components.storefront.product-carousel', [
            'section' => [
                'title' => 'Test',
                'cta_label' => 'Tümünü Gör',
                'cta_url' => '/urunler',
                'products' => [
                    [
                        'id' => 1,
                        'name' => 'Test Ürün',
                        'price' => 10000,
                        'stock' => 10,
                        'image_url' => '/images/test.jpg',
                        'url' => 'test-urun',
                    ],
                ],
            ],
            'wishlistIds' => [],
        ])->render();

        $html = html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        $this->assertStringContainsString('wire:navigate', $html);
        $this->assertStringContainsString('Tümünü Gör', $html);
        $this->assertStringContainsString('/urunler', $html);
    }

    /**
     * Kaydırma rayı scroll-smooth ve snap-proximity sınıflarına sahip olmalı.
     */
    public function test_scroll_track_has_scroll_smooth_and_snap_proximity(): void
    {
        $html = view('components.storefront.product-carousel', [
            'section' => [
                'title' => 'Test',
                'cta_label' => 'Tümünü Gör',
                'cta_url' => '/urunler',
                'products' => [
                    [
                        'id' => 1,
                        'name' => 'Test Ürün',
                        'price' => 10000,
                        'stock' => 10,
                        'image_url' => '/images/test.jpg',
                        'url' => 'test-urun',
                    ],
                ],
            ],
            'wishlistIds' => [],
        ])->render();

        $html = html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        $this->assertStringContainsString('scroll-smooth', $html);
        $this->assertStringContainsString('role="list"', $html);
        $this->assertStringContainsString('snap-x', $html);
        // snap-mandatory yerine snap-proximity olmalı
        $this->assertStringContainsString('snap-proximity', $html);
        $this->assertStringNotContainsString('snap-mandatory', $html);
    }

    /**
     * Ok butonları scrollPrev()/scrollNext() metotlarını çağırmalı.
     */
    public function test_arrow_buttons_call_scroll_prev_next_methods(): void
    {
        $html = view('components.storefront.product-carousel', [
            'section' => [
                'title' => 'Test',
                'cta_label' => 'Tümünü Gör',
                'cta_url' => '/urunler',
                'products' => [
                    [
                        'id' => 1,
                        'name' => 'Test Ürün',
                        'price' => 10000,
                        'stock' => 10,
                        'image_url' => '/images/test.jpg',
                        'url' => 'test-urun',
                    ],
                ],
            ],
            'wishlistIds' => [],
        ])->render();

        $html = html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        // Sol ok: @click="scrollPrev()"
        $this->assertStringContainsString('@click="scrollPrev()"', $html);
        // Sağ ok: @click="scrollNext()"
        $this->assertStringContainsString('@click="scrollNext()"', $html);

        // Eski inline scrollBy olmamalı
        $this->assertStringNotContainsString("scrollBy({ left: -260, behavior: 'smooth' })", $html);
        $this->assertStringNotContainsString("scrollBy({ left: 260, behavior: 'smooth' })", $html);
    }

    /**
     * Kaydırma rayında @scroll.passive="update()" olmalı.
     */
    public function test_scroll_track_has_passive_scroll_listener(): void
    {
        $html = view('components.storefront.product-carousel', [
            'section' => [
                'title' => 'Test',
                'cta_label' => 'Tümünü Gör',
                'cta_url' => '/urunler',
                'products' => [
                    [
                        'id' => 1,
                        'name' => 'Test Ürün',
                        'price' => 10000,
                        'stock' => 10,
                        'image_url' => '/images/test.jpg',
                        'url' => 'test-urun',
                    ],
                ],
            ],
            'wishlistIds' => [],
        ])->render();

        $html = html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        $this->assertStringContainsString('@scroll.passive="update()"', $html);
    }

    /**
     * Alpine x-data içinde init(), update(), scrollPrev(), scrollNext(), destroy() metotları olmalı.
     */
    public function test_x_data_contains_required_methods(): void
    {
        $html = view('components.storefront.product-carousel', [
            'section' => [
                'title' => 'Test',
                'cta_label' => 'Tümünü Gör',
                'cta_url' => '/urunler',
                'products' => [
                    [
                        'id' => 1,
                        'name' => 'Test Ürün',
                        'price' => 10000,
                        'stock' => 10,
                        'image_url' => '/images/test.jpg',
                        'url' => 'test-urun',
                    ],
                ],
            ],
            'wishlistIds' => [],
        ])->render();

        $html = html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        // x-data içinde gerekli metotlar ve özellikler
        $this->assertStringContainsString('atStart: true', $html);
        $this->assertStringContainsString('atEnd: false', $html);
        $this->assertStringContainsString('init()', $html);
        $this->assertStringContainsString('update()', $html);
        $this->assertStringContainsString('scrollPrev()', $html);
        $this->assertStringContainsString('scrollNext()', $html);
        $this->assertStringContainsString('destroy()', $html);
        $this->assertStringContainsString('$nextTick', $html);
        $this->assertStringContainsString('ResizeObserver', $html);
        $this->assertStringContainsString('scrollLeft + t.clientWidth >= t.scrollWidth - 2', $html);
        $this->assertStringContainsString('Math.max(260, Math.round(t.clientWidth * 0.75))', $html);
    }

    /**
     * Ok butonları z-30 z-index'ine sahip olmalı (kart içindeki z-10/z-20 öğelerin üstünde).
     */
    public function test_arrow_buttons_have_z_30(): void
    {
        $html = view('components.storefront.product-carousel', [
            'section' => [
                'title' => 'Test',
                'cta_label' => 'Tümünü Gör',
                'cta_url' => '/urunler',
                'products' => [
                    [
                        'id' => 1,
                        'name' => 'Test Ürün',
                        'price' => 10000,
                        'stock' => 10,
                        'image_url' => '/images/test.jpg',
                        'url' => 'test-urun',
                    ],
                ],
            ],
            'wishlistIds' => [],
        ])->render();

        $html = html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        // z-30 olmalı (eski z-20 yerine)
        $this->assertStringContainsString('z-30', $html);
        $this->assertStringNotContainsString('z-20', $html);
    }

    /**
     * x-init="init()" ve @destroy.window="destroy()" olmalı.
     */
    public function test_x_init_and_destroy_hooks(): void
    {
        $html = view('components.storefront.product-carousel', [
            'section' => [
                'title' => 'Test',
                'cta_label' => 'Tümünü Gör',
                'cta_url' => '/urunler',
                'products' => [
                    [
                        'id' => 1,
                        'name' => 'Test Ürün',
                        'price' => 10000,
                        'stock' => 10,
                        'image_url' => '/images/test.jpg',
                        'url' => 'test-urun',
                    ],
                ],
            ],
            'wishlistIds' => [],
        ])->render();

        $html = html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        $this->assertStringContainsString('x-init="init()"', $html);
        $this->assertStringContainsString('@destroy.window="destroy()"', $html);
    }

    /**
     * Anasayfa (HomePage) product_carousel bölümünü render etmeli.
     */
    public function test_home_page_renders_product_carousel_section(): void
    {
        // Önce yayınlanmış ürünler oluştur (featured source için)
        Product::factory()->count(3)->create(['status' => 'published']);

        // Seeder'ı çalıştır
        Artisan::call('db:seed', ['--class' => 'Database\Seeders\HomeProductCarouselSeeder']);

        // HomePage'i render et
        $response = $this->get('/');
        $response->assertOk();

        // Bölüm başlığı render edilmeli
        $response->assertSee('Çok Satanlar');
        // Alt başlık artık render edilmemeli
        $response->assertDontSee('Müşterilerimizin en çok tercih ettiği ürünler');
        // CTA render edilmeli
        $response->assertSee('Tümünü Gör');
        $response->assertSee('/urunler');
    }
}
