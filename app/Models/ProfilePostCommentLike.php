<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProfilePostCommentLike extends Model
{
    protected $fillable = ['user_id', 'profile_post_comment_id'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function comment(): BelongsTo
    {
        return $this->belongsTo(ProfilePostComment::class, 'profile_post_comment_id');
    }
}
