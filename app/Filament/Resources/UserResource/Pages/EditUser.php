<?php

namespace App\Filament\Resources\UserResource\Pages;

use App\Models\ProfileType;
use App\Filament\Resources\UserResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }

    protected function afterSave(): void
    {
        $user = $this->record;
        $profile = $user->profile;
        if (! $profile) {
            return;
        }
        $slugs = $user->profile_type ?? [];
        if (empty($slugs)) {
            return;
        }
        $firstSlug = is_array($slugs) ? ($slugs[0] ?? null) : $slugs;
        if (! $firstSlug) {
            return;
        }
        $type = ProfileType::where('slug', $firstSlug)->where('is_active', true)->first();
        if ($type && $profile->profile_type_id !== $type->id) {
            $profile->update(['profile_type_id' => $type->id]);
        }
    }
}
