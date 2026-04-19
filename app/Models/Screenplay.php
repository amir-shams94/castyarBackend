<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Screenplay extends Model
{
    protected $fillable = [
        'profile_id',
        'title',
        'slug',
        'summary',
        'excerpt_public',
        'excerpt_vip',
        'body',
        'screenplay_genre_id',
        'screenplay_type_id',
        'screenplay_status_id',
        'screenplay_price_type_id',
        'price_amount',
        'is_active',
    ];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function profile(): BelongsTo
    {
        return $this->belongsTo(Profile::class);
    }

    public function genre(): BelongsTo
    {
        return $this->belongsTo(ScreenplayGenre::class, 'screenplay_genre_id');
    }

    public function type(): BelongsTo
    {
        return $this->belongsTo(ScreenplayType::class, 'screenplay_type_id');
    }

    public function status(): BelongsTo
    {
        return $this->belongsTo(ScreenplayStatus::class, 'screenplay_status_id');
    }

    public function priceType(): BelongsTo
    {
        return $this->belongsTo(ScreenplayPriceType::class, 'screenplay_price_type_id');
    }

    public function adaptationRequests(): HasMany
    {
        return $this->hasMany(ScreenplayAdaptationRequest::class);
    }

    public function priceOffers(): HasMany
    {
        return $this->hasMany(ScreenplayPriceOffer::class);
    }

    public function purchases(): HasMany
    {
        return $this->hasMany(ScreenplayPurchase::class);
    }
}
