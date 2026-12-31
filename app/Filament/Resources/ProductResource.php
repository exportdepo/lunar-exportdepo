<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ProductResource\Pages\ManageProductMedia;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Connection;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Log;
use Lunar\Admin\Filament\Resources\ProductResource as LunarProductResource;
use Lunar\Admin\Filament\Resources\ProductResource\Pages\ManageProductMedia as LunarManageProductMedia;
use Lunar\Base\Traits\Searchable;
use Lunar\Models\Tag;

/**
 * Lunar ProductResource override'ı: panel ürün listesine "Etiketler"
 * kolonu ve etiket filtresi ekler; medya sayfasında düzenleme sırasında
 * görsel değiştirmeye izin veren kendi sayfamızı kullanır.
 *
 * Ayrıca küresel arama (global search) sorgusunu genişleterek
 * `attribute_data` JSON kolonundaki `name`, `description`, `features`
 * alanlarını Türkçe karakter duyarlı arama ile dahil eder.
 */
class ProductResource extends LunarProductResource
{
    /**
     * Medya sayfasını kendi sayfamızla değiştirir (edit modunda dosya değiştirme).
     */
    public static function getDefaultPages(): array
    {
        $pages = parent::getDefaultPages();

        $pages['media'] = ManageProductMedia::route('/{record}/media');

        return $pages;
    }

    /**
     * Alt navigasyondaki medya sekmesi kendi sayfamıza işaret etsin.
     */
    public static function getDefaultSubNavigation(): array
    {
        return array_map(
            fn (string $page): string => $page === LunarManageProductMedia::class ? ManageProductMedia::class : $page,
            parent::getDefaultSubNavigation(),
        );
    }

    public static function getLunarTableColumns(): array
    {
        return LunarProductResource::getTableColumns();
    }

    public static function getDefaultTable(Table $table): Table
    {
        $table = parent::getDefaultTable($table);

        $recordActions = $table->getRecordActions();
        $recordActions[] = Action::make('stock_plus_10')
            ->label('Stok +10')
            ->icon('heroicon-o-plus')
            ->color('success')
            ->tooltip('İlk varyantın stoğunu 10 artırır')
            ->action(fn ($record) => $record->variants()->orderBy('id', 'asc')->first()?->increment('stock', 10));

        return $table
            ->columns(static::getTableColumns())
            ->filters([
                SelectFilter::make('tags')
                    ->label(__('lunarpanel::product.form.tags.label'))
                    ->relationship('tags', 'value')
                    ->multiple()
                    ->preload(),
                SelectFilter::make('low_stock')
                    ->label('Düşük stok (<= 5)')
                    ->options([
                        'yes' => 'Evet',
                        'no' => 'Hayır',
                    ])
                    ->filter(fn (Builder $query, array $value) => match ($value['value'] ?? null) {
                        'yes' => $query->whereHas('variants', fn ($q) => $q->orderBy('id', 'asc')->limit(1)->where('stock', '<=', 5)),
                        'no' => $query->whereHas('variants', fn ($q) => $q->orderBy('id', 'asc')->limit(1)->where('stock', '>', 5)),
                        default => $query,
                    }),
                ...$table->getFilters(),
            ])
            ->recordActions($recordActions);
    }

    public static function getTagsTableColumn(): TextColumn
    {
        return TextColumn::make('tags.value')
            ->label(__('lunarpanel::product.form.tags.label'))
            ->badge()
            ->separator(', ')
            ->toggleable();
    }

