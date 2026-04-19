<?php

namespace App\Filament\Resources\ProfileResource\Pages;

use App\Filament\Forms\ProfileDynamicFormBuilder;
use App\Filament\Resources\ProfileResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewProfile extends ViewRecord
{
    protected static string $resource = ProfileResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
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
