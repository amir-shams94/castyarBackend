<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ScreenplayAdaptationRequest extends Model
{
    protected $table = 'screenplay_adaptation_requests';

    protected $fillable = ['screenplay_id', 'user_id', 'message', 'status'];

    public const STATUS_PENDING = 'pending';
    public const STATUS_ACCEPTED = 'accepted';
    public const STATUS_REJECTED = 'rejected';

    public function screenplay(): BelongsTo
    {
        return $this->belongsTo(Screenplay::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
