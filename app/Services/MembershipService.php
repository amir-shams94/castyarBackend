<?php

namespace App\Services;

use App\Models\CollaborationRequest;
use App\Models\MembershipPlan;
use App\Models\User;
use App\Models\UserDailyUsage;

class MembershipService
{
    public const FREE_SEARCH_LIMIT_PER_DAY = 10;
    public const SILVER_COLLABORATION_REQUESTS_PER_MONTH = 50;
    public const FREE_SCRIPT_PAGES = 0;      // فقط خلاصه
    public const SILVER_SCRIPT_PAGES = 30;
    public const GOLD_SCRIPT_PAGES = null;   // نامحدود = full
    public const PLATINUM_SCRIPT_PAGES = null;

    public function getActivePlan(User $user): ?MembershipPlan
    {
        $sub = $user->activeSubscription;
        if (! $sub || ! $sub->isActive()) {
            return MembershipPlan::where('slug', MembershipPlan::SLUG_FREE)->first();
        }
        return $sub->plan;
    }

    public function getPlanSlug(User $user): string
    {
        $plan = $this->getActivePlan($user);
        return $plan ? $plan->slug : MembershipPlan::SLUG_FREE;
    }

    public function searchLimitPerDay(User $user): ?int
    {
        $slug = $this->getPlanSlug($user);
        if ($slug !== MembershipPlan::SLUG_FREE) {
            return null;
        }
        return self::FREE_SEARCH_LIMIT_PER_DAY;
    }

    public function canSearch(User $user): bool
    {
        $limit = $this->searchLimitPerDay($user);
        if ($limit === null) {
            return true;
        }
        $used = UserDailyUsage::getSearchCountForDate($user->id, today()->toDateString());
        return $used < $limit;
    }

    public function searchCountToday(User $user): int
    {
        return UserDailyUsage::getSearchCountForDate($user->id, today()->toDateString());
    }

    public function recordSearch(User $user): array
    {
        $limit = $this->searchLimitPerDay($user);
        $used = UserDailyUsage::incrementSearchCount($user->id);
        return [
            'search_count_today' => $used,
            'search_limit' => $limit,
            'can_search' => $limit === null || $used <= $limit,
        ];
    }

    public function collaborationRequestLimitPerMonth(User $user): ?int
    {
        $slug = $this->getPlanSlug($user);
        if (in_array($slug, [MembershipPlan::SLUG_GOLD, MembershipPlan::SLUG_PLATINUM], true)) {
            return null;
        }
        if ($slug === MembershipPlan::SLUG_SILVER) {
            return self::SILVER_COLLABORATION_REQUESTS_PER_MONTH;
        }
        return 0;
    }

    public function collaborationRequestsUsedThisMonth(User $user): int
    {
        return CollaborationRequest::where('applicant_id', $user->id)
            ->whereMonth('created_at', now()->month)
            ->whereYear('created_at', now()->year)
            ->count();
    }

    public function canSendCollaborationRequest(User $user): bool
    {
        $limit = $this->collaborationRequestLimitPerMonth($user);
        if ($limit === null) {
            return true;
        }
        $used = $this->collaborationRequestsUsedThisMonth($user);
        return $used < $limit;
    }

    public function maxScriptPages(User $user): ?int
    {
        $slug = $this->getPlanSlug($user);
        return match ($slug) {
            MembershipPlan::SLUG_FREE => self::FREE_SCRIPT_PAGES,
            MembershipPlan::SLUG_SILVER => self::SILVER_SCRIPT_PAGES,
            MembershipPlan::SLUG_GOLD, MembershipPlan::SLUG_PLATINUM => self::GOLD_SCRIPT_PAGES,
            default => self::FREE_SCRIPT_PAGES,
        };
    }

    public function hasFullWriterHallAccess(User $user): bool
    {
        return in_array($this->getPlanSlug($user), [MembershipPlan::SLUG_GOLD, MembershipPlan::SLUG_PLATINUM], true);
    }

    public function showProfileOnTopOfSearch(User $user): bool
    {
        return in_array($this->getPlanSlug($user), [MembershipPlan::SLUG_GOLD, MembershipPlan::SLUG_PLATINUM], true);
    }

    public function noAds(User $user): bool
    {
        return $this->getPlanSlug($user) !== MembershipPlan::SLUG_FREE;
    }

    public function unlimitedBookmarks(User $user): bool
    {
        return $this->getPlanSlug($user) !== MembershipPlan::SLUG_FREE;
    }

    public function hasProBadge(User $user): bool
    {
        return $this->getPlanSlug($user) === MembershipPlan::SLUG_PLATINUM;
    }

    public function usageSummary(User $user): array
    {
        $plan = $this->getActivePlan($user);
        $searchLimit = $this->searchLimitPerDay($user);
        $searchUsed = $this->searchCountToday($user);
        $collabLimit = $this->collaborationRequestLimitPerMonth($user);
        $collabUsed = $this->collaborationRequestsUsedThisMonth($user);

        return [
            'membership' => [
                'plan_slug' => $plan?->slug ?? MembershipPlan::SLUG_FREE,
                'plan_name' => $plan?->name ?? 'رایگان',
                'ends_at' => $user->activeSubscription?->ends_at?->toIso8601String(),
            ],
            'search' => [
                'used_today' => $searchUsed,
                'limit_per_day' => $searchLimit,
                'unlimited' => $searchLimit === null,
            ],
            'collaboration_requests' => [
                'used_this_month' => $collabUsed,
                'limit_per_month' => $collabLimit,
                'unlimited' => $collabLimit === null,
            ],
            'features' => [
                'max_script_pages' => $this->maxScriptPages($user),
                'writer_hall_full_access' => $this->hasFullWriterHallAccess($user),
                'profile_on_top' => $this->showProfileOnTopOfSearch($user),
                'no_ads' => $this->noAds($user),
                'unlimited_bookmarks' => $this->unlimitedBookmarks($user),
                'pro_badge' => $this->hasProBadge($user),
            ],
        ];
    }
}
