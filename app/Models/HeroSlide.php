<?php

namespace App\Models;

use App\Support\StorefrontPricing;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Lunar\Models\Language;
use Lunar\Models\Product;

/**
 * @property int $id
 * @property int|null $product_id
 * @property string|null $badge_tr
 * @property string|null $badge_en
 * @property string|null $title_tr
 * @property string|null $title_en
 * @property string|null $subtitle_tr
 * @property string|null $subtitle_en
 * @property string|null $cta_label_tr
 * @property string|null $cta_label_en
 * @property string|null $cta_url
 * @property string|null $image_path
 * @property int $sort_order
 * @property bool $is_active
 * @property Carbon|null $starts_at
 * @property Carbon|null $ends_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Product|null $product
 */
class HeroSlide extends Model
{
    use HasFactory;

    protected $fillable = [
        'product_id',
        'badge_tr',
        'badge_en',
        'title_tr',
        'title_en',
        'subtitle_tr',
        'subtitle_en',
        'cta_label_tr',
        'cta_label_en',
        'cta_url',
        'image_path',
        'sort_order',
        'is_active',
        'starts_at',
        'ends_at',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'sort_order' => 'integer',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query
            ->where('is_active', true)
            ->where(function (Builder $q): void {
                $q->whereNull('starts_at')
                    ->orWhere('starts_at', '<=', now());
            })
            ->where(function (Builder $q): void {
                $q->whereNull('ends_at')
                    ->orWhere('ends_at', '>=', now());
            });
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }

    /**
     * Get the localized string for a given field, with fallback to Turkish.
     */
    protected function getLocalized(string $fieldTr, string $fieldEn, ?string $locale = null): ?string
    {
        $locale = $locale ?? app()->getLocale();

        $value = match ($locale) {
            'en' => $this->{$fieldEn} ?? $this->{$fieldTr},
            default => $this->{$fieldTr} ?? $this->{$fieldEn},
        };

        return $value !== '' ? $value : null;
    }

    /**
     * Check if the slide has displayable content (title or product fallback).
     */
    public function isDisplayable(): bool
    {
        if ($this->title_tr || $this->title_en) {
            return true;
        }

        $product = $this->product;
        if ($product && $product->status === 'published' && $product->translateAttribute('name')) {
            return true;
        }

        return false;
    }

    /**
     * Resolve the slide data for storefront rendering.
     *
     * @param  string|null  $locale  'tr' or 'en' (default: app locale)
     * @return array{
     *     id: int,
     *     title: string|null,
     *     subtitle: string|null,
     *     badge: string|null,
     *     cta_label: string,
     *     cta_url: string,
     *     image_url: string|null,
     *     price: int|null,
     *     stock: int|null,
     *     product_id: int|null,
     *     product_slug: string|null,
     * }
     */
    public function toStorefrontArray(?string $locale = null): array
    {
        $locale = $locale ?? app()->getLocale();

        $product = $this->product;
        $publishedProduct = $product && $product->status === 'published' ? $product : null;

        // Title: localized override -> product name -> null
        $title = $this->getLocalized('title_tr', 'title_en', $locale);
        if (! $title && $publishedProduct) {
            $title = (string) $publishedProduct->translateAttribute('name');
        }

        // Subtitle: localized override -> product description -> null
        $subtitle = $this->getLocalized('subtitle_tr', 'subtitle_en', $locale);
        if (! $subtitle && $publishedProduct) {
            $subtitle = (string) $publishedProduct->translateAttribute('description');
        }

        // Badge: localized override
        $badge = $this->getLocalized('badge_tr', 'badge_en', $locale);

        // CTA label: localized override -> default based on product presence
        $ctaLabel = $this->getLocalized('cta_label_tr', 'cta_label_en', $locale);
        if (! $ctaLabel) {
            $ctaLabel = match ($locale) {
                'en' => $publishedProduct ? 'View Product' : 'Explore',
                default => $publishedProduct ? 'Ürünü İncele' : 'Keşfet',
            };
        }

        // CTA URL: custom -> product slug -> fallback
        $ctaUrl = $this->cta_url;
        if ($ctaUrl) {
            // Validate URL scheme - reject dangerous javascript: etc.
            if (! $this->isSafeUrl($ctaUrl)) {
                $ctaUrl = url('/urunler');
            } elseif (! parse_url($ctaUrl, PHP_URL_SCHEME)) {
                // Relative URL -> convert to absolute
                $ctaUrl = url($ctaUrl);
            }
        } elseif ($publishedProduct) {
            // Get URL for current locale, fallback to first URL
            $language = Language::where('code', $locale)->first();
            $slug = null;
            if ($language) {
                $slug = $publishedProduct->urls
                    ->where('language_id', $language->id)
                    ->first()?->slug;
            }
            $slug ??= $publishedProduct->urls->first()?->slug;
            $ctaUrl = $slug ? url('/urun/'.$slug) : url('/urunler');
        } else {
            $ctaUrl = url('/urunler');
        }

        // Image: custom image_path -> product media
        $imageUrl = null;
        if ($this->image_path) {
            $imageUrl = Storage::disk('public')->url($this->image_path);
        } elseif ($publishedProduct) {
            $media = $publishedProduct->media->first();
            $imageUrl = $media?->getUrl();
        }

        // Price & Stock: from product's first variant
        $price = null;
        $stock = null;
        if ($publishedProduct) {
            $variant = $publishedProduct->variants->first();
            if ($variant) {
                $price = StorefrontPricing::forVariantInclTax($variant);
                $stock = $variant->stock;
            }
        }

        return [
            'id' => $this->id,
            'title' => $title,
            'subtitle' => $subtitle,
            'badge' => $badge,
            'cta_label' => $ctaLabel,
            'cta_url' => $ctaUrl,
            'image_url' => $imageUrl,
            'price' => $price,
            'stock' => $stock,
            'product_id' => $publishedProduct?->id,
            'product_slug' => $publishedProduct?->urls->first()?->slug,
        ];
    }

    /**
     * Check if a URL is safe (http/https or relative, no javascript: etc.)
     */
    protected function isSafeUrl(string $url): bool
    {
        $parsed = parse_url($url);

        // Relative URLs are safe
        if (! isset($parsed['scheme'])) {
            return true;
        }

        // Only allow http/https
        return in_array(strtolower($parsed['scheme']), ['http', 'https'], true);
    }
}
