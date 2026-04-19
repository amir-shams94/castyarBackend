<?php

namespace Database\Seeders;

use App\Models\ClassifiedCategory;
use App\Models\ClassifiedCity;
use App\Models\ClassifiedDistrict;
use App\Models\ClassifiedEquipmentType;
use Illuminate\Database\Seeder;

class ClassifiedFilterSeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['name' => 'اجاره تجهیزات', 'slug' => 'equipment_rental', 'sort_order' => 1],
            ['name' => 'لوکیشن و استودیو', 'slug' => 'location_listing', 'sort_order' => 2],
            ['name' => 'همکاری', 'slug' => 'collaboration', 'sort_order' => 3],
            ['name' => 'استخدام', 'slug' => 'job_listing', 'sort_order' => 4],
            ['name' => 'متفرقه', 'slug' => 'other', 'sort_order' => 5],
        ];
        foreach ($categories as $c) {
            ClassifiedCategory::firstOrCreate(['slug' => $c['slug']], array_merge($c, ['is_active' => true]));
        }

        $cities = [
            ['name' => 'تهران', 'slug' => 'tehran', 'sort_order' => 1],
            ['name' => 'اصفهان', 'slug' => 'isfahan', 'sort_order' => 2],
            ['name' => 'شیراز', 'slug' => 'shiraz', 'sort_order' => 3],
            ['name' => 'مشهد', 'slug' => 'mashhad', 'sort_order' => 4],
            ['name' => 'تبریز', 'slug' => 'tabriz', 'sort_order' => 5],
        ];
        foreach ($cities as $c) {
            $city = ClassifiedCity::firstOrCreate(['slug' => $c['slug']], array_merge($c, ['is_active' => true]));
            $districts = [
                ['name' => 'شمال', 'slug' => 'north'],
                ['name' => 'جنوب', 'slug' => 'south'],
                ['name' => 'شرق', 'slug' => 'east'],
                ['name' => 'غرب', 'slug' => 'west'],
                ['name' => 'مرکز', 'slug' => 'center'],
            ];
            foreach ($districts as $i => $d) {
                ClassifiedDistrict::firstOrCreate(
                    ['classified_city_id' => $city->id, 'slug' => $d['slug']],
                    ['name' => $d['name'], 'sort_order' => $i + 1, 'is_active' => true]
                );
            }
        }

        $equipment = [
            ['name' => 'دوربین', 'slug' => 'camera', 'sort_order' => 1],
            ['name' => 'نور', 'slug' => 'lighting', 'sort_order' => 2],
            ['name' => 'صدابرداری', 'slug' => 'sound', 'sort_order' => 3],
            ['name' => 'استودیو', 'slug' => 'studio', 'sort_order' => 4],
        ];
        foreach ($equipment as $e) {
            ClassifiedEquipmentType::firstOrCreate(['slug' => $e['slug']], array_merge($e, ['is_active' => true]));
        }
    }
}
