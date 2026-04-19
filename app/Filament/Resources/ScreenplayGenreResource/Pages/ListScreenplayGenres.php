<?php

namespace App\Filament\Resources\ScreenplayGenreResource\Pages;

use App\Filament\Resources\ScreenplayGenreResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListScreenplayGenres extends ListRecords
{
    protected static string $resource = ScreenplayGenreResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
