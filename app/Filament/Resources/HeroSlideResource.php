<?php

namespace App\Filament\Resources;

use App\Filament\Resources\HeroSlideResource\Pages\CreateHeroSlide;
use App\Filament\Resources\HeroSlideResource\Pages\EditHeroSlide;
use App\Filament\Resources\HeroSlideResource\Pages\ListHeroSlides;
use App\Models\HeroSlide;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Lunar\Models\Product;

class HeroSlideResource extends Resource
{
    protected static ?string $model = HeroSlide::class;

    protected static ?string $permission = null;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-photo';

    protected static ?int $navigationSort = 55;

    public static function getLabel(): string
    {
        return 'Vitrin Slaytı';
    }

    public static function getPluralLabel(): string
    {
        return 'Vitrin Slaytları';
    }

    public static function getNavigationLabel(): string
    {
        return 'Vitrin Slaytları';
    }

    public static function getNavigationGroup(): ?string
    {
        return 'Katalog';
    }

    public static function getDefaultForm(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Ürün ve Görsel')->schema([
                Select::make('product_id')
                    ->label('Bağlı Ürün')
                    ->relationship(
                        name: 'product',
                        titleAttribute: 'id',
                        modifyQueryUsing: fn (Builder $query) => $query
                            ->where('status', 'published')
                            ->with(['urls', 'media'])
                    )
                    ->getOptionLabelFromRecordUsing(fn (Product $record) => (string) $record->translateAttribute('name'))
                    ->searchable()
                    ->preload()
                    ->placeholder('Ürün seçilmedi — başlık, açıklama ve görsel manuel girilmeli'),

                FileUpload::make('image_path')
                    ->label('Özel Görsel')
                    ->disk('public')
                    ->directory('hero-slides')
                    ->image()
                    ->maxSize(2048)
                    ->nullable()
                    ->helperText('Boş bırakılırsa seçili ürünün ana görseli kullanılır.'),
            ])->columns(2),

            Section::make('Türkçe İçerik (tr)')->schema([
                TextInput::make('badge_tr')
                    ->label('Rozet')
                    ->maxLength(60)
                    ->placeholder('Örn: Yeni Sezon, %20 İndirim'),
                TextInput::make('title_tr')
                    ->label('Başlık')
                    ->maxLength(160)
                    ->required(fn (Get $get): bool => ! $get('product_id'))
                    ->placeholder('Ürün seçili değilse zorunlu'),
                TextInput::make('subtitle_tr')
                    ->label('Alt Başlık')
                    ->placeholder('Ürün seçili değilse zorunlu')
                    ->required(fn (Get $get): bool => ! $get('product_id')),
                TextInput::make('cta_label_tr')
                    ->label('Buton Etiketi')
                    ->maxLength(60)
                    ->placeholder('Boşsa: "Ürünü İncele" / "Keşfet"'),
            ])->columns(2),

            Section::make('İngilizce İçerik (en)')->schema([
                TextInput::make('badge_en')
                    ->label('Rozet')
                    ->maxLength(60)
                    ->placeholder('Örn: New Season, 20% Off'),
                TextInput::make('title_en')
                    ->label('Başlık')
                    ->maxLength(160)
                    ->required(fn (Get $get): bool => ! $get('product_id'))
                    ->placeholder('Ürün seçili değilse zorunlu'),
                TextInput::make('subtitle_en')
                    ->label('Alt Başlık')
                    ->placeholder('Ürün seçili değilse zorunlu')
                    ->required(fn (Get $get): bool => ! $get('product_id')),
                TextInput::make('cta_label_en')
                    ->label('Buton Etiketi')
                    ->maxLength(60)
                    ->placeholder('Boşsa: "View Product" / "Explore"'),
            ])->columns(2),

            Section::make('Bağlantı ve Yayınlama')->schema([
                TextInput::make('cta_url')
                    ->label('Özel Bağlantı (CTA URL)')
                    ->maxLength(255)
                    ->placeholder('https://example.com veya /ozel-sayfa')
                    ->helperText('Boş bırakılırsa bağlı ürün sayfasına gider. Güvenli olmayan şemalar (javascript:) reddedilir.'),
                TextInput::make('sort_order')
                    ->label('Sıralama')
                    ->numeric()
                    ->default(0)
                    ->minValue(0)
                    ->helperText('Düşük değerler önce görünür.'),
                Toggle::make('is_active')
                    ->label('Aktif')
                    ->default(true)
                    ->helperText('Pasif slaytlar vitrinde gösterilmez.'),
                DateTimePicker::make('starts_at')
                    ->label('Yayınlanma Başlangıcı')
                    ->nullable()
                    ->seconds(false)
                    ->helperText('Bu tarihten önce slayt gösterilmez.'),
                DateTimePicker::make('ends_at')
                    ->label('Yayınlanma Bitişi')
                    ->nullable()
                    ->seconds(false)
                    ->helperText('Bu tarihten sonra slayt gösterilmez.')
                    ->afterOrEqual('starts_at'),
            ])->columns(2),
        ]);
    }

    public static function getDefaultTable(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('image_url')
                    ->label('Görsel')
                    ->getStateUsing(fn (HeroSlide $record): ?string => $record->toStorefrontArray()['image_url'])
                    ->height(48)
                    ->width(48)
                    ->circular(),

                TextColumn::make('title')
                    ->label('Başlık')
                    ->getStateUsing(fn (HeroSlide $record): ?string => $record->toStorefrontArray()['title'])
                    ->searchable()
                    ->limit(40)
                    ->wrap(),

                TextColumn::make('product_name')
                    ->label('Bağlı Ürün')
                    ->getStateUsing(fn (HeroSlide $record): ?string => $record->product?->translateAttribute('name'))
                    ->searchable()
                    ->limit(30)
                    ->placeholder('—'),

                TextColumn::make('badge')
                    ->label('Rozet')
                    ->getStateUsing(fn (HeroSlide $record): ?string => $record->toStorefrontArray()['badge'])
                    ->badge()
                    ->color('info')
                    ->limit(20),

                TextColumn::make('sort_order')
                    ->label('Sıra')
                    ->sortable()
                    ->alignCenter(),

                IconColumn::make('is_active')
                    ->label('Aktif')
                    ->boolean()
                    ->sortable(),

                TextColumn::make('schedule')
                    ->label('Zamanlama')
                    ->getStateUsing(fn (HeroSlide $record): string => self::formatSchedule($record))
                    ->placeholder('Süresiz'),
            ])
            ->filters([
                TernaryFilter::make('is_active')
                    ->label('Aktiflik')
                    ->placeholder('Hepsi')
                    ->trueLabel('Aktif')
                    ->falseLabel('Pasif'),
            ])
            ->recordActions([
                EditAction::make(),
                Action::make('toggle_active')
                    ->label(fn (HeroSlide $record): string => $record->is_active ? 'Pasif Yap' : 'Aktif Yap')
                    ->icon(fn (HeroSlide $record): string => $record->is_active ? 'heroicon-o-eye-slash' : 'heroicon-o-eye')
                    ->color(fn (HeroSlide $record): string => $record->is_active ? 'warning' : 'success')
                    ->action(function (HeroSlide $record): void {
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

    protected static function formatSchedule(HeroSlide $record): string
    {
        $parts = [];

        if ($record->starts_at) {
            $parts[] = 'Başlangıç: '.$record->starts_at->format('d.m.Y H:i');
        }

        if ($record->ends_at) {
            $parts[] = 'Bitiş: '.$record->ends_at->format('d.m.Y H:i');
        }

        return implode(' • ', $parts);
    }

    public static function getDefaultPages(): array
    {
        return [
            'index' => ListHeroSlides::route('/'),
            'create' => CreateHeroSlide::route('/create'),
            'edit' => EditHeroSlide::route('/{record}/edit'),
        ];
    }

    public static function getPages(): array
    {
        return static::getDefaultPages();
    }
}
