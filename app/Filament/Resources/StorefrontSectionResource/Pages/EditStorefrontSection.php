<?php

namespace App\Filament\Resources\StorefrontSectionResource\Pages;

use App\Filament\Resources\StorefrontSectionResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditStorefrontSection extends EditRecord
{
    protected static string $resource = StorefrontSectionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
