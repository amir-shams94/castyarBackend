<?php

namespace App\Filament\Resources\ScreenplayStatusResource\Pages;

use App\Filament\Resources\ScreenplayStatusResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListScreenplayStatuses extends ListRecords
{
    protected static string $resource = ScreenplayStatusResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
