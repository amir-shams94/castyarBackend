<?php

namespace App\Filament\Resources\ScreenplayGenreResource\Pages;

use App\Filament\Resources\ScreenplayGenreResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Str;

class CreateScreenplayGenre extends CreateRecord
{
    protected static string $resource = ScreenplayGenreResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        if (empty($data['slug']) && ! empty($data['name'])) {
            $data['slug'] = Str::slug($data['name']);
        }
        return $data;
    }
}
