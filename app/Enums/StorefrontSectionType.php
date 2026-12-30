<?php

namespace App\Enums;

/**
 * Storefront vitin bloğu türü.
 *
 * - CircledSlider: Yuvarlak slider (ana sayfa hero vitrini).
 * - BannerGrid3: 3'lü kampanya banner ızgarası.
 * - ProductCarousel: Yatay ürün karuseli.
 * - PopularCategories: Popüler kategori kartları.
 */
enum StorefrontSectionType: string
{
    case CircledSlider = 'circled_slider';

    case BannerGrid3 = 'banner_grid_3';

    case ProductCarousel = 'product_carousel';

    case PopularCategories = 'popular_categories';

    public function label(): string
    {
        return match (app()->getLocale()) {
            'en' => match ($this) {
                self::CircledSlider => 'Circled Slider',
                self::BannerGrid3 => '3-Banner Grid',
                self::ProductCarousel => 'Product Carousel',
                self::PopularCategories => 'Popular Categories',
            },
            default => match ($this) {
                self::CircledSlider => 'Yuvarlak Slider',
                self::BannerGrid3 => "3'lü Kampanya Banner",
                self::ProductCarousel => 'Yatay Ürün Karuseli',
                self::PopularCategories => 'Popüler Kategoriler',
            },
        };
    }
}