    public static function getTableColumns(): array
    {
        return [
            ...static::getLunarTableColumns(),
            static::getTagsTableColumn(),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with('tags');
    }

    public static function tagFilterOptions(): array
    {
        return Tag::query()->orderBy('value')->pluck('value', 'id')->all();
    }

    /**
     * Küresel arama (global search) için aranacak öznitelikleri döndürür.
     * Sadece standart ilişkisel öznitelikleri içerir.
     * JSON kolon aramaları `applyGlobalSearchAttributeConstraints` içinde
     * ayrı olarak işlenir.
     *
     * @return array<string>
     */
    public static function getGloballySearchableAttributes(): array
    {
        return [
            'variants.sku',
            'tags.value',
        ];
    }

    /**
     * Küresel arama kısıtlamalarını uygular.
     *
     * SQLite'de Türkçe karakter (I/ı, İ/i, Ş/ş, Ğ/ğ, Ü/ü, Ö/ö, Ç/ç)
     * büyük/küçük harf eşleştirmesi `LIKE` ile güvenilir olmadığı için,
     * arama teriminin Türkçe locale uyumlu küçük harf, büyük harf ve
     * baş harfi büyük varyantlarını `OR` ile güvenli bound parameter ile eşleştirir.
     *
     * Bu metot hem standart aramaları (variants.sku, tags.value)
     * hem de JSON kolon aramalarını (attribute_data->name.value, vb.)
     * tek bir sorguda doğru OR mantığıyla birleştirir.
     */
    protected static function applyGlobalSearchAttributeConstraints(Builder $query, string $search): void
    {
        $scoutEnabled = config('lunar.panel.scout_enabled', false);
        $isScoutSearchable = in_array(Searchable::class, class_uses_recursive(static::getModel()));

        if ($scoutEnabled && $isScoutSearchable) {
            // Scout etkinse ebeveyn implementasyonunu kullan
            parent::applyGlobalSearchAttributeConstraints($query, $search);

            return;
        }

        /** @var Connection $databaseConnection */
        $databaseConnection = $query->getConnection();

        // Filament'ın standart arama terimi işleme
        $search = \Filament\Support\generate_search_term_expression(
            $search,
            static::isGlobalSearchForcedCaseInsensitive(),
            $databaseConnection
        );

        // Kelimeleri böl (Filament'ın shouldSplitGlobalSearchTerms mantığıyla uyumlu)
        $searchWords = array_filter(
            str_getcsv(preg_replace('/(\s|\x{3164}|\x{1160})+/u', ' ', $search), separator: ' ', escape: '\\'),
            fn ($word): bool => filled($word),
        );

        foreach ($searchWords as $searchWord) {
            $query->where(function (Builder $query) use ($searchWord, $databaseConnection): void {
                $isFirst = true;

                // 1. Standart ilişkisel arama öznitelikleri (variants.sku, tags.value)
                // Filament'ın applyGlobalSearchAttributeConstraint mantığını manuel uygula
                // çünkü JSON path'ler (json_extract) whereHas ile çalışmaz
                $standardAttributes = ['variants.sku', 'tags.value'];

                foreach ($standardAttributes as $searchAttribute) {
                    $whereClause = $isFirst ? 'where' : 'orWhere';

                    $query->when(
                        str($searchAttribute)->contains('.'),
                        function (Builder $q) use ($databaseConnection, $searchAttribute, $searchWord, $whereClause): void {
                            $q->{"{$whereClause}Has"}(
                                (string) str($searchAttribute)->beforeLast('.'),
                                fn (Builder $subQ) => $subQ->where(
                                    \Filament\Support\generate_search_column_expression(
                                        $subQ->qualifyColumn((string) str($searchAttribute)->afterLast('.')),
                                        static::isGlobalSearchForcedCaseInsensitive(),
                                        $databaseConnection
                                    ),
                                    'like',
                                    "%{$searchWord}%"
                                )
                            );
                        },
                        fn (Builder $q) => $q->{$whereClause}(
                            \Filament\Support\generate_search_column_expression(
                                $q->qualifyColumn($searchAttribute),
                                static::isGlobalSearchForcedCaseInsensitive(),
                                $databaseConnection
                            ),
                            'like',
                            "%{$searchWord}%"
                        )
                    );

                    $isFirst = false;
                }

                // 2. JSON kolonları için arama (attribute_data içindeki name, description, features)
                // Türkçe locale ile case varyantları üret
                $variants = static::generateTurkishCaseVariants($searchWord);

                // JSON path'leri
                $jsonPaths = [
                    'name' => '$.name.value',
                    'description' => '$.description.value',
                    'features' => '$.features.value',
                ];

                foreach ($jsonPaths as $alias => $path) {
                    foreach ($variants as $variant) {
                        $whereClause = $isFirst ? 'where' : 'orWhere';

                        $query->{$whereClause}(function (Builder $subQuery) use ($path, $variant): void {
                            $subQuery->whereRaw(
                                'json_extract(attribute_data, ?) LIKE ?',
                                [$path, "%{$variant}%"]
                            );
                        });

                        $isFirst = false;
                    }
                }
            });
        }
    }

    /**
     * Türkçe locale (tr_TR) uyumlu case varyantları üretir.
     * SQLite LIKE işleminde Türkçe I/ı, İ/i, Ş/ş, Ğ/ğ, Ü/ü, Ö/ö, Ç/ç
     * eşleşmesi için orijinal, lowercase, uppercase ve title case varyantlarını döndürür.
     *
     * PHP'nin mb_strtolower/mb_strtoupper Türkçe locale ile I/ı ve İ/i
     * dönüşümlerini doğru yapmayabildiği için, bu dönüşümleri manuel
     * strtr ile gerçekleştirip ardından mb fonksiyonlarını çağırıyoruz.
     *
     * @return array<int, string>
     */
    protected static function generateTurkishCaseVariants(string $word): array
    {
        // Türkçe küçük harf dönüşümü: I -> ı, İ -> i, sonra mb_strtolower
        $turkishLowerMap = [
            'I' => 'ı',
            'İ' => 'i',
        ];
        $lower = mb_strtolower(strtr($word, $turkishLowerMap), 'UTF-8');

        // Türkçe büyük harf dönüşümü: i -> İ, ı -> I, sonra mb_strtoupper
        $turkishUpperMap = [
            'i' => 'İ',
            'ı' => 'I',
        ];
        $upper = mb_strtoupper(strtr($word, $turkishUpperMap), 'UTF-8');

        // Türkçe Title Case: ilk karakter büyük harf kuralı, kalan küçük harf kuralı
        // mb_substr kullanarak UTF-8 karakterleri doğru işle
        $firstChar = mb_substr($word, 0, 1, 'UTF-8');
        $rest = mb_substr($word, 1, null, 'UTF-8');
        $titleFirst = mb_strtoupper(strtr($firstChar, $turkishUpperMap), 'UTF-8');
        $titleRest = mb_strtolower(strtr($rest, $turkishLowerMap), 'UTF-8');
        $title = $titleFirst.$titleRest;

        // Benzersiz varyantları topla
        $variants = array_unique([
            $word,        // Orijinal (kullanıcı girdisi)
            $lower,       // Türkçe küçük harf
            $upper,       // Türkçe büyük harf
            $title,       // Türkçe Title Case
        ]);

        // Debug logging
        Log::info('generateTurkishCaseVariants', [
            'input' => $word,
            'lower' => $lower,
            'upper' => $upper,
            'title' => $title,
            'variants' => array_values($variants),
        ]);

        // SQLite'un LIKE operatörü varsayılan olarak case-insensitive çalışır
        // (ASCII için), ama Türkçe karakterler için değil.
        // Bu yüzden hem orijinal hem de case varyantlarını deniyoruz.
        // Bazı SQLite build'lerinde ICU desteği varsa case-insensitive
        // Türkçe çalışabilir, ama buna güvenmemek daha güvenli.

        return array_values($variants);
    }
}
