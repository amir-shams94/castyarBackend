<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ClassifiedDistrict extends Model
{
    protected $table = 'classified_districts';

    protected $fillable = ['classified_city_id', 'name', 'slug', 'sort_order', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function city(): BelongsTo
    {
        return $this->belongsTo(ClassifiedCity::class, 'classified_city_id');
    }

    public function ads(): HasMany
    {
        return $this->hasMany(ClassifiedAd::class, 'classified_district_id');
    }
}
