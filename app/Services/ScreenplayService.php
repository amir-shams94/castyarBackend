<?php

namespace App\Services;

use App\Models\User;

class ScreenplayService
{
    public function userCanUseScreenplay(User $user): bool
    {
        return $user->profiles()->whereHas('profileType', fn ($q) => $q->where('can_use_screenplay', true))->exists();
    }

    public function userHasVipAccess(User $user): bool
    {
        $subscription = $user->activeSubscription;
        return $subscription && $subscription->isActive();
    }

    public function userHasPurchasedScreenplay(User $user, int $screenplayId): bool
    {
        return $user->screenplayPurchases()->where('screenplay_id', $screenplayId)->exists();
    }
}
