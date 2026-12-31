<?php

namespace App\Filament\Resources\StorefrontSectionResource\Pages;

use App\Filament\Resources\StorefrontSectionResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListStorefrontSections extends ListRecords
{
    protected static string $resource = StorefrontSectionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
