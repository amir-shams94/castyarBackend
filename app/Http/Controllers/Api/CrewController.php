<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Follow;
use App\Models\Profile;
use App\Models\ProfilePost;
use App\Models\User;
use App\Services\ProfileFieldFormatter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class CrewController extends Controller
{
    /**
     * لیست عوامل سینما و تئاتر (فقط پروفایل‌های موجود).
     * فیلتر: role (نام نقش)، crew_role_id، role_slug، city، profile_type_slug. جستجو: q (نام یا alias).
     */
    public function index(Request $request): JsonResponse
    {
        $query = Profile::approved()
            ->with(['user:id,name,email', 'crewRoles:id,name,slug', 'media']);

        if ($role = $request->query('role')) {
            $query->whereHas('crewRoles', fn ($q) => $q->where('name', $role));
        }
        if ($roleId = $request->query('crew_role_id')) {
            $query->whereHas('crewRoles', fn ($q) => $q->where('crew_roles.id', $roleId));
        }
        if ($roleSlug = $request->query('role_slug')) {
            $query->whereHas('crewRoles', fn ($q) => $q->where('slug', $roleSlug));
        }
        if ($city = $request->query('city')) {
            $query->where('city', $city);
        }
        if ($typeSlug = trim((string) $request->query('profile_type_slug'))) {
            $query->whereHas('profileType', fn ($tq) => $tq->where('slug', $typeSlug));
        }
        if ($q = trim((string) $request->query('q'))) {
            $query->where(function ($qb) use ($q) {
                $qb->whereHas('user', fn ($uq) => $uq->where('name', 'like', '%'.$q.'%'))
                    ->orWhere('alias', 'like', '%'.$q.'%');
            });
        }

        $profiles = $query->paginate($request->query('per_page', 15));

        $data = $profiles->getCollection()->map(function (Profile $p) {
            $roles = $p->crewRoles->pluck('name')->toArray();
            $followersCount = Follow::where('followable_type', User::class)->where('followable_id', $p->user_id)->count();
            $avatarUrl = null;
            $firstMedia = $p->media->where('type', 'avatar')->first() ?? $p->media->first();
            if ($firstMedia && $firstMedia->path) {
                $avatarUrl = Storage::disk($firstMedia->disk ?? 'public')->url($firstMedia->path);
            }
            return [
                'id' => $p->user_id,
                'profile_id' => $p->id,
                'name' => $p->user->name ?? $p->alias ?? 'نامشخص',
                'role' => $roles[0] ?? null,
                'roles' => $roles,
                'city' => $p->city,
                'rating' => '۴.۰',
                'avatar' => $avatarUrl,
                'is_verified' => $p->is_verified,
                'followers' => $followersCount,
                'link' => '/crew/'.$p->user_id,
                'profile_url' => '/crew/'.$p->user_id,
            ];
        });

        return response()->json([
            'data' => $data,
            'meta' => [
                'current_page' => $profiles->currentPage(),
                'last_page' => $profiles->lastPage(),
                'per_page' => $profiles->perPage(),
                'total' => $profiles->total(),
            ],
        ]);
    }

    /**
     * id می‌تواند user_id یا profile_id باشد (هر کاربر چند پروفایل می‌تواند داشته باشد).
     * پروفایل‌های در انتظار تایید هم نمایش داده می‌شوند تا صفحه crew برای صاحب پروفایل و بازدیدکننده درست لود شود.
     */
    public function show(Request $request, string $id): JsonResponse
    {
        $userId = Profile::where('id', $id)->value('user_id') ?? User::find($id)?->id;
        if (! $userId) {
            abort(404);
        }

        $user = User::find($userId);
        if (! $user) {
            abort(404);
        }

        $profiles = Profile::query()
            ->with(['user:id,name,email', 'profileType.fields', 'crewRoles', 'media'])
            ->where('user_id', $userId)
            ->orderBy('id')
            ->get();

        if ($profiles->isEmpty()) {
            abort(404);
        }

        $primaryProfile = $profiles->first();
        $followersCount = Follow::where('followable_type', User::class)->where('followable_id', $user->id)->count();
        $followingCount = Follow::where('follower_id', $user->id)->where('followable_type', User::class)->count();
        $isFollowing = false;
        if ($request->user()) {
            $isFollowing = Follow::where('follower_id', $request->user()->id)
                ->where('followable_type', User::class)
                ->where('followable_id', $user->id)
                ->exists();
        }

        $name = $user->name ?? $primaryProfile->alias ?? 'نامشخص';
        $roles = $primaryProfile->crewRoles->pluck('name')->toArray();
        $data = $primaryProfile->data ?? [];
        $firstName = $data['first_name'] ?? null;
        $lastName = $data['last_name'] ?? null;
        if (! $firstName && ! $lastName && $name) {
            $parts = preg_split('/\s+/u', trim($name), 2);
            $firstName = $parts[0] ?? null;
            $lastName = $parts[1] ?? null;
        }

        $avatarUrl = null;
        $firstMedia = $primaryProfile->media()->where('type', 'avatar')->first()
            ?? $primaryProfile->media()->first();
        if ($firstMedia && $firstMedia->path) {
            $avatarUrl = Storage::disk($firstMedia->disk ?? 'public')->url($firstMedia->path);
        }

        $resume = $primaryProfile->resume ?? [];
        $works = collect($resume)->map(function ($item, $i) {
            return [
                'id' => $item['id'] ?? $i + 1,
                'title' => $item['title'] ?? $item['name'] ?? 'نمونه‌کار',
                'role' => $item['role'] ?? null,
                'year' => $item['year'] ?? null,
                'type' => $item['type'] ?? 'فیلم',
                'poster' => $item['poster'] ?? $item['image'] ?? null,
                'image' => $item['image'] ?? $item['poster'] ?? null,
            ];
        })->values()->toArray();

        $profileIds = $profiles->pluck('id')->toArray();
        $latestPosts = ProfilePost::query()
            ->whereIn('profile_id', $profileIds)
            ->posts()
            ->published()
            ->orderByDesc('published_at')
            ->limit(10)
            ->get();
        $postsForApi = $latestPosts->map(fn (ProfilePost $p) => [
            'id' => $p->id,
            'title' => $p->title ?? $p->caption ?? 'پست',
            'caption' => $p->caption,
            'image' => $p->image_path ? Storage::disk($p->image_disk ?? 'public')->url($p->image_path) : null,
            'published_at' => $p->published_at?->toIso8601String(),
            'to' => '/crew/'.$user->id.'/post/'.$p->id,
            'user_name' => $name,
            'user_role' => $roles[0] ?? null,
            'user_link' => '/crew/'.$user->id,
        ]);

        $latestStories = ProfilePost::query()
            ->whereIn('profile_id', $profileIds)
            ->stories()
            ->published()
            ->orderByDesc('published_at')
            ->limit(20)
            ->get();
        $storiesForApi = $latestStories->map(fn (ProfilePost $p) => [
            'id' => $p->id,
            'title' => $p->title ?? $name,
            'image' => $p->image_path ? Storage::disk($p->image_disk ?? 'public')->url($p->image_path) : null,
            'to' => '/crew/'.$user->id.'/story/'.$p->id,
            'expires_at' => $p->expires_at?->toIso8601String(),
        ]);

        $profilesFormatted = $profiles->map(fn (Profile $p) => $this->formatProfileForCrew($p, $followersCount));

        return response()->json([
            'id' => $user->id,
            'name' => $name,
            'first_name' => $firstName,
            'last_name' => $lastName,
            'nickname' => $primaryProfile->alias,
            'birth_date' => $data['birth_date'] ?? null,
            'languages' => $data['languages'] ?? [],
            'dialects' => $data['dialects'] ?? [],
            'image' => $avatarUrl,
            'avatar' => $avatarUrl,
            'photo' => $avatarUrl,
            'roles' => $roles,
            'city' => $primaryProfile->city,
            'rating' => '۴.۲',
            'is_verified' => $primaryProfile->is_verified,
            'followers' => $followersCount,
            'following' => $followingCount,
            'projects_count' => 0,
            'bio' => $primaryProfile->bio,
            'skills' => $primaryProfile->skills ?? [],
            'height' => $primaryProfile->height,
            'age' => $primaryProfile->age,
            'eye_color' => $primaryProfile->eye_color,
            'resume' => $resume,
            'works' => $works,
            'portfolio' => $works,
            'samples' => $works,
            'review_count' => 0,
            'gallery' => [],
            'is_following' => $isFollowing,
            'posts' => $postsForApi,
            'stories' => $storiesForApi,
            'profiles' => $profilesFormatted,
        ]);
    }

    private function formatProfileForCrew(Profile $profile, int $followersCount): array
    {
        return ProfileFieldFormatter::formatForApi($profile, $followersCount);
    }
}
