<?php

namespace App\Filament\Resources\ClassifiedCityResource\Pages;

use App\Filament\Resources\ClassifiedCityResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListClassifiedCities extends ListRecords
{
    protected static string $resource = ClassifiedCityResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
