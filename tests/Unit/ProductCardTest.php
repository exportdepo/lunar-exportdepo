<?php

namespace Tests\Unit;

use Illuminate\Support\Facades\View;
use Tests\TestCase;

class ProductCardTest extends TestCase
{
    public function test_product_card_shows_discount_badge_and_strikethrough_when_compare_price_greater_than_price(): void
    {
        $product = [
            'id' => 1,
            'name' => 'Test Product',
            'description' => 'Test Description',
            'url' => 'test-product',
            'image_url' => null,
            'stock' => 10,
            'price' => 10000, // 100.00 TL
            'compare_price' => 15000, // 150.00 TL
            'tags' => ['yeni', 'popüler'],
        ];

        $html = View::make('components.product-card', ['product' => $product])->render();

        // Eski fiyat çizili gösterilmeli
        $this->assertStringContainsString('line-through', $html);
        $this->assertStringContainsString('150,00 ₺', $html);

        // İndirim yüzdesi rozeti gösterilmeli (data-testid="card-discount")
        $this->assertStringContainsString('data-testid="card-discount"', $html);
        $this->assertStringContainsString('-%33', $html); // (1 - 10000/15000) * 100 = 33.33... -> 33%

        // Güncel fiyat vurgulanmış olmalı (font-extrabold)
        $this->assertStringContainsString('font-extrabold', $html);
        $this->assertStringContainsString('100,00 ₺', $html);
    }

    public function test_product_card_hides_discount_when_compare_price_null(): void
    {
        $product = [
            'id' => 1,
            'name' => 'Test Product',
            'description' => 'Test Description',
            'url' => 'test-product',
            'image_url' => null,
            'stock' => 10,
            'price' => 10000,
            'compare_price' => null,
            'tags' => [],
        ];

        $html = View::make('components.product-card', ['product' => $product])->render();

        // Çizili eski fiyat gösterilmemeli
        $this->assertStringNotContainsString('line-through', $html);

        // İndirim yüzdesi rozeti gösterilmemeli
        $this->assertStringNotContainsString('data-testid="card-discount"', $html);

        // Sadece normal fiyat gösterilmeli
        $this->assertStringContainsString('100,00 ₺', $html);
    }

    public function test_product_card_hides_discount_when_compare_price_less_than_price(): void
    {
        $product = [
            'id' => 1,
            'name' => 'Test Product',
            'description' => 'Test Description',
            'url' => 'test-product',
            'image_url' => null,
            'stock' => 10,
            'price' => 15000, // 150.00 TL
            'compare_price' => 10000, // 100.00 TL (compare_price < price)
            'tags' => [],
        ];

        $html = View::make('components.product-card', ['product' => $product])->render();

        // Çizili eski fiyat gösterilmemeli
        $this->assertStringNotContainsString('line-through', $html);

        // İndirim yüzdesi rozeti gösterilmemeli
        $this->assertStringNotContainsString('data-testid="card-discount"', $html);

        // Sadece normal fiyat gösterilmeli
        $this->assertStringContainsString('150,00 ₺', $html);
    }

    public function test_product_card_hides_discount_when_compare_price_equals_price(): void
    {
        $product = [
            'id' => 1,
            'name' => 'Test Product',
            'description' => 'Test Description',
            'url' => 'test-product',
            'image_url' => null,
            'stock' => 10,
            'price' => 10000,
            'compare_price' => 10000, // compare_price = price
            'tags' => [],
        ];

        $html = View::make('components.product-card', ['product' => $product])->render();

        // Çizili eski fiyat gösterilmemeli
        $this->assertStringNotContainsString('line-through', $html);

        // İndirim yüzdesi rozeti gösterilmemeli
        $this->assertStringNotContainsString('data-testid="card-discount"', $html);

        // Sadece normal fiyat gösterilmeli
        $this->assertStringContainsString('100,00 ₺', $html);
    }

    public function test_product_card_tag_badges_use_spatial_dark_glass_style(): void
    {
        $product = [
            'id' => 1,
            'name' => 'Test Product',
            'description' => 'Test Description',
            'url' => 'test-product',
            'image_url' => null,
            'stock' => 10,
            'price' => 10000,
            'compare_price' => null,
            'tags' => ['yeni', 'popüler', 'indirim'],
        ];

        $html = View::make('components.product-card', ['product' => $product])->render();

        // Etiket rozetleri Spatial Koyu Cam stilinde olmalı
        $this->assertStringContainsString('bg-slate-100', $html);
        $this->assertStringContainsString('dark:bg-white/10', $html);
        $this->assertStringContainsString('dark:text-slate-300', $html);
        $this->assertStringContainsString('dark:ring-white/15', $html);
        $this->assertStringContainsString('ring-1', $html);
        $this->assertStringContainsString('ring-slate-200', $html);

        // Eski stil (bg-white shadow-md) olmamalı
        $this->assertStringNotContainsString('bg-white px-1.5 py-0.5 text-\[10px\] font-medium lowercase tracking-wide text-slate-600 shadow-md ring-1 ring-slate-200 dark:text-slate-700', $html);
    }

    public function test_product_card_discount_badge_has_correct_styling(): void
    {
        $product = [
            'id' => 1,
            'name' => 'Test Product',
            'description' => 'Test Description',
            'url' => 'test-product',
            'image_url' => null,
            'stock' => 10,
            'price' => 8000,
            'compare_price' => 10000,
            'tags' => [],
        ];

        $html = View::make('components.product-card', ['product' => $product])->render();

        // İndirim rozeti stilleri
        $this->assertStringContainsString('rounded-full', $html);
        $this->assertStringContainsString('bg-rose-500/15', $html);
        $this->assertStringContainsString('px-1.5', $html);
        $this->assertStringContainsString('py-0.5', $html);
        $this->assertStringContainsString('text-[10px]', $html);
        $this->assertStringContainsString('font-bold', $html);
        $this->assertStringContainsString('text-rose-600', $html);
        $this->assertStringContainsString('dark:text-rose-300', $html);
    }

    public function test_product_card_current_price_has_extrabold_and_tabular_nums(): void
    {
        $product = [
            'id' => 1,
            'name' => 'Test Product',
            'description' => 'Test Description',
            'url' => 'test-product',
            'image_url' => null,
            'stock' => 10,
            'price' => 10000,
            'compare_price' => 15000,
            'tags' => [],
        ];

        $html = View::make('components.product-card', ['product' => $product])->render();

        // Güncel fiyat stilleri (indirim varken)
        $this->assertStringContainsString('text-base', $html);
        $this->assertStringContainsString('font-extrabold', $html);
        $this->assertStringContainsString('tabular-nums', $html);
        $this->assertStringContainsString('text-slate-900', $html);
        $this->assertStringContainsString('dark:text-white', $html);
    }

    public function test_product_card_old_price_has_correct_styling(): void
    {
        $product = [
            'id' => 1,
            'name' => 'Test Product',
            'description' => 'Test Description',
            'url' => 'test-product',
            'image_url' => null,
            'stock' => 10,
            'price' => 10000,
            'compare_price' => 15000,
            'tags' => [],
        ];

        $html = View::make('components.product-card', ['product' => $product])->render();

        // Eski fiyat stilleri
        $this->assertStringContainsString('text-xs', $html);
        $this->assertStringContainsString('text-slate-400', $html);
        $this->assertStringContainsString('dark:text-slate-500', $html);
        $this->assertStringContainsString('line-through', $html);
        $this->assertStringContainsString('tabular-nums', $html);
    }
}
