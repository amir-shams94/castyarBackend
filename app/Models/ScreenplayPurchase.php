<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ScreenplayPurchase extends Model
{
    protected $table = 'screenplay_purchases';

    protected $fillable = ['screenplay_id', 'user_id', 'amount_paid', 'purchased_at'];

    protected function casts(): array
    {
        return [
            'amount_paid' => 'integer',
            'purchased_at' => 'datetime',
        ];
    }

    public function screenplay(): BelongsTo
    {
        return $this->belongsTo(Screenplay::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
