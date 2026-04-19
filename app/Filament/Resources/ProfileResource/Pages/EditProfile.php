<?php

namespace App\Filament\Resources\ProfileResource\Pages;

use App\Filament\Forms\ProfileDynamicFormBuilder;
use App\Filament\Resources\ProfileResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditProfile extends EditRecord
{
    protected static string $resource = ProfileResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data = parent::mutateFormDataBeforeFill($data);
        $profileTypeId = $data['profile_type_id'] ?? $this->record->profile_type_id ?? null;

        return ProfileDynamicFormBuilder::normalizeDataForFill(
            $profileTypeId ? (int) $profileTypeId : null,
            $data
        );
    }
}
