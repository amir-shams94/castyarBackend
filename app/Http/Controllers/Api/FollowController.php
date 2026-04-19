<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Follow;
use App\Models\User;
use App\Models\Profile;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FollowController extends Controller
{
    public function show(Request $request, string $id): JsonResponse
    {
        $user = User::findOrFail($id);
        $type = $request->query('type', 'followers');
        $perPage = (int) $request->query('per_page', 20);

        if ($type === 'followers') {
            $follows = Follow::with('follower.profile.crewRoles')
                ->where('followable_type', User::class)
                ->where('followable_id', $user->id)
                ->paginate($perPage);
            $items = $follows->getCollection()->map(fn (Follow $f) => $this->formatUserForList($f->follower));
        } else {
            $follows = Follow::with('followable')
                ->where('follower_id', $user->id)
                ->where('followable_type', User::class)
                ->paginate($perPage);
            $items = $follows->getCollection()->map(fn (Follow $f) => $this->formatUserForList($f->followable));
        }

        return response()->json([
            'data' => $items->values()->all(),
            'meta' => [
                'current_page' => $follows->currentPage(),
                'last_page' => $follows->lastPage(),
                'per_page' => $follows->perPage(),
                'total' => $follows->total(),
            ],
        ], 200, [], JSON_UNESCAPED_UNICODE);
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'user_id' => 'required|integer|exists:users,id',
        ]);
        $userId = (int) $request->input('user_id');
        $me = $request->user();
        if ($userId === $me->id) {
            return response()->json(['message' => 'نمی‌توانید خودتان را دنبال کنید.'], 422);
        }
        $exists = Follow::where('follower_id', $me->id)
            ->where('followable_type', User::class)
            ->where('followable_id', $userId)
            ->exists();
        if ($exists) {
            return response()->json(['message' => 'قبلاً دنبال کرده‌اید.'], 422);
        }
        Follow::create([
            'follower_id' => $me->id,
            'followable_type' => User::class,
            'followable_id' => $userId,
        ]);
        return response()->json(['message' => 'با موفقیت دنبال شد.'], 201);
    }

    public function destroy(Request $request, string $id): JsonResponse
    {
        $userId = (int) $id;
        $me = $request->user();
        $deleted = Follow::where('follower_id', $me->id)
            ->where('followable_type', User::class)
            ->where('followable_id', $userId)
            ->delete();
        if (!$deleted) {
            return response()->json(['message' => 'این کاربر را دنبال نمی‌کردید.'], 422);
        }
        return response()->json(['message' => 'انجام شد.'], 200);
    }

    private function formatUserForList(?User $user): array
    {
        if (!$user) {
            return ['id' => 0, 'name' => 'نامشخص', 'role' => null, 'city' => null, 'avatar' => null];
        }
        $profile = Profile::where('user_id', $user->id)->with('crewRoles')->first();
        $role = $profile && $profile->crewRoles->isNotEmpty()
            ? $profile->crewRoles->first()->name
            : (is_array($user->profile_type) ? (($user->profile_type)[0] ?? null) : ($user->profile_type ?? null));
        return [
            'id' => $user->id,
            'name' => $user->name,
            'role' => $role,
            'city' => $profile->city ?? null,
            'avatar' => null,
        ];
    }
}
