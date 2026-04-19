<?php

namespace Database\Seeders;

use App\Models\ChatSetting;
use Illuminate\Database\Seeder;

class ChatSettingSeeder extends Seeder
{
    public function run(): void
    {
        $defaults = [
            ChatSetting::KEY_MAX_FILE_SIZE_MB => '20',
            ChatSetting::KEY_NEW_USER_DAILY_MESSAGE_LIMIT => '50',
            ChatSetting::KEY_NEW_USER_DAYS => '30',
            ChatSetting::KEY_BAN_KEYWORDS => json_encode([]),
        ];
        foreach ($defaults as $key => $value) {
            ChatSetting::updateOrCreate(['key' => $key], ['value' => $value]);
        }
    }
}
