<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserDailyUsage extends Model
{
    protected $table = 'user_daily_usage';

    protected $fillable = [
        'user_id',
        'date',
        'search_count',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public static function incrementSearchCount(int $userId): int
    {
        $today = today()->toDateString();
        $row = self::firstOrCreate(
            ['user_id' => $userId, 'date' => $today],
            ['search_count' => 0]
        );
        $row->increment('search_count');
        return $row->fresh()->search_count;
    }

    public static function getSearchCountForDate(int $userId, string $date): int
    {
        $row = self::where('user_id', $userId)->where('date', $date)->first();
        return $row ? $row->search_count : 0;
    }
}
