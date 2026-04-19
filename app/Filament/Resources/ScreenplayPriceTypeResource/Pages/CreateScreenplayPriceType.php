<?php

namespace App\Filament\Resources\ScreenplayPriceTypeResource\Pages;

use App\Filament\Resources\ScreenplayPriceTypeResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Str;

class CreateScreenplayPriceType extends CreateRecord
{
    protected static string $resource = ScreenplayPriceTypeResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        if (empty($data['slug']) && ! empty($data['name'])) {
            $data['slug'] = Str::slug($data['name']);
        }
        return $data;
    }
}
