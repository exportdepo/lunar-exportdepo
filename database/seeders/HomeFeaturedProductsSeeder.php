<?php

namespace Database\Seeders;

use App\Enums\StorefrontSectionType;
use App\Models\StorefrontSection;
use Illuminate\Database\Seeder;

/**
 * Ana sayfa için "Öne Çıkan Ürünler" (product_carousel, source=featured)
 * bölümünü idempotent olarak oluşturur. 3. vitrin bloğu olarak sort_order=30.
 *
 * Yalnızca Türkçe alanları doldurur (title_tr, cta_label_tr).
 * config: ['source' => 'featured', 'limit' => 8]
 */
class HomeFeaturedProductsSeeder extends Seeder
{
    public function run(): void
    {
        // Ana Sayfa "Öne Çıkan Ürünler" product_carousel bölümü (collection_id = null, sort_order = 30)
        $section = StorefrontSection::updateOrCreate(
            [
                'collection_id' => null,
                'type' => StorefrontSectionType::ProductCarousel,
                'sort_order' => 30,
            ],
            [
                'title_tr' => 'Öne Çıkan Ürünler',
                'cta_label_tr' => 'Tümünü Gör',
                'cta_url' => '/urunler',
                'is_active' => true,
                'config' => ['source' => 'featured', 'limit' => 8],
            ]
        );

        $this->command->info('  ✓ HomeFeaturedProductsSeeder: 1 "Öne Çıkan Ürünler" product_carousel bölümü idempotent oluşturuldu/güncellendi (sort_order: 30)');
    }
}
