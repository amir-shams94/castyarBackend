<?php

use App\Models\ProfileType;
use App\Models\ProfileTypeField;
use Illuminate\Database\Migrations\Migration;

/**
 * به‌روزرسانی فیلدهای نوع پروفایل «بازیگر» بر اساس طراحی جدید:
 *  - حذف: skills, social_links, acting_domain
 *  - به‌روزرسانی: height, weight (text→number), eye_color, hair_color (text→multiselect)
 *  - افزودن: stage_name, residence_city, cities_of_activity, age,
 *            physical_features, physical_condition, abilities, extra_skills,
 *            languages, dialects, special_abilities_desc, special_abilities_docs
 */
return new class extends Migration
{
    // ─── کمکی: شهرهای ایران ──────────────────────────────────────────────────
    private static function cities(): array
    {
        return [
            ['value' => 'tehran',        'label' => 'تهران'],
            ['value' => 'karaj',         'label' => 'کرج'],
            ['value' => 'isfahan',       'label' => 'اصفهان'],
            ['value' => 'mashhad',       'label' => 'مشهد'],
            ['value' => 'tabriz',        'label' => 'تبریز'],
            ['value' => 'shiraz',        'label' => 'شیراز'],
            ['value' => 'ahvaz',         'label' => 'اهواز'],
            ['value' => 'qom',           'label' => 'قم'],
            ['value' => 'kerman',        'label' => 'کرمان'],
            ['value' => 'rasht',         'label' => 'رشت'],
            ['value' => 'zahedan',       'label' => 'زاهدان'],
            ['value' => 'urmia',         'label' => 'ارومیه'],
            ['value' => 'hamedan',       'label' => 'همدان'],
            ['value' => 'kermanshah',    'label' => 'کرمانشاه'],
            ['value' => 'ardabil',       'label' => 'اردبیل'],
            ['value' => 'bandar_abbas',  'label' => 'بندرعباس'],
            ['value' => 'zanjan',        'label' => 'زنجان'],
            ['value' => 'sanandaj',      'label' => 'سنندج'],
            ['value' => 'qazvin',        'label' => 'قزوین'],
            ['value' => 'yazd',          'label' => 'یزد'],
            ['value' => 'sari',          'label' => 'ساری'],
            ['value' => 'gorgan',        'label' => 'گرگان'],
            ['value' => 'bushehr',       'label' => 'بوشهر'],
            ['value' => 'khorramabad',   'label' => 'خرم‌آباد'],
            ['value' => 'ilam',          'label' => 'ایلام'],
            ['value' => 'birjand',       'label' => 'بیرجند'],
            ['value' => 'shahrekord',    'label' => 'شهرکرد'],
            ['value' => 'bojnord',       'label' => 'بجنورد'],
            ['value' => 'arak',          'label' => 'اراک'],
            ['value' => 'kashan',        'label' => 'کاشان'],
            ['value' => 'abadan',        'label' => 'آبادان'],
            ['value' => 'najafabad',     'label' => 'نجف‌آباد'],
            ['value' => 'sabzevar',      'label' => 'سبزوار'],
            ['value' => 'khoy',          'label' => 'خوی'],
            ['value' => 'nationwide',    'label' => 'سراسر کشور'],
            ['value' => 'abroad',        'label' => 'خارج از کشور'],
        ];
    }

    public function up(): void
    {
        $actor = ProfileType::where('slug', 'actor')->first();
        if (! $actor) {
            return;
        }

        $id = $actor->id;
        $cities = self::cities();

        // ── حذف فیلدهای منسوخ ──────────────────────────────────────────────
        ProfileTypeField::where('profile_type_id', $id)
            ->whereIn('key', ['skills', 'social_links', 'acting_domain'])
            ->delete();

        // ── به‌روزرسانی فیلدهای موجود ────────────────────────────────────────
        ProfileTypeField::where('profile_type_id', $id)->where('key', 'first_name')
            ->update(['sort_order' => 1, 'label' => 'نام', 'is_required' => true]);

        ProfileTypeField::where('profile_type_id', $id)->where('key', 'last_name')
            ->update(['sort_order' => 2, 'label' => 'نام خانوادگی', 'is_required' => true]);

        ProfileTypeField::where('profile_type_id', $id)->where('key', 'birth_date')
            ->update(['sort_order' => 4, 'label' => 'تاریخ تولد (شمسی)']);

        ProfileTypeField::where('profile_type_id', $id)->where('key', 'bio')
            ->update(['sort_order' => 7, 'label' => 'بیوگرافی کامل', 'type' => 'rich_text']);

        ProfileTypeField::where('profile_type_id', $id)->where('key', 'photo_gallery')
            ->update(['sort_order' => 8]);

        ProfileTypeField::where('profile_type_id', $id)->where('key', 'video_gallery')
            ->update(['sort_order' => 9]);

        ProfileTypeField::where('profile_type_id', $id)->where('key', 'resume_pdf')
            ->update(['sort_order' => 10, 'label' => 'رزومه حرفه‌ای (PDF)']);

        ProfileTypeField::where('profile_type_id', $id)->where('key', 'height')
            ->update(['sort_order' => 12, 'label' => 'قد (سانتی‌متر)', 'type' => 'number']);

        ProfileTypeField::where('profile_type_id', $id)->where('key', 'weight')
            ->update(['sort_order' => 13, 'label' => 'وزن (کیلوگرم)', 'type' => 'number']);

        ProfileTypeField::where('profile_type_id', $id)->where('key', 'eye_color')
            ->update([
                'sort_order' => 14,
                'type'       => 'multiselect',
                'options'    => json_encode(['items' => [
                    ['value' => 'black', 'label' => 'مشکی'],
                    ['value' => 'brown', 'label' => 'قهوه‌ای'],
                    ['value' => 'hazel', 'label' => 'فندقی'],
                    ['value' => 'green', 'label' => 'سبز'],
                    ['value' => 'blue',  'label' => 'آبی'],
                    ['value' => 'gray',  'label' => 'خاکستری'],
                    ['value' => 'amber', 'label' => 'عسلی'],
                    ['value' => 'mixed', 'label' => 'دو رنگ'],
                ]]),
            ]);

        ProfileTypeField::where('profile_type_id', $id)->where('key', 'hair_color')
            ->update([
                'sort_order' => 15,
                'type'       => 'multiselect',
                'options'    => json_encode(['items' => [
                    ['value' => 'black',       'label' => 'مشکی'],
                    ['value' => 'dark_brown',  'label' => 'قهوه‌ای تیره'],
                    ['value' => 'light_brown', 'label' => 'قهوه‌ای روشن'],
                    ['value' => 'blonde',      'label' => 'بلوند'],
                    ['value' => 'dark_blonde', 'label' => 'بلوند تیره'],
                    ['value' => 'red',         'label' => 'قرمز / بورزردی'],
                    ['value' => 'gray',        'label' => 'خاکستری / نقره‌ای'],
                    ['value' => 'white',       'label' => 'سفید'],
                    ['value' => 'bald',        'label' => 'تراشیده'],
                ]]),
            ]);

        // ── افزودن فیلدهای جدید ─────────────────────────────────────────────
        $newFields = [
            [
                'key'        => 'stage_name',
                'label'      => 'نام مستعار (هنری)',
                'type'       => 'text',
                'sort_order' => 3,
            ],
            [
                'key'        => 'residence_city',
                'label'      => 'شهر محل سکونت',
                'type'       => 'select',
                'sort_order' => 5,
                'options'    => ['items' => $cities],
            ],
            [
                'key'        => 'cities_of_activity',
                'label'      => 'شهرهای محل فعالیت',
                'type'       => 'multiselect',
                'sort_order' => 6,
                'options'    => ['items' => $cities],
            ],
            [
                'key'        => 'age',
                'label'      => 'سن',
                'type'       => 'number',
                'sort_order' => 11,
            ],
            [
                'key'        => 'physical_features',
                'label'      => 'ویژگی‌های ظاهری',
                'type'       => 'multiselect',
                'sort_order' => 16,
                'options'    => ['items' => [
                    ['value' => 'tall',          'label' => 'قد بلند'],
                    ['value' => 'medium_height', 'label' => 'قد متوسط'],
                    ['value' => 'short',         'label' => 'قد کوتاه'],
                    ['value' => 'athletic',      'label' => 'اندام ورزشکاری'],
                    ['value' => 'slim',          'label' => 'لاغر'],
                    ['value' => 'normal_build',  'label' => 'اندام معمولی'],
                    ['value' => 'large_build',   'label' => 'اندام درشت'],
                    ['value' => 'beard',         'label' => 'ریش و سبیل'],
                    ['value' => 'bald_head',     'label' => 'سر طاس / نیمه‌طاس'],
                    ['value' => 'tattoo',        'label' => 'خالکوبی'],
                    ['value' => 'glasses',       'label' => 'عینک'],
                ]],
            ],
            [
                'key'        => 'physical_condition',
                'label'      => 'وضعیت جسمانی',
                'type'       => 'textarea',
                'sort_order' => 17,
            ],
            [
                'key'        => 'abilities',
                'label'      => 'توانایی‌ها و مهارت‌ها',
                'type'       => 'multiselect',
                'sort_order' => 18,
                'options'    => ['items' => [
                    ['value' => 'car_driving',  'label' => 'رانندگی خودرو'],
                    ['value' => 'motorcycle',   'label' => 'رانندگی موتورسیکلت'],
                    ['value' => 'boating',      'label' => 'قایق‌رانی'],
                    ['value' => 'dance',        'label' => 'رقص'],
                    ['value' => 'singing',      'label' => 'آواز'],
                    ['value' => 'acrobatics',   'label' => 'آکروبات'],
                    ['value' => 'horse_riding', 'label' => 'اسب‌سواری'],
                    ['value' => 'swimming',     'label' => 'شنا'],
                    ['value' => 'martial_arts', 'label' => 'هنرهای رزمی'],
                    ['value' => 'fencing',      'label' => 'شمشیربازی'],
                    ['value' => 'skiing',       'label' => 'اسکی'],
                    ['value' => 'climbing',     'label' => 'کوه‌نوردی / صخره‌نوردی'],
                ]],
            ],
            [
                'key'        => 'extra_skills',
                'label'      => 'سایر مهارت‌های خاص',
                'type'       => 'list',
                'sort_order' => 19,
                'options'    => ['item_label' => 'مهارت'],
            ],
            [
                'key'        => 'languages',
                'label'      => 'زبان‌ها',
                'type'       => 'multiselect',
                'sort_order' => 20,
                'options'    => ['items' => [
                    ['value' => 'fa', 'label' => 'فارسی'],
                    ['value' => 'en', 'label' => 'انگلیسی'],
                    ['value' => 'tr', 'label' => 'ترکی'],
                    ['value' => 'ar', 'label' => 'عربی'],
                    ['value' => 'fr', 'label' => 'فرانسوی'],
                    ['value' => 'de', 'label' => 'آلمانی'],
                    ['value' => 'ru', 'label' => 'روسی'],
                    ['value' => 'it', 'label' => 'ایتالیایی'],
                    ['value' => 'es', 'label' => 'اسپانیایی'],
                ]],
            ],
            [
                'key'        => 'dialects',
                'label'      => 'گویش‌ها',
                'type'       => 'multiselect',
                'sort_order' => 21,
                'options'    => ['items' => [
                    ['value' => 'azeri_turkish', 'label' => 'ترکی آذری'],
                    ['value' => 'kurdish',       'label' => 'کردی'],
                    ['value' => 'luri',          'label' => 'لری'],
                    ['value' => 'gilaki',        'label' => 'گیلکی'],
                    ['value' => 'mazandarani',   'label' => 'مازندرانی'],
                    ['value' => 'arabic_khu',    'label' => 'عربی خوزستانی'],
                    ['value' => 'baluchi',       'label' => 'بلوچی'],
                    ['value' => 'isfahani',      'label' => 'اصفهانی'],
                    ['value' => 'shirazi',       'label' => 'شیرازی'],
                    ['value' => 'tehrani',       'label' => 'تهرانی'],
                    ['value' => 'khorasani',     'label' => 'خراسانی'],
                ]],
            ],
            [
                'key'        => 'special_abilities_desc',
                'label'      => 'توضیح توانایی‌های ویژه',
                'type'       => 'textarea',
                'sort_order' => 22,
            ],
            [
                'key'        => 'special_abilities_docs',
                'label'      => 'مدارک توانایی‌های ویژه',
                'type'       => 'gallery',
                'sort_order' => 23,
                'options'    => ['max' => 10],
            ],
        ];

        foreach ($newFields as $field) {
            $opts = $field['options'] ?? null;
            unset($field['options']);
            ProfileTypeField::updateOrCreate(
                ['profile_type_id' => $id, 'key' => $field['key']],
                array_merge($field, ['options' => $opts])
            );
        }
    }

    public function down(): void
    {
        $actor = ProfileType::where('slug', 'actor')->first();
        if (! $actor) {
            return;
        }

        $id = $actor->id;

        // حذف فیلدهای جدید
        ProfileTypeField::where('profile_type_id', $id)
            ->whereIn('key', [
                'stage_name', 'residence_city', 'cities_of_activity', 'age',
                'physical_features', 'physical_condition', 'abilities',
                'extra_skills', 'languages', 'dialects',
                'special_abilities_desc', 'special_abilities_docs',
            ])
            ->delete();

        // بازگشت فیلدهای تغییریافته به حالت قبل
        ProfileTypeField::where('profile_type_id', $id)->where('key', 'height')
            ->update(['type' => 'text', 'label' => 'قد', 'sort_order' => 8]);
        ProfileTypeField::where('profile_type_id', $id)->where('key', 'weight')
            ->update(['type' => 'text', 'label' => 'وزن', 'sort_order' => 9]);
        ProfileTypeField::where('profile_type_id', $id)->where('key', 'eye_color')
            ->update(['type' => 'text', 'options' => null, 'sort_order' => 10]);
        ProfileTypeField::where('profile_type_id', $id)->where('key', 'hair_color')
            ->update(['type' => 'text', 'options' => null, 'sort_order' => 11]);

        // بازگشت فیلدهای حذف‌شده
        ProfileTypeField::updateOrCreate(
            ['profile_type_id' => $id, 'key' => 'skills'],
            ['label' => 'مهارت‌های ویژه', 'type' => 'list', 'sort_order' => 12, 'options' => ['item_label' => 'مهارت']]
        );
        ProfileTypeField::updateOrCreate(
            ['profile_type_id' => $id, 'key' => 'social_links'],
            ['label' => 'شبکه‌های اجتماعی', 'type' => 'json', 'sort_order' => 13, 'options' => null]
        );
    }
};
