<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Lunar\Models\Collection;
use Lunar\Models\Product;

/**
 * Storefront vitin bloğuna ait tek bir öğe (ürün veya koleksiyon).
 *
 * @property int $id
 * @property int $storefront_section_id
 * @property int|null $product_id
 * @property int|null $collection_id
 * @property string|null $label_tr
 * @property string|null $label_en
 * @property string|null $subtitle_tr
 * @property string|null $subtitle_en
 * @property string|null $badge_tr
 * @property string|null $badge_en
 * @property string|null $cta_label_tr
 * @property string|null $cta_label_en
 * @property string|null $cta_url
 * @property string|null $image_path
 * @property int $sort_order
 * @property bool $is_active
 * @property Carbon|null $starts_at
 * @property Carbon|null $ends_at
 * @property-read StorefrontSection $section
 * @property-read Product|null $product
 * @property-read Collection|null $linkedCollection
 */
class StorefrontSectionItem extends Model
{
    protected $guarded = [];

    public function section(): BelongsTo
    {
        return $this->belongsTo(StorefrontSection::class, 'storefront_section_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function linkedCollection(): BelongsTo
    {
        return $this->belongsTo(Collection::class, 'collection_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)
            ->where(function (Builder $q): void {
                $q->whereNull('starts_at')
                    ->orWhere('starts_at', '<=', now());
            })->where(function (Builder $q): void {
                $q->whereNull('ends_at')
                    ->orWhere('ends_at', '>=', now());
            });
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }

    /**
     * Vitrin rendering'i için diziye dönüştürür.
     *
     * Öncelik: özel alan -> bağlı collection/product -> güvenli varsayılan;
     * cta_url için isSafeUrl() kontrolü uygulanır.
     *
     * @return array{
     *     id: int,
     *     title: string|null,
     *     subtitle: string|null,
     *     badge: string|null,
     *     cta_label: string|null,
     *     cta_url: string|null,
     *     image_path: string|null,
     *     image_url: string|null,
     *     product_id: int|null,
     *     collection_id: int|null,
     *     sort_order: int,
     * }
     */
    public function toStorefrontArray(): array
    {
        $ctaUrl = $this->cta_url;
        if ($ctaUrl && ! $this->isSafeUrl($ctaUrl)) {
            $ctaUrl = null;
        }
        if ($ctaUrl && ! parse_url($ctaUrl, PHP_URL_SCHEME)) {
            $ctaUrl = url($ctaUrl);
        }

        $title = $this->getLocalized('label_tr', 'label_en');
        if (! $title) {
            if ($this->linkedCollection) {
                $title = (string) $this->linkedCollection->translateAttribute('name');
            } elseif ($this->product) {
                $title = (string) $this->product->translateAttribute('name');
            }
        }

        $imageUrl = null;
        if ($this->image_path) {
            // /images/... ile başlayan yollar public/ altında doğrudan erişilebilir (asset)
            // storage/... yolları Storage disk'i üzerinden çözülür
            if (str_starts_with($this->image_path, '/images/') || str_starts_with($this->image_path, 'images/')) {
                $imageUrl = asset(ltrim($this->image_path, '/'));
            } else {
                $imageUrl = Storage::disk('public')->url($this->image_path);
            }
        }

        return [
            'id' => $this->id,
            'title' => $title,
            'subtitle' => $this->getLocalized('subtitle_tr', 'subtitle_en'),
            'badge' => $this->getLocalized('badge_tr', 'badge_en'),
            'cta_label' => $this->getLocalized('cta_label_tr', 'cta_label_en'),
            'cta_url' => $ctaUrl,
            'image_path' => $this->image_path,
            'image_url' => $imageUrl,
            'product_id' => $this->product_id,
            'collection_id' => $this->collection_id,
            'sort_order' => $this->sort_order,
        ];
    }

    protected function getLocalized(string $fieldTr, string $fieldEn): ?string
    {
        $value = $this->{$fieldTr} ?? $this->{$fieldEn};

        return $value !== '' ? $value : null;
    }

    protected function isSafeUrl(string $url): bool
    {
        $parsed = parse_url($url);

        if (! isset($parsed['scheme'])) {
            return true;
        }

        return in_array(strtolower($parsed['scheme']), ['http', 'https'], true);
    }
}
