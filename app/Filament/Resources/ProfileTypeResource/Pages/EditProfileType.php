<?php

namespace App\Filament\Resources\ProfileTypeResource\Pages;

use App\Filament\Resources\ProfileTypeResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditProfileType extends EditRecord
{
    protected static string $resource = ProfileTypeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
