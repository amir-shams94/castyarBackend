<?php

namespace App\Filament\Resources\ScreenplayResource\Pages;

use App\Filament\Resources\ScreenplayResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Str;

class CreateScreenplay extends CreateRecord
{
    protected static string $resource = ScreenplayResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        if (empty($data['slug']) && ! empty($data['title'])) {
            $data['slug'] = Str::slug($data['title']);
        }
        return $data;
    }
}
