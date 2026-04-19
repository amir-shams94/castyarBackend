<?php

namespace App\Filament\Resources\EducationArticleResource\Pages;

use App\Filament\Resources\EducationArticleResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Str;

class CreateEducationArticle extends CreateRecord
{
    protected static string $resource = EducationArticleResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        if (empty($data['slug']) && ! empty($data['title'])) {
            $data['slug'] = Str::slug($data['title']);
        }
        return $data;
    }
}
