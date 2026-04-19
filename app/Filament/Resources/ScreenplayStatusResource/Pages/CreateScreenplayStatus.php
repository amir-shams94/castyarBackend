<?php

namespace App\Filament\Resources\ScreenplayStatusResource\Pages;

use App\Filament\Resources\ScreenplayStatusResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Str;

class CreateScreenplayStatus extends CreateRecord
{
    protected static string $resource = ScreenplayStatusResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        if (empty($data['slug']) && ! empty($data['name'])) {
            $data['slug'] = Str::slug($data['name']);
        }
        return $data;
    }
}
