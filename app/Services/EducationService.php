<?php

namespace App\Services;

use App\Models\User;

class EducationService
{
    public function userCanUseEducation(User $user): bool
    {
        return $user->profiles()->whereHas('profileType', fn ($q) => $q->where('can_use_education', true))->exists();
    }
}
