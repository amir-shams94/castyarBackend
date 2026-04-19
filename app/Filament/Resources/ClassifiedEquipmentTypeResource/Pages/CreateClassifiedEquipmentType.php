<?php

namespace App\Filament\Resources\ClassifiedEquipmentTypeResource\Pages;

use App\Filament\Resources\ClassifiedEquipmentTypeResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Str;

class CreateClassifiedEquipmentType extends CreateRecord
{
    protected static string $resource = ClassifiedEquipmentTypeResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        if (empty($data['slug']) && ! empty($data['name'])) {
            $data['slug'] = Str::slug($data['name']);
        }
        return $data;
    }
}
