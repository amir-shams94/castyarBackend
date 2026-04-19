<?php

namespace App\Filament\Resources\ProfileTypeResource\Pages;

use App\Filament\Resources\ProfileTypeResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListProfileTypes extends ListRecords
{
    protected static string $resource = ProfileTypeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
