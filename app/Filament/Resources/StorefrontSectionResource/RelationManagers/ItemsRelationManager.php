<?php

namespace App\Filament\Resources\StorefrontSectionResource\RelationManagers;

use App\Models\StorefrontSectionItem;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Lunar\Models\Collection;
use Lunar\Models\Product;

/**
 * Vitrin bloğuna ait ürün/koleksiyon öğelerinin yönetildiği ilişki tablosu.
 */
class ItemsRelationManager extends RelationManager
{
    protected static string $relationship = 'items';

    public static function getTitle(?object $ownerRecord, string $pageClass): string
    {
        return 'Vitrin Öğeleri';
    }

    public function getDefaultForm(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('product_id')
                ->label('Ürün')
                ->relationship('product', 'name')
                ->getOptionLabelFromRecordUsing(fn (Product $record): string => (string) $record->translateAttribute('name'))
                ->nullable()
                ->searchable()
                ->preload(),

            Select::make('collection_id')
                ->label('Koleksiyon')
                ->relationship('linkedCollection', 'name')
                ->getOptionLabelFromRecordUsing(fn (Collection $record): string => (string) $record->translateAttribute('name'))
                ->nullable()
                ->searchable()
                ->preload()
                ->helperText('Ürün seçilmediğinde Koleksiyon bazlı bağlantı kullanılır.'),

            TextInput::make('label_tr')
                ->label('Etiket (tr)')
                ->maxLength(120)
                ->placeholder('Özel etiket (Türkçe)'),

            TextInput::make('label_en')
                ->label('Etiket (en)')
                ->maxLength(120)
                ->placeholder('Custom label (English)'),

            TextInput::make('badge_tr')
                ->label('Rozet (tr)')
                ->maxLength(60)
                ->placeholder('Rozet (Türkçe)'),

            TextInput::make('badge_en')
                ->label('Rozet (en)')
                ->maxLength(60)
                ->placeholder('Badge (English)'),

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
                ->placeholder('https://example.com veya /ozel-sayfa'),

            FileUpload::make('image_path')
                ->label('Görsel')
                ->disk('public')
                ->directory('storefront-sections')
                ->image()
                ->maxSize(2048)
                ->nullable(),

            TextInput::make('sort_order')
                ->label('Sıralama')
                ->numeric()
                ->default(0)
                ->minValue(0),

            Toggle::make('is_active')
                ->label('Aktif')
                ->default(true),

            DateTimePicker::make('starts_at')
                ->label('Yayınlanma Başlangıcı')
                ->nullable()
                ->seconds(false),

            DateTimePicker::make('ends_at')
                ->label('Yayınlanma Bitişi')
                ->nullable()
                ->seconds(false)
                ->afterOrEqual('starts_at'),
        ])->columns(2);
    }

    public function getDefaultTable(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('image_url')
                    ->label('Görsel')
                    ->getStateUsing(fn (StorefrontSectionItem $record): ?string => $record->image_url)
                    ->height(48)
                    ->width(48)
                    ->rounded(),

                TextColumn::make('title')
                    ->label('Başlık')
                    ->getStateUsing(fn (StorefrontSectionItem $record): ?string => $record->toStorefrontArray()['title'])
                    ->searchable()
                    ->limit(40)
                    ->wrap(),

                TextColumn::make('type')
                    ->label('Tür')
                    ->getStateUsing(fn (StorefrontSectionItem $record): string => $record->product_id ? 'Ürün' : ($record->collection_id ? 'Koleksiyon' : '—'))
                    ->badge(),

                TextColumn::make('badge')
                    ->label('Rozet')
                    ->getStateUsing(fn (StorefrontSectionItem $record): ?string => $record->toStorefrontArray()['badge'])
                    ->badge()
                    ->limit(20),

                TextColumn::make('sort_order')
                    ->label('Sıra')
                    ->sortable()
                    ->alignCenter(),

                TextColumn::make('is_active')
                    ->label('Aktif')
                    ->getStateUsing(fn (StorefrontSectionItem $record): string => $record->is_active ? 'Evet' : 'Hayır')
                    ->badge()
                    ->color(fn (StorefrontSectionItem $record): string => $record->is_active ? 'success' : 'danger'),
            ])
            ->filters([
                SelectFilter::make('is_active')
                    ->label('Aktiflik')
                    ->options([
                        '1' => 'Aktif',
                        '0' => 'Pasif',
                    ])
                    ->native(false),
            ])
            ->defaultSort('sort_order', 'asc')
            ->reorderable('sort_order');
    }
}
