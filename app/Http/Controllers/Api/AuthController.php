<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Follow;
use App\Models\Profile;
use App\Models\ProfilePost;
use App\Models\ProfileType;
use App\Models\Project;
use App\Models\Role;
use App\Models\User;
use App\Services\EducationService;
use App\Services\MembershipService;
use App\Services\ProfileFieldFormatter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    private const OTP_TTL_SECONDS = 300; // 5 minutes
    private const OTP_CACHE_PREFIX = 'castyar_otp:';

    public function login(Request $request): JsonResponse
    {
        $request->validate([
            'phone' => 'required|string',
            'password' => 'required',
        ]);

        $phone = $this->normalizePhone($request->phone);
        $user = User::where('phone', $phone)->first();
        if (! $user || ! Hash::check($request->password, $user->password)) {
            throw ValidationException::withMessages(['phone' => ['شماره همراه یا رمز عبور نادرست است.']]);
        }

        $token = $user->createToken('castyar-api')->plainTextToken;

        return response()->json([
            'token' => $token,
            'token_type' => 'Bearer',
            'user' => $this->userResponse($user),
            'needs_profile' => $this->userNeedsProfile($user),
        ]);
    }

    /** درخواست ارسال کد یکبار مصرف برای ورود یا ثبت‌نام */
    public function sendOtp(Request $request): JsonResponse
    {
        $request->validate(['phone' => 'required|string']);

        $phone = $this->normalizePhone($request->phone);

        $code = (string) random_int(100000, 999999);
        Cache::put(self::OTP_CACHE_PREFIX . $phone, [
            'code' => $code,
            'expires_at' => now()->addSeconds(self::OTP_TTL_SECONDS)->toIso8601String(),
        ], self::OTP_TTL_SECONDS);

        // در محیط توسعه می‌توان کد را برگرداند یا در لاگ نوشت
        $devCode = config('app.env') !== 'production' ? $code : null;

        return response()->json([
            'message' => 'کد تأیید به شماره شما ارسال شد.',
            'expires_in' => self::OTP_TTL_SECONDS,
            ...($devCode !== null ? ['dev_code' => $devCode] : []),
        ]);
    }

    /** ورود یا ثبت‌نام با کد یکبار مصرف */
    public function verifyOtp(Request $request): JsonResponse
    {
        $request->validate([
            'phone' => 'required|string',
            'code' => 'required|string|size:6',
        ]);

        $phone = $this->normalizePhone($request->phone);
        $cached = Cache::get(self::OTP_CACHE_PREFIX . $phone);

        if (! $cached || ($cached['code'] ?? '') !== $request->code) {
            throw ValidationException::withMessages(['code' => ['کد وارد شده نادرست یا منقضی است.']]);
        }

        Cache::forget(self::OTP_CACHE_PREFIX . $phone);

        $user = User::where('phone', $phone)->first();

        if ($user) {
            $token = $user->createToken('castyar-api')->plainTextToken;
            return response()->json([
                'token' => $token,
                'token_type' => 'Bearer',
                'user' => $this->userResponse($user),
                'needs_profile' => $this->userNeedsProfile($user),
            ]);
        }

        $user = User::create([
            'name' => 'کاربر',
            'phone' => $phone,
            'password' => Hash::make(Str::random(32)),
            'profile_type' => [],
        ]);

        Profile::create([
            'user_id' => $user->id,
            'profile_type_id' => null,
            'status' => Profile::STATUS_PENDING,
        ]);

        $userRole = Role::where('slug', 'user')->first();
        if ($userRole) {
            $user->roles()->attach($userRole->id);
        }

        $token = $user->createToken('castyar-api')->plainTextToken;

        return response()->json([
            'token' => $token,
            'token_type' => 'Bearer',
            'user' => $this->userResponse($user),
            'needs_profile' => true,
        ], 201);
    }

    public function register(Request $request): JsonResponse
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'required|string',
            'password' => ['required', Password::defaults()],
            'profile_type' => 'nullable|string|exists:profile_types,slug',
        ]);

        $phone = $this->normalizePhone($request->phone);
        if (User::where('phone', $phone)->exists()) {
            throw ValidationException::withMessages(['phone' => ['این شماره قبلاً ثبت شده است.']]);
        }

        $profileTypeSlug = $request->profile_type ?? 'actor';
        $profileType = ProfileType::where('slug', $profileTypeSlug)->where('is_active', true)->first();
        if (! $profileType) {
            $profileType = ProfileType::where('slug', 'actor')->first();
        }

        $user = User::create([
            'name' => $request->name,
            'phone' => $phone,
            'password' => Hash::make($request->password),
            'profile_type' => $profileTypeSlug ? [$profileTypeSlug] : [],
        ]);

        Profile::create([
            'user_id' => $user->id,
            'profile_type_id' => $profileType?->id,
            'status' => Profile::STATUS_PENDING,
        ]);

        $userRole = Role::where('slug', 'user')->first();
        $profileRole = Role::where('slug', $profileTypeSlug)->first();
        if ($userRole) {
            $user->roles()->attach($userRole->id);
        }
        if ($profileRole && $profileRole->id !== $userRole?->id) {
            $user->roles()->attach($profileRole->id);
        }

        $token = $user->createToken('castyar-api')->plainTextToken;

        return response()->json([
            'token' => $token,
            'token_type' => 'Bearer',
            'user' => $this->userResponse($user),
            'needs_profile' => false,
        ], 201);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();
        return response()->json(['message' => 'خروج با موفقیت انجام شد.']);
    }

    /**
     * اطلاعات کاربر لاگین‌شده و پروفایل‌ها.
     * profiles: آرایهٔ همهٔ پروفایل‌های کاربر، هر عنصر شامل id, profile_type_id, profile_type_slug, profile_type { id, name, slug }, data, fields, status و سایر فیلدها.
     */
    public function me(Request $request): JsonResponse
    {
        $user = $request->user();
        $user->load([
            'profiles.profileType.fields',
            'profiles.crewRoles',
            'profiles.media',
            'profile.profileType',
            'profile.crewRoles',
            'activeSubscription.plan',
        ]);

        $followersCount = Follow::where('followable_type', User::class)
            ->where('followable_id', $user->id)
            ->count();

        $membership = app(MembershipService::class)->usageSummary($user);
        $canUseEducation = app(EducationService::class)->userCanUseEducation($user);
        $canUseScreenplay = app(\App\Services\ScreenplayService::class)->userCanUseScreenplay($user);

        $profilesFormatted = $user->profiles
            ->sortBy('id')
            ->values()
            ->map(fn (Profile $p) => $this->formatProfileForMe($p, $followersCount))
            ->all();

        $projects = Project::with(['projectRoles.crewRole:id,name'])
            ->where('owner_id', $user->id)
            ->orderByDesc('created_at')
            ->limit(50)
            ->get()
            ->map(fn (Project $p) => [
                'id' => $p->id,
                'title' => $p->title,
                'type' => $p->type,
                'genre' => $p->genre,
                'city' => $p->city,
                'status' => $p->status,
                'roles_needed' => $p->projectRoles->map(fn ($pr) => $pr->crewRole?->name)->filter()->values()->toArray(),
                'deadline' => $p->deadline?->format('Y-m-d'),
            ]);

        $profileIds = $user->profiles->pluck('id')->toArray();
        $posts = [];
        $stories = [];
        if (! empty($profileIds)) {
            $postsQuery = ProfilePost::query()
                ->whereIn('profile_id', $profileIds)
                ->posts()
                ->published()
                ->orderByDesc('published_at')
                ->limit(50)
                ->get();
            $postsQuery->load(['profile.user', 'profile.crewRoles']);
            $posts = $postsQuery->map(fn (ProfilePost $p) => $this->formatPostForMe($p, $p->profile))->values()->toArray();

            $storiesQuery = ProfilePost::query()
                ->whereIn('profile_id', $profileIds)
                ->stories()
                ->published()
                ->orderByDesc('published_at')
                ->limit(50)
                ->get();
            $storiesQuery->load(['profile.user']);
            $stories = $storiesQuery->map(fn (ProfilePost $p) => $this->formatStoryForMe($p, $p->profile))->values()->toArray();
        }

        return response()->json([
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            'profile_type' => $this->normalizeProfileTypeForResponse($user->profile_type),
            'followers_count' => $followersCount,
            'profile' => $user->profile ? $this->formatProfileForMe($user->profile, $followersCount) : null,
            'profiles' => array_values($profilesFormatted),
            'projects' => $projects,
            'posts' => $posts,
            'stories' => $stories,
            'membership' => $membership,
            'needs_profile' => $this->userNeedsProfile($user),
            'can_use_education' => $canUseEducation,
            'can_use_screenplay' => $canUseScreenplay,
            'can_create_project' => $user->canCreateProject(),
            'can_create_course' => $user->canCreateCourse(),
        ]);
    }

    private function formatProfileForMe(Profile $profile, int $followersCount): array
    {
        return ProfileFieldFormatter::formatForApi($profile, $followersCount);
    }

    private function formatPostForMe(ProfilePost $p, Profile $profile): array
    {
        $user = $profile->user;
        $roles = $profile->crewRoles->pluck('name')->toArray();
        return [
            'id' => $p->id,
            'type' => 'post',
            'title' => $p->title,
            'caption' => $p->caption,
            'image' => $p->image_path ? Storage::disk($p->image_disk ?? 'public')->url($p->image_path) : null,
            'published_at' => $p->published_at?->toIso8601String(),
            'profile_id' => $profile->id,
            'user_id' => $profile->user_id,
            'user_name' => $user->name ?? $profile->alias ?? 'نامشخص',
            'user_role' => $roles[0] ?? null,
            'to' => '/crew/'.$profile->user_id,
        ];
    }

    private function formatStoryForMe(ProfilePost $p, Profile $profile): array
    {
        $user = $profile->user;
        return [
            'id' => $p->id,
            'type' => 'story',
            'title' => $p->title ?? $user->name ?? $profile->alias ?? 'استوری',
            'image' => $p->image_path ? Storage::disk($p->image_disk ?? 'public')->url($p->image_path) : null,
            'expires_at' => $p->expires_at?->toIso8601String(),
            'published_at' => $p->published_at?->toIso8601String(),
            'profile_id' => $profile->id,
            'to' => '/crew/'.$profile->user_id.'/story/'.$p->id,
        ];
    }

    private function userNeedsProfile(User $user): bool
    {
        $profile = $user->profile;
        if (! $profile) {
            return true;
        }
        if (! $profile->profile_type_id) {
            return true;
        }
        return false;
    }

    private function normalizeProfileTypeForResponse(mixed $value): array
    {
        if (is_array($value)) {
            return $value;
        }
        if (is_string($value) && $value !== '') {
            $decoded = json_decode($value, true);
            return is_array($decoded) ? $decoded : [$value];
        }
        return [];
    }

    private function normalizePhone(string $phone): string
    {
        $phone = preg_replace('/\D/', '', $phone);
        if (str_starts_with($phone, '98') && strlen($phone) === 12) {
            return '0' . substr($phone, 2);
        }
        if (str_starts_with($phone, '9') && strlen($phone) === 10) {
            return '0' . $phone;
        }
        return $phone;
    }

    private function userResponse(User $user): array
    {
        $canUseEducation = app(EducationService::class)->userCanUseEducation($user);
        $canUseScreenplay = app(\App\Services\ScreenplayService::class)->userCanUseScreenplay($user);
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            'profile_type' => $this->normalizeProfileTypeForResponse($user->profile_type),
            'can_use_education' => $canUseEducation,
            'can_use_screenplay' => $canUseScreenplay,
            'can_create_project' => $user->canCreateProject(),
        ];
    }
}
