<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class ScreenplaySetting extends Model
{
    protected $table = 'screenplay_settings';

    protected $fillable = ['key', 'value'];

    public const KEY_PUBLIC_PAGES = 'public_pages_count';
    public const KEY_VIP_PAGES = 'vip_pages_count';

    public static function get(string $key, $default = null)
    {
        $cacheKey = 'screenplay_setting_' . $key;
        return Cache::remember($cacheKey, 300, function () use ($key, $default) {
            $row = static::where('key', $key)->first();
            return $row && $row->value !== null && $row->value !== '' ? (int) $row->value : $default;
        });
    }

    public static function set(string $key, $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => (string) $value]);
        Cache::forget('screenplay_setting_' . $key);
    }
}
