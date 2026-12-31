<?php

namespace App\Models;

use App\Enums\CollectionDisplayMode;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Lunar\Models\Collection;

/**
 * Koleksiyon bazlı storefront görünüm ayarları.
 *
 * @property int $id
 * @property int $collection_id
 * @property CollectionDisplayMode $display_mode
 * @property bool $show_quick_filters
 * @property array|null $filterable_attribute_ids
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Collection $collection
 */
class StorefrontCollectionSetting extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'display_mode' => CollectionDisplayMode::class,
            'show_quick_filters' => 'boolean',
            'filterable_attribute_ids' => 'array',
        ];
    }

    public function collection(): BelongsTo
    {
        return $this->belongsTo(Collection::class);
    }

    /**
     * Koleksiyonun görünüm modunu döner; kayıt yoksa varsayılan Plp.
     */
    public static function displayModeFor(int $collectionId): CollectionDisplayMode
    {
        $setting = self::where('collection_id', $collectionId)->first();

        return $setting?->display_mode ?? CollectionDisplayMode::Plp;
    }

    /**
     * Koleksiyon için izin verilen öznitelik ID'lerini döner.
     * null olduğunda koleksiyondaki tüm filterable ürün öznitelikleri geçerlidir.
     */
    public static function filterableAttributeIdsFor(int $collectionId): ?array
    {
        $setting = self::where('collection_id', $collectionId)->first();

        return $setting?->filterable_attribute_ids;
    }
}
