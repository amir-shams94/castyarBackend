<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Profile;
use App\Models\ProfileType;
use App\Models\ProfileTypeField;
use App\Models\Role;
use App\Services\ProfileDynamicUploadService;
use App\Services\ProfileFieldFormatter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ProfileController extends Controller
{
    /** اطمینان از آرایه بودن profile_type (گاهی از دیتابیس به صورت رشته برمی‌گردد) */
    private static function normalizeProfileTypeArray(mixed $value): array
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

    /** فیلدهای داینامیک یک نوع پروفایل (برای فرم تکمیل پروفایل) */
    public function typeFields(string $slug): JsonResponse
    {
        $type = ProfileType::where('slug', $slug)->where('is_active', true)->with('fields')->first();
        if (! $type) {
            throw ValidationException::withMessages(['slug' => ['نوع پروفایل یافت نشد.']]);
        }

        $fields = $type->fields->map(fn (ProfileTypeField $f) => ProfileFieldFormatter::fieldSchema($f))->values();

        return response()->json([
            'profile_type' => [
                'id' => $type->id,
                'slug' => $type->slug,
                'name' => $type->name,
                'description' => $type->description,
            ],
            'fields' => $fields,
        ]);
    }

    /** ایجاد پروفایل جدید برای کاربر (هر کاربر می‌تواند چند پروفایل با نوع مختلف داشته باشد). */
    public function store(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $user) {
            return response()->json(['message' => 'احراز هویت نشده است.'], 401);
        }

        $request->validate([
            'profile_type' => 'required|string|exists:profile_types,slug',
            'data' => 'nullable',
            'alias' => 'nullable|string|max:100',
            'city' => 'nullable|string|max:100',
            'bio' => 'nullable|string|max:5000',
            'age' => 'nullable|string|max:20',
            'height' => 'nullable|string|max:20',
            'eye_color' => 'nullable|string|max:50',
            'domain' => 'nullable|string|max:50|in:cinema,theater,tv,digital',
            'cities_of_activity' => 'nullable|array',
            'cities_of_activity.*' => 'string|max:100',
            'skills' => 'nullable|array',
            'skills.*' => 'string|max:255',
            'resume' => 'nullable|array',
        ]);

        $type = ProfileType::where('slug', $request->profile_type)->where('is_active', true)->with('fields')->first();
        if (! $type) {
            throw ValidationException::withMessages(['profile_type' => ['نوع پروفایل معتبر نیست.']]);
        }

        $profile = new Profile;
        $profile->user_id = $user->id;
        $profile->profile_type_id = $type->id;
        $profile->status = Profile::STATUS_PENDING;
        $profile->alias = $request->input('alias');
        $profile->city = $request->input('city');
        $profile->bio = $request->input('bio');
        $profile->age = $request->input('age');
        $profile->height = $request->input('height');
        $profile->eye_color = $request->input('eye_color');
        $profile->domain = $request->input('domain');
        if ($request->has('cities_of_activity')) {
            $profile->cities_of_activity = $request->cities_of_activity;
        }
        if ($request->has('skills')) {
            $profile->skills = $request->skills;
        }
        if ($request->has('resume')) {
            $profile->resume = $request->resume;
        }
        $profile->data = ProfileDynamicUploadService::extractDataArray($request);
        $profile->save();

        $profile->data = ProfileDynamicUploadService::applyUploadsToData($request, $type, $profile, $profile->data ?? []);
        $profile->save();

        $current = static::normalizeProfileTypeArray($user->profile_type);
        if (! in_array($type->slug, $current, true)) {
            $user->profile_type = array_values(array_merge($current, [$type->slug]));
            $user->save();
        }

        $profileRole = Role::where('slug', $type->slug)->first();
        $userRole = Role::where('slug', 'user')->first();
        if ($profileRole && $profileRole->id !== $userRole?->id && ! $user->roles()->where('slug', $type->slug)->exists()) {
            $user->roles()->attach($profileRole->id);
        }

        $profile->load('profileType');

        return response()->json([
            'message' => 'پروفایل جدید ثبت شد. پس از تایید ادمین در صفحه عوامل نمایش داده می‌شود.',
            'profile' => $profile->fresh(['profileType']),
            'profile_status' => $profile->status,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'phone' => $user->phone,
                'profile_type' => array_values(static::normalizeProfileTypeArray($user->profile_type)),
            ],
        ], 201);
    }

    /** به‌روزرسانی پروفایل کاربر (نوع پروفایل + فیلدهای ثابت + داده داینامیک). پس از ذخیره وضعیت به «در انتظار تایید» تغییر می‌کند تا ادمین تایید کند. با profile_id می‌توان پروفایل مشخص را ویرایش کرد. */
    public function update(Request $request): JsonResponse
    {
        $user = $request->user();
        $profileId = $request->input('profile_id');
        $profile = $profileId
            ? $user->profiles()->find($profileId)
            : $user->profile;

        if (! $profile) {
            throw ValidationException::withMessages(['profile' => ['پروفایل یافت نشد.']]);
        }

        $userProfileIds = $user->profiles()->pluck('id')->toArray();
        $request->validate([
            'profile_id' => ['nullable', 'integer', 'in:'.implode(',', $userProfileIds)],
            'profile_type' => 'required|string|exists:profile_types,slug',
            'data' => 'nullable',
            'alias' => 'nullable|string|max:100',
            'city' => 'nullable|string|max:100',
            'bio' => 'nullable|string|max:5000',
            'age' => 'nullable|string|max:20',
            'height' => 'nullable|string|max:20',
            'eye_color' => 'nullable|string|max:50',
            'domain' => 'nullable|string|max:50|in:cinema,theater,tv,digital',
            'cities_of_activity' => 'nullable|array',
            'cities_of_activity.*' => 'string|max:100',
            'skills' => 'nullable|array',
            'skills.*' => 'string|max:255',
            'resume' => 'nullable|array',
        ]);

        $type = ProfileType::where('slug', $request->profile_type)->where('is_active', true)->with('fields')->first();
        if (! $type) {
            throw ValidationException::withMessages(['profile_type' => ['نوع پروفایل معتبر نیست.']]);
        }

        $profile->profile_type_id = $type->id;
        $profile->alias = $request->input('alias');
        $profile->city = $request->input('city');
        $profile->bio = $request->input('bio');
        $profile->age = $request->input('age');
        $profile->height = $request->input('height');
        $profile->eye_color = $request->input('eye_color');
        $profile->domain = $request->input('domain');
        if ($request->has('cities_of_activity')) {
            $profile->cities_of_activity = $request->cities_of_activity;
        }
        if ($request->has('skills')) {
            $profile->skills = $request->skills;
        }
        if ($request->has('resume')) {
            $profile->resume = $request->resume;
        }
        $mergedData = array_merge($profile->data ?? [], ProfileDynamicUploadService::extractDataArray($request));
        $profile->data = ProfileDynamicUploadService::applyUploadsToData($request, $type, $profile, $mergedData);
        // پس از ویرایش توسط کاربر، پروفایل در انتظار تایید ادمین قرار می‌گیرد
        $profile->status = \App\Models\Profile::STATUS_PENDING;
        $profile->save();

        $current = static::normalizeProfileTypeArray($user->profile_type);
        if (! in_array($type->slug, $current, true)) {
            $user->profile_type = array_values(array_merge($current, [$type->slug]));
            $user->save();
        }

        $profileRole = Role::where('slug', $type->slug)->first();
        $userRole = Role::where('slug', 'user')->first();
        if ($profileRole && $profileRole->id !== $userRole?->id && ! $user->roles()->where('slug', $type->slug)->exists()) {
            $user->roles()->attach($profileRole->id);
        }

        $user->load('profile.profileType');

        return response()->json([
            'message' => 'پروفایل ذخیره شد. پس از تایید ادمین در صفحه عوامل نمایش داده می‌شود.',
            'profile' => $profile->fresh(['profileType']),
            'profile_status' => $profile->status,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'phone' => $user->phone,
                'profile_type' => array_values(static::normalizeProfileTypeArray($user->profile_type)),
            ],
        ]);
    }
}
