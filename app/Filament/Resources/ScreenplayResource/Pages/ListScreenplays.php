<?php

namespace App\Filament\Resources\ScreenplayResource\Pages;

use App\Filament\Resources\ScreenplayResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListScreenplays extends ListRecords
{
    protected static string $resource = ScreenplayResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
