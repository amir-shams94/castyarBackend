<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class CrewRole extends Model
{
    protected $fillable = ['name', 'slug', 'sort_order'];

    public function profiles(): BelongsToMany
    {
        return $this->belongsToMany(Profile::class, 'crew_role_profile')->withTimestamps();
    }
}
