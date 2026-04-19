<?php

namespace App\Filament\Resources\ClassifiedCityResource\Pages;

use App\Filament\Resources\ClassifiedCityResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Str;

class CreateClassifiedCity extends CreateRecord
{
    protected static string $resource = ClassifiedCityResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        if (empty($data['slug']) && ! empty($data['name'])) {
            $data['slug'] = Str::slug($data['name']);
        }
        return $data;
    }
}
