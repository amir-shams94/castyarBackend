<?php

namespace App\Filament\Resources\ScreenplayTypeResource\Pages;

use App\Filament\Resources\ScreenplayTypeResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListScreenplayTypes extends ListRecords
{
    protected static string $resource = ScreenplayTypeResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
