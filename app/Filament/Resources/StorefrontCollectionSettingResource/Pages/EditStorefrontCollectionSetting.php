<?php

namespace App\Filament\Resources\StorefrontCollectionSettingResource\Pages;

use App\Filament\Resources\StorefrontCollectionSettingResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditStorefrontCollectionSetting extends EditRecord
{
    protected static string $resource = StorefrontCollectionSettingResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
