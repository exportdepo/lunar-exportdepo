<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ContactMessageResource\Pages\CreateContactMessage;
use App\Filament\Resources\ContactMessageResource\Pages\EditContactMessage;
use App\Filament\Resources\ContactMessageResource\Pages\ListContactMessages;
use App\Filament\Resources\ContactMessageResource\Pages\ViewContactMessage;
use App\Models\ContactMessage;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class ContactMessageResource extends Resource
{
    protected static ?string $model = ContactMessage::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-envelope';

    protected static ?int $navigationSort = 90;

    protected static ?string $recordTitleAttribute = 'subject';

    public static function getLabel(): string
    {
        return 'İletişim İletisi';
    }

    public static function getPluralLabel(): string
    {
        return 'İletişim İletileri';
    }

    public static function getNavigationLabel(): string
    {
        return 'İletişim İletileri';
    }

    public static function getNavigationGroup(): ?string
    {
        return 'Müşteri';
    }

    public static function getNavigationBadge(): ?string
    {
        return (string) static::getModel()::query()->where('is_read', false)->count();
    }

    public static function getNavigationBadgeColor(): string|array|null
    {
        return static::getModel()::query()->where('is_read', false)->count() > 0 ? 'danger' : 'success';
    }

    public static function getDefaultForm(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->schema([
                TextInput::make('name')
                    ->label('Ad Soyad')
                    ->required()
                    ->maxLength(100),
                TextInput::make('email')
                    ->label('E-posta')
                    ->email()
                    ->required()
                    ->maxLength(100),
                TextInput::make('subject')
                    ->label('Konu')
                    ->required()
                    ->maxLength(150),
                Textarea::make('message')
                    ->label('Mesaj')
                    ->required()
                    ->columnSpanFull(),
                Toggle::make('is_read')
                    ->label('Okundu'),
            ])->columns(2),
        ]);
    }

    public static function getDefaultTable(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Ad Soyad')
                    ->searchable(),
                TextColumn::make('email')
                    ->label('E-posta')
                    ->searchable(),
                TextColumn::make('subject')
                    ->label('Konu')
                    ->searchable(),
                TextColumn::make('message')
                    ->label('Mesaj')
                    ->limit(80),
                IconColumn::make('is_read')
                    ->label('Okundu')
                    ->boolean(),
                TextColumn::make('created_at')
                    ->label('Tarih')
                    ->dateTime('d.m.Y H:i')
                    ->sortable(),
            ])
            ->filters([
                TernaryFilter::make('is_read')
                    ->label('Okunma durumu')
                    ->placeholder('Hepsi')
                    ->trueLabel('Okunmuş')
                    ->falseLabel('Okunmamış'),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                Action::make('mark_as_read')
                    ->label('Okundu işaretle')
                    ->icon('heroicon-o-check')
                    ->color('success')
                    ->visible(fn ($record) => ! $record->is_read)
                    ->action(fn ($record) => $record->update(['is_read' => true])),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    Action::make('mark_as_read_bulk')
                        ->label('Seçilenleri okundu işaretle')
                        ->icon('heroicon-o-check')
                        ->color('success')
                        ->action(fn ($records) => $records->each->update(['is_read' => true])),
                    DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('created_at', 'desc');
    }

    public static function getDefaultPages(): array
    {
        return [
            'index' => ListContactMessages::route('/'),
            'create' => CreateContactMessage::route('/create'),
            'edit' => EditContactMessage::route('/{record}/edit'),
            'view' => ViewContactMessage::route('/{record}'),
        ];
    }

    public static function getPages(): array
    {
        return static::getDefaultPages();
    }
}
