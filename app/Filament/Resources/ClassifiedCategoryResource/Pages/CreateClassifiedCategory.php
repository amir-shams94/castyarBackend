<?php

namespace App\Filament\Resources\ClassifiedCategoryResource\Pages;

use App\Filament\Resources\ClassifiedCategoryResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Str;

class CreateClassifiedCategory extends CreateRecord
{
    protected static string $resource = ClassifiedCategoryResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        if (empty($data['slug']) && ! empty($data['name'])) {
            $data['slug'] = Str::slug($data['name']);
        }
        return $data;
    }
}
