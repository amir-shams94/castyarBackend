<?php

namespace App\Filament\Resources\ContentPostResource\Pages;

use App\Filament\Resources\ContentPostResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Str;

class CreateContentPost extends CreateRecord
{
    protected static string $resource = ContentPostResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        if (empty($data['slug']) && ! empty($data['title'])) {
            $data['slug'] = Str::slug($data['title']);
        }
        return $data;
    }
}
