<?php

namespace App\Filament\Resources\ScreenplayPriceTypeResource\Pages;

use App\Filament\Resources\ScreenplayPriceTypeResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListScreenplayPriceTypes extends ListRecords
{
    protected static string $resource = ScreenplayPriceTypeResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
