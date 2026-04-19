<?php

namespace App\Filament\Resources\EducationArticleResource\Pages;

use App\Filament\Resources\EducationArticleResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditEducationArticle extends EditRecord
{
    protected static string $resource = EducationArticleResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
