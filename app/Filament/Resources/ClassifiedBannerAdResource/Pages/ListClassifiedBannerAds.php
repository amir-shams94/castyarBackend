<?php

namespace App\Filament\Resources\ClassifiedBannerAdResource\Pages;

use App\Filament\Resources\ClassifiedBannerAdResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListClassifiedBannerAds extends ListRecords
{
    protected static string $resource = ClassifiedBannerAdResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
