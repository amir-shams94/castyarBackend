<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClassifiedAdImage extends Model
{
    protected $table = 'classified_ad_images';

    protected $fillable = ['classified_ad_id', 'path', 'sort_order'];

    public function classifiedAd(): BelongsTo
    {
        return $this->belongsTo(ClassifiedAd::class);
    }
}
