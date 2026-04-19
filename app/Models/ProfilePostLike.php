<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProfilePostLike extends Model
{
    protected $fillable = ['user_id', 'profile_post_id'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function profilePost(): BelongsTo
    {
        return $this->belongsTo(ProfilePost::class);
    }
}
