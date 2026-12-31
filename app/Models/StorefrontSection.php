<?php

namespace App\Models;

use App\Enums\StorefrontSectionType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Lunar\Models\Collection;

/**
 * Storefront vitin bloğu (hero slider, banner ızgara, karusel, kategori vb.).
 *
 * @property int $id
 * @property int|null $collection_id
 * @property StorefrontSectionType $type
 * @property string|null $title_tr
 * @property string|null $title_en
 * @property string|null $subtitle_tr
 * @property string|null $subtitle_en
 * @property string|null $cta_label_tr
 * @property string|null $cta_label_en
 * @property string|null $cta_url
 * @property array|null $config
 * @property int $sort_order
 * @property bool $is_active
 * @property Carbon|null $starts_at
 * @property Carbon|null $ends_at
 * @property-read Collection|null $collection
 * @property-read HasMany $items
 */
class StorefrontSection extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'type' => StorefrontSectionType::class,
            'config' => 'array',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
        ];
    }

    public function collection(): BelongsTo
    {
        return $this->belongsTo(Collection::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(StorefrontSectionItem::class, 'storefront_section_id');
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

    public function scopeForHome(Builder $query): Builder
    {
        return $query->whereNull('collection_id');
    }

    public function scopeForCollection(Builder $query, int $collectionId): Builder
    {
        return $query->where('collection_id', $collectionId);
    }

    /**
     * Vitrin rendering'i için diziye dönüştürür (tr/en lokalizasyonlu, güvenli URL).
     *
     * @return array{
     *     id: int,
     *     type: string,
     *     type_label: string,
     *     title: string|null,
     *     subtitle: string|null,
     *     cta_label: string|null,
     *     cta_url: string|null,
     *     config: array,
     *     sort_order: int,
     *     is_active: bool,
     * }
     */
    public function toStorefrontArray(?string $locale = null): array
    {
        $locale = $locale ?? app()->getLocale();

        $ctaUrl = $this->cta_url;
        if ($ctaUrl && ! $this->isSafeUrl($ctaUrl)) {
            $ctaUrl = null;
        }
        if ($ctaUrl && ! parse_url($ctaUrl, PHP_URL_SCHEME)) {
            $ctaUrl = url($ctaUrl);
        }

        return [
            'id' => $this->id,
            'type' => $this->type?->value,
            'type_label' => $this->type?->label(),
            'title' => $this->getLocalized('title_tr', 'title_en', $locale),
            'subtitle' => $this->getLocalized('subtitle_tr', 'subtitle_en', $locale),
            'cta_label' => $this->getLocalized('cta_label_tr', 'cta_label_en', $locale),
            'cta_url' => $ctaUrl,
            'config' => $this->config ?? [],
            'sort_order' => $this->sort_order,
            'is_active' => $this->is_active,
        ];
    }

    protected function getLocalized(string $fieldTr, string $fieldEn, ?string $locale = null): ?string
    {
        $locale = $locale ?? app()->getLocale();

        $value = match ($locale) {
            'en' => $this->{$fieldEn} ?? $this->{$fieldTr},
            default => $this->{$fieldTr} ?? $this->{$fieldEn},
        };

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
