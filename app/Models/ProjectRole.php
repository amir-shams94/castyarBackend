<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProjectRole extends Model
{
    protected $fillable = [
        'project_id', 'crew_role_id', 'description', 'age_range', 'gender',
        'skills', 'suggested_salary', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'skills' => 'array',
            'suggested_salary' => 'decimal:0',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function crewRole(): BelongsTo
    {
        return $this->belongsTo(CrewRole::class);
    }
}
