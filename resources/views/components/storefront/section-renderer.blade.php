{{--
    Modüler Vitin Bölüm Renderleyicisi.

    Her bölümün `type` değerine göre uygun bileşeni render eder:
    circled_slider, banner_grid_3, product_carousel, popular_categories.

    Props:
        - sections: list<array>  (StorefrontSectionLoader çıktısı)
        - wishlistIds: list<int>
--}}
@props([
    'sections' => [],
    'wishlistIds' => [],
])

@foreach ($sections as $section)
    @php
        $type = $section['type'] ?? null;
    @endphp

    @if ($type === 'circled_slider')
        <x-storefront.circled-slider :section="$section" :wishlist-ids="$wishlistIds" />
    @elseif ($type === 'banner_grid_3')
        <x-storefront.banner-grid-3 :section="$section" />
    @elseif ($type === 'product_carousel')
        <x-storefront.product-carousel :section="$section" :wishlist-ids="$wishlistIds" />
    @elseif ($type === 'popular_categories')
        <x-storefront.popular-categories :section="$section" />
    @endif
@endforeach
