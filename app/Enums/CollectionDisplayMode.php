<?php

namespace App\Enums;

/**
 * Koleksiyonun storefront görünüm modu.
 *
 * - Plp: Klasik kategori listesi (sol filtre sütunu + ürün ızgara).
 * - Hub: Modüler vitin hub'ı (banner, slider, karusel blokları).
 */
enum CollectionDisplayMode: string
{
    case Plp = 'plp';

    case Hub = 'hub';

    public function label(): string
    {
        return match (app()->getLocale()) {
            'en' => match ($this) {
                self::Plp => 'PLP',
                self::Hub => 'Hub',
            },
            default => match ($this) {
                self::Plp => 'PLP (Kategori Listesi)',
                self::Hub => 'Hub (Vitrin)',
            },
        };
    }
}
