<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            ['name' => 'مدیر سیستم', 'slug' => 'admin', 'description' => 'دسترسی کامل به پنل ادمین', 'sort_order' => 0],
            ['name' => 'کاربر', 'slug' => 'user', 'description' => 'کاربر عادی', 'sort_order' => 10],
            ['name' => 'بازیگر', 'slug' => 'actor', 'description' => 'پروفایل بازیگر', 'sort_order' => 20],
            ['name' => 'تهیه‌کننده', 'slug' => 'producer', 'description' => 'پروفایل تهیه‌کننده', 'sort_order' => 21],
            ['name' => 'کارگردان', 'slug' => 'director', 'description' => 'پروفایل کارگردان', 'sort_order' => 22],
            ['name' => 'نویسنده', 'slug' => 'writer', 'description' => 'پروفایل نویسنده/فیلمنامه‌نویس', 'sort_order' => 23],
            ['name' => 'آهنگساز', 'slug' => 'composer', 'description' => 'پروفایل آهنگساز', 'sort_order' => 24],
            ['name' => 'گوینده', 'slug' => 'voice_artist', 'description' => 'پروفایل گوینده/صداپیشه', 'sort_order' => 25],
            ['name' => 'عامل فنی', 'slug' => 'crew', 'description' => 'پروفایل عوامل فنی', 'sort_order' => 26],
            ['name' => 'مدرس', 'slug' => 'educator', 'description' => 'پروفایل مدرس', 'sort_order' => 27],
            ['name' => 'اجاره‌دهنده لوکیشن', 'slug' => 'venue_renter', 'description' => 'پروفایل اجاره‌دهنده', 'sort_order' => 28],
            ['name' => 'اکران‌دهنده', 'slug' => 'screening_host', 'description' => 'پروفایل اکران‌دهنده', 'sort_order' => 29],
        ];

        foreach ($roles as $r) {
            Role::updateOrCreate(
                ['slug' => $r['slug']],
                $r
            );
        }
    }
}
