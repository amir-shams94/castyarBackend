<?php

namespace App\Filament\Resources\ScreenplayTypeResource\Pages;

use App\Filament\Resources\ScreenplayTypeResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Str;

class CreateScreenplayType extends CreateRecord
{
    protected static string $resource = ScreenplayTypeResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        if (empty($data['slug']) && ! empty($data['name'])) {
            $data['slug'] = Str::slug($data['name']);
        }
        return $data;
    }
}
