<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Project extends Model
{
    protected $fillable = [
        'owner_id', 'title', 'type', 'genre', 'story_summary', 'start_date',
        'budget', 'budget_visibility', 'city', 'location', 'poster_image', 'status', 'deadline',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'deadline' => 'date',
            'budget' => 'decimal:0',
        ];
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function projectRoles(): HasMany
    {
        return $this->hasMany(ProjectRole::class);
    }

    public function requiredCrewRoles(): BelongsToMany
    {
        return $this->belongsToMany(CrewRole::class, 'project_roles')
            ->withPivot('description', 'age_range', 'gender', 'skills', 'suggested_salary', 'sort_order')
            ->withTimestamps()
            ->orderBy('project_roles.sort_order');
    }

    public function collaborationRequests(): HasMany
    {
        return $this->hasMany(CollaborationRequest::class, 'project_id');
    }
}
