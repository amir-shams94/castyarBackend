<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ClassifiedCity extends Model
{
    protected $table = 'classified_cities';

    protected $fillable = ['name', 'slug', 'sort_order', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function districts(): HasMany
    {
        return $this->hasMany(ClassifiedDistrict::class, 'classified_city_id')->orderBy('sort_order');
    }

    public function ads(): HasMany
    {
        return $this->hasMany(ClassifiedAd::class, 'classified_city_id');
    }
}
