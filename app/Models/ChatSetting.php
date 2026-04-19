<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class ChatSetting extends Model
{
    protected $fillable = ['key', 'value'];

    public const KEY_MAX_FILE_SIZE_MB = 'max_file_size_mb';
    public const KEY_NEW_USER_DAILY_MESSAGE_LIMIT = 'new_user_daily_message_limit';
    public const KEY_NEW_USER_DAYS = 'new_user_days';
    public const KEY_BAN_KEYWORDS = 'ban_keywords';

    public static function get(string $key, $default = null)
    {
        $cacheKey = 'chat_setting_' . $key;
        return Cache::remember($cacheKey, 300, function () use ($key, $default) {
            $row = static::where('key', $key)->first();
            if (! $row) {
                return $default;
            }
            $v = $row->value;
            if (in_array($key, [self::KEY_BAN_KEYWORDS], true)) {
                return $v ? json_decode($v, true) : [];
            }
            if (in_array($key, [self::KEY_MAX_FILE_SIZE_MB, self::KEY_NEW_USER_DAILY_MESSAGE_LIMIT, self::KEY_NEW_USER_DAYS], true)) {
                return $v !== null && $v !== '' ? (int) $v : $default;
            }
            return $v ?? $default;
        });
    }

    public static function set(string $key, $value): void
    {
        if (is_array($value)) {
            $value = json_encode($value);
        }
        static::updateOrCreate(['key' => $key], ['value' => (string) $value]);
        Cache::forget('chat_setting_' . $key);
    }
}
