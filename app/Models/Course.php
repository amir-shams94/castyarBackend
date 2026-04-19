<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class Course extends Model
{
    protected $fillable = [
        'instructor_id',
        'title',
        'slug',
        'description',
        'level',
        'price',
        'sessions',
        'duration',
        'duration_label',
        'thumbnail',
        'image',
        'discount_percent',
        'is_popular',
        'is_free',
        'sort_order',
        'is_active',
        'is_online',
    ];

    protected function casts(): array
    {
        return [
            'is_popular' => 'boolean',
            'is_free' => 'boolean',
            'is_active' => 'boolean',
            'is_online' => 'boolean',
        ];
    }

    public function instructor(): BelongsTo
    {
        return $this->belongsTo(Instructor::class);
    }

    public function chapters(): HasMany
    {
        return $this->hasMany(CourseChapter::class)->orderBy('sort_order');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(CourseReview::class)->where('is_approved', true)->latest();
    }

    /** همه نظرات (برای پنل ادمین) */
    public function allReviews(): HasMany
    {
        return $this->hasMany(CourseReview::class)->latest();
    }

    public function lessons(): HasManyThrough
    {
        return $this->hasManyThrough(CourseLesson::class, CourseChapter::class);
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(CourseEnrollment::class)->where('status', CourseEnrollment::STATUS_ACTIVE);
    }

    public function allEnrollments(): HasMany
    {
        return $this->hasMany(CourseEnrollment::class)->latest('enrolled_at');
    }
}
