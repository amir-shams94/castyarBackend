<?php

namespace App\Filament\Resources\ProfileResource\Pages;

use App\Filament\Resources\ProfileResource;
use Filament\Resources\Pages\CreateRecord;

class CreateProfile extends CreateRecord
{
    protected static string $resource = ProfileResource::class;

    public function mutateFormDataBeforeCreate(array $data): array
    {
        $userId = request()->query('user_id');
        if ($userId !== null && $userId !== '') {
            $data['user_id'] = (int) $userId;
        }

        return $data;
    }
}
