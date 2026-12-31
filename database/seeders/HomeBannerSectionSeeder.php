<?php

namespace Database\Seeders;

use App\Enums\StorefrontSectionType;
use App\Models\StorefrontSection;
use App\Models\StorefrontSectionItem;
use Illuminate\Database\Seeder;

/**
 * Ana sayfa için 3'lü ExportDepo kampanya/hizmet banner bandını (banner_grid_3)
 * idempotent olarak oluşturur. Tekrar çalıştırıldığında kopya kayıt üretmez.
 */
class HomeBannerSectionSeeder extends Seeder
{
    public function run(): void
    {
        // 1) Ana Sayfa banner_grid_3 bölümü (collection_id = null)
        $section = StorefrontSection::updateOrCreate(
            [
                'collection_id' => null,
                'type' => StorefrontSectionType::BannerGrid3,
                'sort_order' => 10,
            ],
            [
                'title_tr' => 'ExportDepo Hizmetler',
                'subtitle_tr' => 'Teknik servis, güvenli ödeme ve dijital çözümler',
                'is_active' => true,
                'config' => [],
            ]
        );

        // 2) Kart 1: Bağcılar Teknik Servis / Bilgisayar Satış & Onarım
        StorefrontSectionItem::updateOrCreate(
            [
                'storefront_section_id' => $section->id,
                'sort_order' => 1,
            ],
            [
                'label_tr' => 'Bilgisayar Satış & Onarım',
                'badge_tr' => 'Bağcılar Teknik Servis',
                'subtitle_tr' => 'Yerinde bakım, parça yükseltme ve güvenilir donanım.',
                'cta_label_tr' => 'Servis & Destek',
                'cta_url' => '/iletisim',
                'image_path' => '/images/banners/banner-service.jpeg',
                'is_active' => true,
            ]
        );

        // 3) Kart 2: Güvenli Ödeme / Kredi & Banka Kartı Avantajı
        StorefrontSectionItem::updateOrCreate(
            [
                'storefront_section_id' => $section->id,
                'sort_order' => 2,
            ],
            [
                'label_tr' => 'Kredi & Banka Kartı Avantajı',
                'badge_tr' => 'Güvenli Ödeme',
                'subtitle_tr' => 'Visa ve Mastercard ile hızlı, korumalı alışveriş.',
                'cta_label_tr' => 'Ürünleri Keşfet',
                'cta_url' => '/urunler',
                'image_path' => '/images/banners/banner-payment.jpeg',
                'is_active' => true,
            ]
        );

        // 4) Kart 3: Dijital Çözümler / Web Tasarım, Yazılım & SEO
        StorefrontSectionItem::updateOrCreate(
            [
                'storefront_section_id' => $section->id,
                'sort_order' => 3,
            ],
            [
                'label_tr' => 'Web Tasarım, Yazılım & SEO',
                'badge_tr' => 'Dijital Çözümler',
                'subtitle_tr' => 'Markanız için modern web, uygulama ve reklam yönetimi.',
                'cta_label_tr' => 'Teklif Alın',
                'cta_url' => '/iletisim',
                'image_path' => '/images/banners/banner-digital.jpeg',
                'is_active' => true,
            ]
        );

        $this->command->info('  ✓ HomeBannerSectionSeeder: 1 banner_grid_3 bölümü + 3 öğe idempotent oluşturuldu/güncellendi');
    }
}
