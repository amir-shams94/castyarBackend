<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Profile extends Model
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';

    protected $fillable = [
        'user_id', 'profile_type_id', 'status', 'city', 'cities_of_activity', 'bio', 'alias', 'is_verified',
        'domain', 'skills', 'height', 'age', 'eye_color', 'resume', 'data',
    ];

    protected function casts(): array
    {
        return [
            'cities_of_activity' => 'array',
            'skills' => 'array',
            'resume' => 'array',
            'data' => 'array',
            'is_verified' => 'boolean',
            'status' => 'string',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function profileType(): BelongsTo
    {
        return $this->belongsTo(ProfileType::class);
    }

    public function getData(string $key, $default = null)
    {
        $data = $this->data ?? [];
        return $data[$key] ?? $default;
    }

    public function setData(string $key, $value): void
    {
        $data = $this->data ?? [];
        $data[$key] = $value;
        $this->data = $data;
    }

    public function crewRoles(): BelongsToMany
    {
        return $this->belongsToMany(CrewRole::class, 'crew_role_profile')->withTimestamps();
    }

    public function media(): MorphMany
    {
        return $this->morphMany(Media::class, 'mediable');
    }

    public function screenplays(): HasMany
    {
        return $this->hasMany(Screenplay::class);
    }

    public function profilePosts(): HasMany
    {
        return $this->hasMany(ProfilePost::class);
    }

    public function posts(): HasMany
    {
        return $this->hasMany(ProfilePost::class)->where('type', ProfilePost::TYPE_POST);
    }

    public function stories(): HasMany
    {
        return $this->hasMany(ProfilePost::class)->where('type', ProfilePost::TYPE_STORY);
    }

    /** All profiles of the same user (including this one). */
    public function sameUserProfiles(): HasMany
    {
        return $this->hasMany(Profile::class, 'user_id', 'user_id');
    }

    public function scopeApproved($query)
    {
        return $query->where('status', self::STATUS_APPROVED);
    }

    public function scopePending($query)
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    public function isApproved(): bool
    {
        return $this->status === self::STATUS_APPROVED;
    }

    /**
     * بعد از ایجاد یا به‌روزرسانی، اسلاگ نوع پروفایل را به آرایه profile_type کاربر اضافه کن.
     */
    protected static function booted(): void
    {
        static::created(function (Profile $profile): void {
            $profile->syncUserProfileTypeSlug();
        });
        static::updated(function (Profile $profile): void {
            $profile->syncUserProfileTypeSlug();
        });
    }

    public function syncUserProfileTypeSlug(): void
    {
        $user = $this->user;
        $type = $this->profileType;
        if (! $user || ! $type) {
            return;
        }
        $slug = $type->slug;
        $current = $user->profile_type ?? [];
        if (! in_array($slug, $current, true)) {
            $user->profile_type = array_values(array_merge($current, [$slug]));
            $user->save();
        }
    }
}
