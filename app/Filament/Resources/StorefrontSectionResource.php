<?php

namespace App\Filament\Resources;

use App\Enums\StorefrontSectionType;
use App\Filament\Resources\StorefrontSectionResource\Pages\CreateStorefrontSection;
use App\Filament\Resources\StorefrontSectionResource\Pages\EditStorefrontSection;
use App\Filament\Resources\StorefrontSectionResource\Pages\ListStorefrontSections;
use App\Filament\Resources\StorefrontSectionResource\RelationManagers\ItemsRelationManager;
use App\Models\StorefrontSection;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Lunar\Models\Collection;

/**
 * Vitrin bloklarını (Yuvarlak Slider, 3'lü Kampanya Banner, Yatay Ürün
 * Karuseli, Popüler Kategoriler) ve öğelerini yönetir. collection_id null
 * olduğunda blok Ana Sayfa'ya aittir.
 */
class StorefrontSectionResource extends Resource
{
    protected static ?string $model = StorefrontSection::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-rectangle-stack';

    protected static ?int $navigationSort = 61;

    public static function getLabel(): string
    {
        return 'Vitrin Bloğu';
    }

    public static function getPluralLabel(): string
    {
        return 'Vitrin Blokları';
    }

    public static function getNavigationLabel(): string
    {
        return 'Vitrin Blokları';
    }

    public static function getNavigationGroup(): ?string
    {
        return 'Katalog';
    }

    public static function getDefaultForm(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('collection_id')
                ->label('Koleksiyon (null = Ana Sayfa)')
                ->relationship('collection', 'name')
                ->getOptionLabelFromRecordUsing(fn (Collection $record): string => (string) $record->translateAttribute('name'))
                ->nullable()
                ->searchable()
                ->preload()
                ->helperText('Boş bırakılırsa blok Ana Sayfa vitrinine eklenir.'),

            Select::make('type')
                ->label('Bloq Türü')
                ->options(
                    collect(StorefrontSectionType::cases())
                        ->mapWithKeys(fn (StorefrontSectionType $type): array => [$type->value => $type->label()])
                        ->all()
                )
                ->native(false)
                ->required(),

            TextInput::make('title_tr')
                ->label('Başlık (tr)')
                ->maxLength(160)
                ->placeholder('Başlık (Türkçe)'),

            TextInput::make('title_en')
                ->label('Başlık (en)')
                ->maxLength(160)
                ->placeholder('Title (English)'),

            TextInput::make('subtitle_tr')
                ->label('Alt Başlık (tr)')
                ->maxLength(255)
                ->placeholder('Alt başlık (Türkçe)'),

            TextInput::make('subtitle_en')
                ->label('Alt Başlık (en)')
                ->maxLength(255)
                ->placeholder('Subtitle (English)'),

            TextInput::make('cta_label_tr')
                ->label('Buton Etiketi (tr)')
                ->maxLength(60)
                ->placeholder('Buton etiketi (Türkçe)'),

            TextInput::make('cta_label_en')
                ->label('Buton Etiketi (en)')
                ->maxLength(60)
                ->placeholder('Button label (English)'),

            TextInput::make('cta_url')
                ->label('CTA Bağlantısı')
                ->maxLength(255)
                ->placeholder('https://example.com veya /ozel-sayfa')
                ->helperText('Boş bırakılırsa ilgili koleksiyon/ürün sayfasına gider. Güvenli olmayan şemalar reddedilir.'),

            TextInput::make('sort_order')
                ->label('Sıralama')
                ->numeric()
                ->default(0)
                ->minValue(0)
                ->helperText('Düşük değerler önce görünür.'),

            Toggle::make('is_active')
                ->label('Aktif')
                ->default(true)
                ->helperText('Pasif bloklar vitrinde gösterilmez.'),

            DateTimePicker::make('starts_at')
                ->label('Yayınlanma Başlangıcı')
                ->nullable()
                ->seconds(false)
                ->helperText('Bu tarihten önce blok gösterilmez.'),

            DateTimePicker::make('ends_at')
                ->label('Yayınlanma Bitişi')
                ->nullable()
                ->seconds(false)
                ->afterOrEqual('starts_at')
                ->helperText('Bu tarihten sonra blok gösterilmez.'),
        ])->columns(2);
    }

    public static function getDefaultTable(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('items.image_url')
                    ->label('Örnek Görsel')
                    ->getStateUsing(fn (StorefrontSection $record): ?string => $record->items->first()?->image_url)
                    ->height(48)
                    ->width(48)
                    ->rounded(),

                TextColumn::make('type')
                    ->label('Tür')
                    ->getStateUsing(fn (StorefrontSection $record): string => $record->type?->label() ?? $record->type)
                    ->badge()
                    ->searchable(),

                TextColumn::make('title')
                    ->label('Başlık')
                    ->getStateUsing(fn (StorefrontSection $record): ?string => $record->toStorefrontArray()['title'])
                    ->searchable()
                    ->limit(40)
                    ->wrap(),

                TextColumn::make('collection_name')
                    ->label('Koleksiyon')
                    ->getStateUsing(fn (StorefrontSection $record): ?string => $record->collection?->translateAttribute('name') ?: 'Ana Sayfa')
                    ->searchable()
                    ->limit(30)
                    ->placeholder('Ana Sayfa'),

                TextColumn::make('sort_order')
                    ->label('Sıra')
                    ->sortable()
                    ->alignCenter(),

                IconColumn::make('is_active')
                    ->label('Aktif')
                    ->boolean()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('collection_id')
                    ->label('Koleksiyon')
                    ->relationship('collection', 'name')
                    ->nullable()
                    ->placeholder('Ana Sayfa'),

                SelectFilter::make('type')
                    ->label('Tür')
                    ->options(
                        collect(StorefrontSectionType::cases())
                            ->mapWithKeys(fn (StorefrontSectionType $type): array => [$type->value => $type->label()])
                            ->all()
                    )
                    ->native(false),

                SelectFilter::make('is_active')
                    ->label('Aktiflik')
                    ->options([
                        '1' => 'Aktif',
                        '0' => 'Pasif',
                    ])
                    ->native(false),
            ])
            ->recordActions([
                EditAction::make(),
                Action::make('toggle_active')
                    ->label(fn (StorefrontSection $record): string => $record->is_active ? 'Pasif Yap' : 'Aktif Yap')
                    ->icon(fn (StorefrontSection $record): string => $record->is_active ? 'heroicon-o-eye-slash' : 'heroicon-o-eye')
                    ->color(fn (StorefrontSection $record): string => $record->is_active ? 'warning' : 'success')
                    ->action(function (StorefrontSection $record): void {
                        $record->update(['is_active' => ! $record->is_active]);
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('sort_order', 'asc')
            ->reorderable('sort_order');
    }

    public static function getDefaultPages(): array
    {
        return [
            'index' => ListStorefrontSections::route('/'),
            'create' => CreateStorefrontSection::route('/create'),
            'edit' => EditStorefrontSection::route('/{record}/edit'),
        ];
    }

    public static function getDefaultRelations(): array
    {
        return [
            ItemsRelationManager::class,
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with('collection')->with('items');
    }

    public static function getPages(): array
    {
        return static::getDefaultPages();
    }
}
