<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClassifiedCollaborationRole extends Model
{
    protected $table = 'classified_collaboration_roles';

    protected $fillable = [
        'classified_ad_id',
        'title',
        'description',
        'age_range',
        'gender',
        'skills',
        'proposed_salary',
        'sort_order',
    ];

    protected function casts(): array
    {
        return ['skills' => 'array'];
    }

    public function classifiedAd(): BelongsTo
    {
        return $this->belongsTo(ClassifiedAd::class);
    }
}
