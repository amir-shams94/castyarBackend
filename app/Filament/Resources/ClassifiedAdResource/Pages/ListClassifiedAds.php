<?php

namespace App\Filament\Resources\ClassifiedAdResource\Pages;

use App\Filament\Resources\ClassifiedAdResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListClassifiedAds extends ListRecords
{
    protected static string $resource = ClassifiedAdResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
