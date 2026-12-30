<?php

namespace App\Support;

use Carbon\Carbon;

/**
 * Ürün kartı görsel-altı tekil öncelikli şerit çözücüsü.
 *
 * Aynı üründe birden fazla koşul varsa yalnızca en yüksek öncelikli tek şerit döner.
 * Öncelik sırası:
 *   1) flash_ends_at (aktifse) -> 'flash'
 *   2) 'en-cok-satan' / 'best-seller' / 'ranking' etiketi -> 'ranking'
 *   3) 'kampanya' / 'kupon' / 'campaign' / 'coupon' etiketi -> 'campaign'
 *   4) 'yarin-kargoda' / 'hizli-teslimat' / 'fast-shipping' -> 'shipping'
 *   5) 'ucretsiz-kargo' / 'kargo-bedava' / 'free-shipping' -> 'free_shipping'
 */
class ProductCardStripResolver
{
    /**
     * Ürün verilerinden en yüksek öncelikli tek şeridi çözümler.
     *
     * @param  array{
     *     tags?: list<string>,
     *     strip_labels?: list<string>,
     *     flash_ends_at?: \Carbon\Carbon|string|null,
     *     ...  }  $productData
     * @return array{
     *     type: string,
     *     label: string,
     *     variant: 'flash'|'ranking'|'campaign'|'shipping'|'free_shipping',
     *     ends_at: string|null,
     * }|null
     */
    public function resolve(array $productData, ?string $locale = null): ?array
    {
        $locale = $locale ?? app()->getLocale();

        $texts = array_merge(
            array_map('strtolower', array_map('trim', (array) ($productData['tags'] ?? []))),
            array_map('strtolower', array_map('trim', (array) ($productData['strip_labels'] ?? []))),
            array_map('strtolower', array_map('trim', (array) ($productData['strip_labels_tr'] ?? []))),
            array_map('strtolower', array_map('trim', (array) ($productData['strip_labels_en'] ?? [])))
        );

        // 1) Flash (en yüksek öncelik)
        $flashEndsAt = $productData['flash_ends_at'] ?? null;
        if ($flashEndsAt !== null && $flashEndsAt !== '') {
            $endsAt = is_string($flashEndsAt) ? Carbon::parse($flashEndsAt) : $flashEndsAt;
            if ($endsAt instanceof Carbon && $endsAt->isFuture()) {
                return [
                    'type' => 'flash',
                    'label' => __('storefront.strip.flash', [], $locale),
                    'variant' => 'flash',
                    'ends_at' => $endsAt->toIso8601String(),
                ];
            }
        }

        // 2) Ranking / en çok satan
        foreach ($texts as $text) {
            if (in_array($text, ['en-cok-satan', 'best-seller', 'best_seller', 'ranking'], true)) {
                return [
                    'type' => 'ranking',
                    'label' => __('storefront.strip.ranking', [], $locale),
                    'variant' => 'ranking',
                    'ends_at' => null,
                ];
            }
        }

        // 3) Kampanya / kupon
        foreach ($texts as $text) {
            if (in_array($text, ['kampanya', 'kupon', 'campaign', 'coupon'], true)) {
                return [
                    'type' => 'campaign',
                    'label' => __('storefront.strip.campaign', [], $locale),
                    'variant' => 'campaign',
                    'ends_at' => null,
                ];
            }
        }

        // 4) Hızlı kargo / teslimat
        foreach ($texts as $text) {
            if (in_array($text, ['yarin-kargoda', 'hizli-teslimat', 'hızlı-teslimat', 'fast-shipping', 'quick-shipping'], true)) {
                return [
                    'type' => 'shipping',
                    'label' => __('storefront.strip.shipping', [], $locale),
                    'variant' => 'shipping',
                    'ends_at' => null,
                ];
            }
        }

        // 5) Ücretsiz kargo
        foreach ($texts as $text) {
            if (in_array($text, ['ucretsiz-kargo', 'kargo-bedava', 'free-shipping', 'free_shipping', 'free shipping'], true)) {
                return [
                    'type' => 'free_shipping',
                    'label' => __('storefront.strip.free_shipping', [], $locale),
                    'variant' => 'free_shipping',
                    'ends_at' => null,
                ];
            }
        }

        return null;
    }
}
