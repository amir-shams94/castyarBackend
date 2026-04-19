<?php

namespace App\Filament\Resources\ClassifiedEquipmentTypeResource\Pages;

use App\Filament\Resources\ClassifiedEquipmentTypeResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListClassifiedEquipmentTypes extends ListRecords
{
    protected static string $resource = ClassifiedEquipmentTypeResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
