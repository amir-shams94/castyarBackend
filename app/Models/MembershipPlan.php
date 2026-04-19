<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MembershipPlan extends Model
{
    public const SLUG_FREE = 'free';
    public const SLUG_SILVER = 'silver';
    public const SLUG_GOLD = 'gold';
    public const SLUG_PLATINUM = 'platinum';

    protected $fillable = [
        'name',
        'slug',
        'description',
        'price_toman',
        'interval',
        'features',
        'sort_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'price_toman' => 'integer',
            'features' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function isFree(): bool
    {
        return $this->slug === self::SLUG_FREE;
    }
}
