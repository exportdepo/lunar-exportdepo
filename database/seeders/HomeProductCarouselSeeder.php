<?php

namespace Database\Seeders;

use App\Enums\StorefrontSectionType;
use App\Models\StorefrontSection;
use Illuminate\Database\Seeder;

/**
 * Ana sayfa için Yatay Ürün Karuseli (product_carousel) bölümünü
 * idempotent olarak oluşturur. Tekrar çalıştırıldığında kopya kayıt üretmez.
 *
 * Yalnızca Türkçe alanları doldurur (title_tr, subtitle_tr, cta_label_tr).
 * config: ['source' => 'featured', 'limit' => 10]
 */
class HomeProductCarouselSeeder extends Seeder
{
    public function run(): void
    {
        // Ana Sayfa product_carousel bölümü (collection_id = null, sort_order = 20)
        $section = StorefrontSection::updateOrCreate(
            [
                'collection_id' => null,
                'type' => StorefrontSectionType::ProductCarousel,
                'sort_order' => 20,
            ],
            [
                'title_tr' => 'Çok Satanlar',
                'cta_label_tr' => 'Tümünü Gör',
                'cta_url' => '/urunler',
                'is_active' => true,
                'config' => ['source' => 'featured', 'limit' => 10],
            ]
        );

        $this->command->info('  ✓ HomeProductCarouselSeeder: 1 product_carousel bölümü idempotent oluşturuldu/güncellendi (sort_order: 20)');
    }
}
