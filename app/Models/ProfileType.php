<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProfileType extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'description',
        'sort_order',
        'is_active',
        'can_create_projects',
        'can_use_chat',
        'can_use_education',
        'can_use_screenplay',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'can_create_projects' => 'boolean',
            'can_use_chat' => 'boolean',
            'can_use_education' => 'boolean',
            'can_use_screenplay' => 'boolean',
        ];
    }

    public function fields(): HasMany
    {
        return $this->hasMany(ProfileTypeField::class)->orderBy('sort_order');
    }

    public function profiles(): HasMany
    {
        return $this->hasMany(Profile::class);
    }
}
