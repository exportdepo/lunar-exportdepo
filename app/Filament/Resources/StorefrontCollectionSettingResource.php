<?php

namespace App\Filament\Resources;

use App\Enums\CollectionDisplayMode;
use App\Filament\Resources\StorefrontCollectionSettingResource\Pages\CreateStorefrontCollectionSetting;
use App\Filament\Resources\StorefrontCollectionSettingResource\Pages\EditStorefrontCollectionSetting;
use App\Filament\Resources\StorefrontCollectionSettingResource\Pages\ListStorefrontCollectionSettings;
use App\Models\StorefrontCollectionSetting;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Lunar\Models\Attribute;
use Lunar\Models\Collection;

/**
 * Koleksiyon bazlı storefront görünüm ayarlarının (PLP / Hub, hızlı filtre,
 * izin verilen öznitelikler) yönetildiği Filament kaynağı.
 */
class StorefrontCollectionSettingResource extends Resource
{
    protected static ?string $model = StorefrontCollectionSetting::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-adjustments-horizontal';

    protected static ?int $navigationSort = 60;

    public static function getLabel(): string
    {
        return 'Koleksiyon Vitrin Ayarı';
    }

    public static function getPluralLabel(): string
    {
        return 'Koleksiyon Vitrin Ayarları';
    }

    public static function getNavigationLabel(): string
    {
        return 'Vitrin Koleksiyon Ayarları';
    }

    public static function getNavigationGroup(): ?string
    {
        return 'Katalog';
    }

    public static function getDefaultForm(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('collection_id')
                ->label('Koleksiyon')
                ->relationship('collection', 'name')
                ->getOptionLabelFromRecordUsing(fn (Collection $record): string => (string) $record->translateAttribute('name'))
                ->required()
                ->searchable()
                ->preload(),

            Select::make('display_mode')
                ->label('Görünüm Modu')
                ->options(
                    collect(CollectionDisplayMode::cases())
                        ->mapWithKeys(fn (CollectionDisplayMode $mode): array => [$mode->value => $mode->label()])
                        ->all()
                )
                ->native(false)
                ->required(),

            Toggle::make('show_quick_filters')
                ->label('Yatay Hızlı Filtre Aktif')
                ->helperText('PLP sayfasında üst yatay hızlı filtre şeridinin gösterilip gösterilmeyeceğini belirler.')
                ->default(true),

            TagsInput::make('filterable_attribute_ids')
                ->label('İzin Verilen Öznitelikler')
                ->helperText('Boş bırakıldığında koleksiyondaki tüm filterable ürün öznitelikleri geçerlidir. Seçildiğinde yalnızca bu ID\'ler filtre panelinde ve PDP teknik tablosunda kullanılır.')
                ->options(
                    Attribute::query()
                        ->where('attribute_type', 'product')
                        ->where('filterable', true)
                        ->pluck('name', 'id')
                        ->all()
                )
                ->placeholder('Öznitelik seçin...'),
        ]);
    }

    public static function getDefaultTable(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('collection.name')
                    ->label('Koleksiyon')
                    ->getStateUsing(fn (StorefrontCollectionSetting $record): ?string => $record->collection?->translateAttribute('name'))
                    ->searchable()
                    ->limit(40),

                TextColumn::make('display_mode')
                    ->label('Mod')
                    ->getStateUsing(fn (StorefrontCollectionSetting $record): string => $record->display_mode?->label() ?? $record->display_mode)
                    ->badge()
                    ->searchable(),

                IconColumn::make('show_quick_filters')
                    ->label('Hızlı Filtre')
                    ->boolean(),

                TextColumn::make('filterable_attribute_count')
                    ->label('Öznitelik Sayısı')
                    ->getStateUsing(fn (StorefrontCollectionSetting $record): int => count($record->filterable_attribute_ids ?? []))
                    ->alignCenter(),

                TextColumn::make('created_at')
                    ->label('Oluşturulma')
                    ->dateTime()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('display_mode')
                    ->label('Görünüm Modu')
                    ->options(
                        collect(CollectionDisplayMode::cases())
                            ->mapWithKeys(fn (CollectionDisplayMode $mode): array => [$mode->value => $mode->label()])
                            ->all()
                    )
                    ->native(false),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                DeleteBulkAction::make(),
            ]);
    }

    public static function getDefaultPages(): array
    {
        return [
            'index' => ListStorefrontCollectionSettings::route('/'),
            'create' => CreateStorefrontCollectionSetting::route('/create'),
            'edit' => EditStorefrontCollectionSetting::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with('collection');
    }

    public static function getPages(): array
    {
        return static::getDefaultPages();
    }
}
