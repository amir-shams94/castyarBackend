<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProfilePost extends Model
{
    public const TYPE_POST = 'post';
    public const TYPE_STORY = 'story';

    protected $fillable = [
        'profile_id',
        'type',
        'title',
        'caption',
        'image_path',
        'image_disk',
        'expires_at',
        'is_published',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'published_at' => 'datetime',
            'is_published' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (ProfilePost $model) {
            if (is_array($model->image_path)) {
                $model->image_path = $model->image_path[0] ?? null;
            }
        });
    }

    public function profile(): BelongsTo
    {
        return $this->belongsTo(Profile::class);
    }

    public function likes(): HasMany
    {
        return $this->hasMany(ProfilePostLike::class);
    }

    public function comments(): HasMany
    {
        return $this->hasMany(ProfilePostComment::class)->orderBy('created_at');
    }

    public function scopePosts($query)
    {
        return $query->where('type', self::TYPE_POST);
    }

    public function scopeStories($query)
    {
        return $query->where('type', self::TYPE_STORY);
    }

    public function scopePublished($query)
    {
        return $query->where('is_published', true)
            ->where(function ($q) {
                $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
            });
    }

    /** URL for image (relative or full based on disk). */
    public function getImageUrlAttribute(): ?string
    {
        if (! $this->image_path) {
            return null;
        }
        return \Storage::disk($this->image_disk ?? 'public')->url($this->image_path);
    }
}
