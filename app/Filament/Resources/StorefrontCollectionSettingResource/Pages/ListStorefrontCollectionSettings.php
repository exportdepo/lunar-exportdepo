<?php

namespace App\Filament\Resources\StorefrontCollectionSettingResource\Pages;

use App\Filament\Resources\StorefrontCollectionSettingResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListStorefrontCollectionSettings extends ListRecords
{
    protected static string $resource = StorefrontCollectionSettingResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
