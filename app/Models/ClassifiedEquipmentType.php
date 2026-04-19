<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ClassifiedEquipmentType extends Model
{
    protected $table = 'classified_equipment_types';

    protected $fillable = ['name', 'slug', 'sort_order', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function ads(): HasMany
    {
        return $this->hasMany(ClassifiedAd::class, 'classified_equipment_type_id');
    }
}
