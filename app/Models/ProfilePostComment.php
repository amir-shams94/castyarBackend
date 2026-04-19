<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProfilePostComment extends Model
{
    protected $fillable = ['user_id', 'profile_post_id', 'body'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function profilePost(): BelongsTo
    {
        return $this->belongsTo(ProfilePost::class);
    }

    public function likes(): HasMany
    {
        return $this->hasMany(ProfilePostCommentLike::class, 'profile_post_comment_id');
    }
}
