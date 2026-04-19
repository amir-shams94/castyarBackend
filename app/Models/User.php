<?php

namespace App\Models;

use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable implements FilamentUser
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'phone',
        'password',
        'profile_type',
        'is_admin',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_admin' => 'boolean',
            'profile_type' => \App\Casts\ProfileTypeArrayCast::class,
        ];
    }

    public static function booted(): void
    {
        static::creating(function (User $user) {
            if (empty($user->email) && ! empty($user->phone)) {
                $user->email = $user->phone . '@phone.castyar.local';
            }
        });
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $this->is_admin === true;
    }

    public function profiles(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Profile::class);
    }

    /** Primary/default profile (first or by profile_type). */
    public function profile(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(Profile::class)->oldest();
    }

    public function followers(): \Illuminate\Database\Eloquent\Relations\MorphMany
    {
        return $this->morphMany(Follow::class, 'followable');
    }

    public function following(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Follow::class, 'follower_id');
    }

    public function roles(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'role_user')->withTimestamps();
    }

    public function hasRole(string $slug): bool
    {
        return $this->roles()->where('slug', $slug)->exists();
    }

    public function hasPermission(string $slug): bool
    {
        if ($this->is_admin) {
            return true;
        }
        return $this->roles()->whereHas('permissions', fn ($q) => $q->where('slug', $slug))->exists();
    }

    /** آیا کاربر مجاز به ایجاد پروژه است (از طریق نقش manage_projects یا نوع پروفایل) */
    public function canCreateProject(): bool
    {
        if ($this->hasPermission('manage_projects')) {
            return true;
        }
        return $this->profiles()->whereHas('profileType', fn ($q) => $q->where('can_create_projects', true))->exists();
    }

    public function subscriptions(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function activeSubscription(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(Subscription::class)
            ->where('status', Subscription::STATUS_ACTIVE)
            ->where('ends_at', '>', now())
            ->latest();
    }

    public function screenplayPurchases(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(ScreenplayPurchase::class);
    }

    public function screenplayAdaptationRequests(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(ScreenplayAdaptationRequest::class);
    }

    public function screenplayPriceOffers(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(ScreenplayPriceOffer::class);
    }

    public function wallet(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(Wallet::class);
    }

    public function courseEnrollments(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(CourseEnrollment::class);
    }

    public function instructor(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(Instructor::class);
    }

    public function profilePostLikes(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(ProfilePostLike::class);
    }

    public function profilePostComments(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(ProfilePostComment::class);
    }

    public function profilePostCommentLikes(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(ProfilePostCommentLike::class);
    }

    /** آیا کاربر استاد است و می‌تواند دوره ثبت کند */
    public function canCreateCourse(): bool
    {
        if ($this->is_admin) {
            return true;
        }
        return $this->instructor()->exists();
    }
}
