<?php

namespace App\Services;

use App\Models\Profile;
use App\Models\ProfileTypeField;
use Illuminate\Support\Facades\Storage;

/**
 * یکپارچه‌سازی خروجی پروفایل (fields + سایر فیلدها) برای همه endpoint‌ها.
 * هر تغییر در ساختار خروجی پروفایل فقط اینجا اعمال می‌شود.
 */
class ProfileFieldFormatter
{
    /**
     * آرایه‌ای از فیلدهای داینامیک پروفایل همراه با مقدار فعلی آن‌ها.
     * برای فیلدهای select/multiselect علاوه بر value، label متناظر هم برگردانده می‌شود.
     *
     * @return array<int, array{key: string, label: string, type: string, options: mixed, is_required: bool, sort_order: int, value: mixed, value_label: mixed}>
     */
    public static function fieldsWithValues(Profile $profile): array
    {
        $type = $profile->profileType;
        if (! $type || ! $type->relationLoaded('fields')) {
            return [];
        }

        $data = $profile->data ?? [];
        $schema = [];

        foreach ($type->fields as $f) {
            $rawValue = $data[$f->key] ?? null;

            $schema[] = [
                'key'         => $f->key,
                'label'       => $f->label,
                'type'        => $f->type,
                'options'     => self::publicOptions($f),
                'is_required' => (bool) $f->is_required,
                'sort_order'  => (int) $f->sort_order,
                'value'       => $rawValue,
                'value_label' => self::resolveValueLabel($f, $rawValue),
            ];
        }

        usort($schema, fn ($a, $b) => $a['sort_order'] <=> $b['sort_order']);

        return $schema;
    }

    /**
     * خروجی کامل یک پروفایل برای API (یکسان برای /me و /crew/:id).
     */
    public static function formatForApi(Profile $profile, int $followersCount): array
    {
        $profile->loadMissing(['profileType.fields', 'media', 'crewRoles']);
        $type   = $profile->profileType;
        $data   = $profile->data ?? [];

        return [
            'id'               => $profile->id,
            'user_id'          => $profile->user_id,
            'profile_type_id'  => $profile->profile_type_id,
            'profile_type_slug'=> $type?->slug,
            'profile_type'     => $type ? [
                'id'          => $type->id,
                'name'        => $type->name,
                'slug'        => $type->slug,
                'description' => $type->description,
            ] : null,
            'alias'            => $profile->alias,
            'city'             => $profile->city,
            'bio'              => $profile->bio,
            'caption'          => $profile->bio,
            'is_verified'      => (bool) $profile->is_verified,
            'domain'           => $profile->domain,
            'skills'           => $profile->skills,
            'height'           => $profile->height,
            'age'              => $profile->age,
            'eye_color'        => $profile->eye_color,
            'resume'           => $profile->resume,
            'data'             => $data,
            'fields'           => self::fieldsWithValues($profile),
            'followers_count'  => $followersCount,
            'avatar'           => self::avatarUrl($profile),
            'image'            => self::avatarUrl($profile),
            'crew_roles'       => $profile->crewRoles
                ->map(fn ($r) => ['id' => $r->id, 'name' => $r->name])
                ->values()
                ->toArray(),
            'status'           => $profile->status,
        ];
    }

    /**
     * خروجی فیلدهای یک ProfileTypeField برای endpoint‌های meta/typeFields.
     * بدون مقدار (value) — فقط اسکیمای فیلد.
     */
    public static function fieldSchema(ProfileTypeField $f): array
    {
        return [
            'key'         => $f->key,
            'label'       => $f->label,
            'type'        => $f->type,
            'options'     => self::publicOptions($f),
            'is_required' => (bool) $f->is_required,
            'sort_order'  => (int) $f->sort_order,
        ];
    }

    // ─── private helpers ─────────────────────────────────────────────────────

    /**
     * برای select/multiselect: آرایه‌ای از {value, label} برمی‌گرداند.
     * برای بقیه: همان options خام.
     */
    private static function publicOptions(ProfileTypeField $f): mixed
    {
        if (! $f->isSelectType()) {
            return $f->options;
        }

        $items = $f->options['items'] ?? [];
        return [
            'items' => array_values(array_map(fn ($item) => [
                'value' => (string) ($item['value'] ?? $item),
                'label' => (string) ($item['label'] ?? $item),
            ], $items)),
            'multiple' => $f->type === ProfileTypeField::TYPE_MULTISELECT,
        ];
    }

    /**
     * برای select: label متناظر با value ذخیره‌شده.
     * برای multiselect: آرایه‌ای از labelها.
     * برای بقیه: null.
     */
    private static function resolveValueLabel(ProfileTypeField $f, mixed $value): mixed
    {
        if (! $f->isSelectType() || $value === null) {
            return null;
        }

        $map = $f->selectOptionsMap();

        if ($f->type === ProfileTypeField::TYPE_MULTISELECT) {
            $values = is_array($value) ? $value : (is_string($value) ? json_decode($value, true) ?? [] : []);
            return array_values(array_map(fn ($v) => $map[(string) $v] ?? $v, $values));
        }

        return $map[(string) $value] ?? $value;
    }

    private static function avatarUrl(Profile $profile): ?string
    {
        $media = $profile->media->where('type', 'avatar')->first()
            ?? $profile->media->first();

        if ($media && $media->path) {
            return Storage::disk($media->disk ?? 'public')->url($media->path);
        }

        return null;
    }
}
