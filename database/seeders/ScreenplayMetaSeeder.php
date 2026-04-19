<?php

namespace Database\Seeders;

use App\Models\ScreenplayGenre;
use App\Models\ScreenplayType;
use App\Models\ScreenplayStatus;
use App\Models\ScreenplayPriceType;
use Illuminate\Database\Seeder;

class ScreenplayMetaSeeder extends Seeder
{
    public function run(): void
    {
        $genres = [
            ['name' => 'درام', 'slug' => 'drama', 'sort_order' => 1],
            ['name' => 'کمدی', 'slug' => 'comedy', 'sort_order' => 2],
            ['name' => 'اکشن', 'slug' => 'action', 'sort_order' => 3],
            ['name' => 'ترسناک', 'slug' => 'horror', 'sort_order' => 4],
            ['name' => 'تاریخی', 'slug' => 'historical', 'sort_order' => 5],
            ['name' => 'عاشقانه', 'slug' => 'romance', 'sort_order' => 6],
            ['name' => 'علمی-تخیلی', 'slug' => 'sci-fi', 'sort_order' => 7],
        ];
        foreach ($genres as $g) {
            ScreenplayGenre::firstOrCreate(['slug' => $g['slug']], array_merge($g, ['is_active' => true]));
        }

        $types = [
            ['name' => 'فیلم کوتاه', 'slug' => 'short-film', 'sort_order' => 1],
            ['name' => 'فیلم بلند', 'slug' => 'feature', 'sort_order' => 2],
            ['name' => 'سریال', 'slug' => 'series', 'sort_order' => 3],
            ['name' => 'تئاتر', 'slug' => 'theater', 'sort_order' => 4],
        ];
        foreach ($types as $t) {
            ScreenplayType::firstOrCreate(['slug' => $t['slug']], array_merge($t, ['is_active' => true]));
        }

        $statuses = [
            ['name' => 'کامل', 'slug' => 'complete', 'sort_order' => 1],
            ['name' => 'در حال نگارش', 'slug' => 'in-progress', 'sort_order' => 2],
        ];
        foreach ($statuses as $s) {
            ScreenplayStatus::firstOrCreate(['slug' => $s['slug']], array_merge($s, ['is_active' => true]));
        }

        $priceTypes = [
            ['name' => 'رایگان', 'slug' => 'free', 'sort_order' => 1],
            ['name' => 'پولی', 'slug' => 'paid', 'sort_order' => 2],
            ['name' => 'قابل مذاکره', 'slug' => 'negotiable', 'sort_order' => 3],
        ];
        foreach ($priceTypes as $p) {
            ScreenplayPriceType::firstOrCreate(['slug' => $p['slug']], array_merge($p, ['is_active' => true]));
        }
    }
}
