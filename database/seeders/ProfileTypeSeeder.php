<?php

namespace Database\Seeders;

use App\Models\ProfileType;
use App\Models\ProfileTypeField;
use Illuminate\Database\Seeder;

class ProfileTypeSeeder extends Seeder
{
    public function run(): void
    {
        $types = [
            [
                'name' => 'کاربر عمومی',
                'slug' => 'general',
                'description' => 'پروفایل عمومی همراه با سیستم عضویت',
                'sort_order' => 0,
                'fields' => [
                    ['key' => 'display_name', 'label' => 'نام نمایشی', 'type' => 'text', 'sort_order' => 1],
                    ['key' => 'bio', 'label' => 'درباره من', 'type' => 'textarea', 'sort_order' => 2],
                ],
            ],
            [
                'name' => 'بازیگر',
                'slug' => 'actor',
                'description' => 'پروفایل بازیگران',
                'sort_order' => 1,
                'fields' => self::actorFields(),
            ],
            [
                'name' => 'تهیه‌کننده',
                'slug' => 'producer',
                'description' => 'پروفایل تهیه‌کنندگان و استودیوها',
                'sort_order' => 2,
                'fields' => [
                    ['key' => 'company_name', 'label' => 'نام شرکت/استودیو', 'type' => 'text', 'sort_order' => 1, 'is_required' => true],
                    ['key' => 'work_history', 'label' => 'سابقه کاری و پروژه‌های قبلی', 'type' => 'rich_text', 'sort_order' => 2],
                    ['key' => 'logo', 'label' => 'لوگو', 'type' => 'file', 'options' => ['accepted' => 'image/*'], 'sort_order' => 3],
                    ['key' => 'company_images', 'label' => 'تصاویر شرکت', 'type' => 'gallery', 'options' => ['max' => 20], 'sort_order' => 4],
                    ['key' => 'contact_info', 'label' => 'اطلاعات تماس حرفه‌ای', 'type' => 'json', 'sort_order' => 5],
                ],
            ],
            [
                'name' => 'کارگردان',
                'slug' => 'director',
                'description' => 'کارگردانان سینما، تئاتر و موزیک‌ویدئو',
                'sort_order' => 3,
                'fields' => [
                    ['key' => 'artistic_bio', 'label' => 'بیوگرافی هنری', 'type' => 'rich_text', 'sort_order' => 1],
                    [
                        'key' => 'directing_genres',
                        'label' => 'ژانرهای مورد علاقه',
                        'type' => 'multiselect',
                        'sort_order' => 2,
                        'options' => [
                            'items' => [
                                ['value' => 'drama',      'label' => 'درام'],
                                ['value' => 'comedy',     'label' => 'کمدی'],
                                ['value' => 'action',     'label' => 'اکشن'],
                                ['value' => 'thriller',   'label' => 'هیجان‌انگیز'],
                                ['value' => 'horror',     'label' => 'ترسناک'],
                                ['value' => 'romance',    'label' => 'عاشقانه'],
                                ['value' => 'documentary','label' => 'مستند'],
                                ['value' => 'animation',  'label' => 'انیمیشن'],
                                ['value' => 'musical',    'label' => 'موزیکال'],
                                ['value' => 'historical', 'label' => 'تاریخی'],
                                ['value' => 'sci_fi',     'label' => 'علمی‌تخیلی'],
                                ['value' => 'art_film',   'label' => 'هنری'],
                            ],
                        ],
                    ],
                    ['key' => 'directing_style', 'label' => 'سبک و رویکرد کارگردانی', 'type' => 'textarea', 'sort_order' => 3],
                    ['key' => 'portfolio', 'label' => 'پورتفولیو پروژه‌ها', 'type' => 'rich_text', 'sort_order' => 4],
                    ['key' => 'awards', 'label' => 'جوایز و افتخارات', 'type' => 'rich_text', 'sort_order' => 5],
                ],
            ],
            [
                'name' => 'گریمور و عامل فنی',
                'slug' => 'crew',
                'description' => 'گریمورها، نور، صدا، تدوین و عوامل فنی',
                'sort_order' => 4,
                'fields' => [
                    [
                        'key' => 'specialty',
                        'label' => 'تخصص اصلی',
                        'type' => 'multiselect',
                        'sort_order' => 1,
                        'options' => [
                            'items' => [
                                ['value' => 'makeup',       'label' => 'گریم'],
                                ['value' => 'costume',      'label' => 'لباس و طراحی'],
                                ['value' => 'lighting',     'label' => 'نور'],
                                ['value' => 'sound',        'label' => 'صدا'],
                                ['value' => 'editing',      'label' => 'تدوین'],
                                ['value' => 'vfx',          'label' => 'جلوه‌های بصری (VFX)'],
                                ['value' => 'camera',       'label' => 'فیلمبرداری'],
                                ['value' => 'art_direction','label' => 'طراحی صحنه'],
                                ['value' => 'production',   'label' => 'تهیه و مدیریت فیلمبرداری'],
                                ['value' => 'stunt',        'label' => 'بدلکاری'],
                                ['value' => 'casting',      'label' => 'کستینگ'],
                            ],
                        ],
                    ],
                    ['key' => 'portfolio_gallery', 'label' => 'نمونه‌کارها (گالری Before/After)', 'type' => 'gallery', 'options' => ['max' => 30], 'sort_order' => 2],
                    [
                        'key' => 'equipment',
                        'label' => 'تجهیزات موجود',
                        'type' => 'multiselect',
                        'sort_order' => 3,
                        'options' => [
                            'items' => [
                                ['value' => 'lighting_kit',   'label' => 'کیت نور'],
                                ['value' => 'sound_kit',      'label' => 'کیت صدا'],
                                ['value' => 'camera_rig',     'label' => 'ریگ دوربین'],
                                ['value' => 'makeup_kit',     'label' => 'جعبه گریم حرفه‌ای'],
                                ['value' => 'costume_stock',  'label' => 'آرشیو لباس'],
                                ['value' => 'editing_suite',  'label' => 'اتاق تدوین'],
                                ['value' => 'dolly_crane',    'label' => 'دالی / جرثقیل'],
                                ['value' => 'drone',          'label' => 'درون / هوایی'],
                                ['value' => 'steadicam',      'label' => 'استدی‌کم'],
                            ],
                        ],
                    ],
                    [
                        'key' => 'activity_region',
                        'label' => 'محدوده جغرافیایی فعالیت',
                        'type' => 'multiselect',
                        'sort_order' => 4,
                        'options' => [
                            'items' => [
                                ['value' => 'tehran',     'label' => 'تهران'],
                                ['value' => 'isfahan',    'label' => 'اصفهان'],
                                ['value' => 'shiraz',     'label' => 'شیراز'],
                                ['value' => 'mashhad',    'label' => 'مشهد'],
                                ['value' => 'tabriz',     'label' => 'تبریز'],
                                ['value' => 'karaj',      'label' => 'کرج'],
                                ['value' => 'ahvaz',      'label' => 'اهواز'],
                                ['value' => 'rasht',      'label' => 'رشت'],
                                ['value' => 'nationwide', 'label' => 'سراسر کشور'],
                                ['value' => 'abroad',     'label' => 'خارج از کشور'],
                            ],
                        ],
                    ],
                ],
            ],
            [
                'name' => 'اجاره‌دهنده سالن و لوکیشن',
                'slug' => 'venue_renter',
                'description' => 'سالن‌ها و لوکیشن‌های اجاره‌ای',
                'sort_order' => 5,
                'fields' => [
                    ['key' => 'venue_name', 'label' => 'نام سالن/لوکیشن', 'type' => 'text', 'sort_order' => 1, 'is_required' => true],
                    ['key' => 'address_map', 'label' => 'آدرس دقیق و نقشه', 'type' => 'textarea', 'sort_order' => 2],
                    ['key' => 'venue_gallery', 'label' => 'گالری تصاویر (حداقل ۱۰ عکس)', 'type' => 'gallery', 'options' => ['max' => 50], 'sort_order' => 3],
                    ['key' => 'capacity_facilities', 'label' => 'ظرفیت و امکانات', 'type' => 'textarea', 'sort_order' => 4],
                    ['key' => 'rental_prices', 'label' => 'قیمت اجاره (ساعتی، روزانه، ماهانه)', 'type' => 'json', 'sort_order' => 5],
                ],
            ],
            [
                'name' => 'مدرس و آموزش‌دهنده',
                'slug' => 'educator',
                'description' => 'مدرسان و آموزش‌دهندگان هنر',
                'sort_order' => 6,
                'fields' => [
                    ['key' => 'teaching_history', 'label' => 'سوابق تدریس', 'type' => 'rich_text', 'sort_order' => 1],
                    ['key' => 'expertise', 'label' => 'زمینه تخصصی (بازیگری، کارگردانی، فیلمنامه‌نویسی و…)', 'type' => 'textarea', 'sort_order' => 2],
                    ['key' => 'certificates', 'label' => 'مدارک و گواهینامه‌ها', 'type' => 'file', 'options' => ['accepted' => ['application/pdf', 'image/*']], 'sort_order' => 3],
                    ['key' => 'intro_video', 'label' => 'نمونه تدریس (ویدئو معرفی)', 'type' => 'file', 'options' => ['accepted' => 'video/*'], 'sort_order' => 4],
                ],
            ],
            [
                'name' => 'کارگاه و گروه هنری',
                'slug' => 'workshop',
                'description' => 'کارگاه‌ها و گروه‌های هنری',
                'sort_order' => 7,
                'fields' => [
                    ['key' => 'group_name', 'label' => 'نام کارگاه/گروه', 'type' => 'text', 'sort_order' => 1, 'is_required' => true],
                    ['key' => 'main_members', 'label' => 'اعضای اصلی', 'type' => 'rich_text', 'sort_order' => 2],
                    ['key' => 'group_projects', 'label' => 'پروژه‌های گروهی', 'type' => 'rich_text', 'sort_order' => 3],
                    ['key' => 'events_performances', 'label' => 'رویدادها و اجراها', 'type' => 'rich_text', 'sort_order' => 4],
                ],
            ],
            [
                'name' => 'نویسنده و فیلمنامه‌نویس',
                'slug' => 'writer',
                'description' => 'نویسندگان و فیلمنامه‌نویسان',
                'sort_order' => 8,
                'fields' => [
                    ['key' => 'literary_bio', 'label' => 'بیوگرافی ادبی', 'type' => 'rich_text', 'sort_order' => 1],
                    ['key' => 'writing_style', 'label' => 'سبک نویسندگی', 'type' => 'textarea', 'sort_order' => 2],
                    ['key' => 'published_works', 'label' => 'آثار منتشر شده', 'type' => 'rich_text', 'sort_order' => 3],
                    ['key' => 'literary_awards', 'label' => 'جوایز ادبی', 'type' => 'rich_text', 'sort_order' => 4],
                ],
            ],
            ['name' => 'آهنگساز', 'slug' => 'composer', 'description' => null, 'sort_order' => 9, 'fields' => []],
            ['name' => 'گوینده', 'slug' => 'voice_artist', 'description' => null, 'sort_order' => 10, 'fields' => []],
            ['name' => 'اکران‌دهنده', 'slug' => 'screening_host', 'description' => null, 'sort_order' => 11, 'fields' => []],
        ];

        foreach ($types as $item) {
            $fields = $item['fields'];
            unset($item['fields']);
            $type = ProfileType::updateOrCreate(
                ['slug' => $item['slug']],
                $item
            );
            foreach ($fields as $f) {
                $opts = $f['options'] ?? null;
                unset($f['options']);
                ProfileTypeField::updateOrCreate(
                    ['profile_type_id' => $type->id, 'key' => $f['key']],
                    array_merge($f, ['options' => $opts])
                );
            }
        }
    }

    // ─── helper: شهرهای ایران ────────────────────────────────────────────────

    private static function iranianCities(): array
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

    // ─── helper: فیلدهای کامل بازیگر ────────────────────────────────────────

    private static function actorFields(): array
    {
        $cities = self::iranianCities();

        return [
            // ── اطلاعات شخصی ────────────────────────────────────────────────
            ['key' => 'first_name',  'label' => 'نام',           'type' => 'text', 'sort_order' => 1,  'is_required' => true],
            ['key' => 'last_name',   'label' => 'نام خانوادگی',  'type' => 'text', 'sort_order' => 2,  'is_required' => true],
            ['key' => 'stage_name',  'label' => 'نام مستعار (هنری)', 'type' => 'text', 'sort_order' => 3],
            ['key' => 'birth_date',  'label' => 'تاریخ تولد (شمسی)', 'type' => 'date', 'sort_order' => 4],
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

            // ── بیوگرافی ────────────────────────────────────────────────────
            ['key' => 'bio', 'label' => 'بیوگرافی کامل', 'type' => 'rich_text', 'sort_order' => 7],

            // ── رسانه‌ها ─────────────────────────────────────────────────────
            ['key' => 'photo_gallery', 'label' => 'گالری تصاویر',  'type' => 'gallery',       'sort_order' => 8,  'options' => ['max' => 50]],
            ['key' => 'video_gallery', 'label' => 'گالری ویدئو',   'type' => 'video_gallery',  'sort_order' => 9,  'options' => ['max' => 10]],
            ['key' => 'resume_pdf',    'label' => 'رزومه حرفه‌ای (PDF)', 'type' => 'file',     'sort_order' => 10, 'options' => ['accepted' => 'application/pdf']],

            // ── مشخصات فیزیکی ───────────────────────────────────────────────
            ['key' => 'age',    'label' => 'سن',  'type' => 'number', 'sort_order' => 11],
            ['key' => 'height', 'label' => 'قد (سانتی‌متر)', 'type' => 'number', 'sort_order' => 12],
            ['key' => 'weight', 'label' => 'وزن (کیلوگرم)',  'type' => 'number', 'sort_order' => 13],
            [
                'key'        => 'eye_color',
                'label'      => 'رنگ چشم',
                'type'       => 'multiselect',
                'sort_order' => 14,
                'options'    => [
                    'items' => [
                        ['value' => 'black',  'label' => 'مشکی'],
                        ['value' => 'brown',  'label' => 'قهوه‌ای'],
                        ['value' => 'hazel',  'label' => 'فندقی'],
                        ['value' => 'green',  'label' => 'سبز'],
                        ['value' => 'blue',   'label' => 'آبی'],
                        ['value' => 'gray',   'label' => 'خاکستری'],
                        ['value' => 'amber',  'label' => 'عسلی'],
                        ['value' => 'mixed',  'label' => 'دو رنگ'],
                    ],
                ],
            ],
            [
                'key'        => 'hair_color',
                'label'      => 'رنگ مو',
                'type'       => 'multiselect',
                'sort_order' => 15,
                'options'    => [
                    'items' => [
                        ['value' => 'black',        'label' => 'مشکی'],
                        ['value' => 'dark_brown',   'label' => 'قهوه‌ای تیره'],
                        ['value' => 'light_brown',  'label' => 'قهوه‌ای روشن'],
                        ['value' => 'blonde',       'label' => 'بلوند'],
                        ['value' => 'dark_blonde',  'label' => 'بلوند تیره'],
                        ['value' => 'red',          'label' => 'قرمز / بورزردی'],
                        ['value' => 'gray',         'label' => 'خاکستری / نقره‌ای'],
                        ['value' => 'white',        'label' => 'سفید'],
                        ['value' => 'bald',         'label' => 'تراشیده'],
                    ],
                ],
            ],
            [
                'key'        => 'physical_features',
                'label'      => 'ویژگی‌های ظاهری',
                'type'       => 'multiselect',
                'sort_order' => 16,
                'options'    => [
                    'items' => [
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
                    ],
                ],
            ],
            ['key' => 'physical_condition', 'label' => 'وضعیت جسمانی', 'type' => 'textarea', 'sort_order' => 17],

            // ── توانایی‌ها و مهارت‌ها ────────────────────────────────────────
            [
                'key'        => 'abilities',
                'label'      => 'توانایی‌ها و مهارت‌ها',
                'type'       => 'multiselect',
                'sort_order' => 18,
                'options'    => [
                    'items' => [
                        ['value' => 'car_driving',   'label' => 'رانندگی خودرو'],
                        ['value' => 'motorcycle',    'label' => 'رانندگی موتورسیکلت'],
                        ['value' => 'boating',       'label' => 'قایق‌رانی'],
                        ['value' => 'dance',         'label' => 'رقص'],
                        ['value' => 'singing',       'label' => 'آواز'],
                        ['value' => 'acrobatics',    'label' => 'آکروبات'],
                        ['value' => 'horse_riding',  'label' => 'اسب‌سواری'],
                        ['value' => 'swimming',      'label' => 'شنا'],
                        ['value' => 'martial_arts',  'label' => 'هنرهای رزمی'],
                        ['value' => 'fencing',       'label' => 'شمشیربازی'],
                        ['value' => 'skiing',        'label' => 'اسکی'],
                        ['value' => 'climbing',      'label' => 'کوه‌نوردی / صخره‌نوردی'],
                    ],
                ],
            ],
            [
                'key'        => 'extra_skills',
                'label'      => 'سایر مهارت‌های خاص',
                'type'       => 'list',
                'sort_order' => 19,
                'options'    => ['item_label' => 'مهارت'],
            ],

            // ── زبان‌ها و گویش‌ها ─────────────────────────────────────────────
            [
                'key'        => 'languages',
                'label'      => 'زبان‌ها',
                'type'       => 'multiselect',
                'sort_order' => 20,
                'options'    => [
                    'items' => [
                        ['value' => 'fa', 'label' => 'فارسی'],
                        ['value' => 'en', 'label' => 'انگلیسی'],
                        ['value' => 'tr', 'label' => 'ترکی'],
                        ['value' => 'ar', 'label' => 'عربی'],
                        ['value' => 'fr', 'label' => 'فرانسوی'],
                        ['value' => 'de', 'label' => 'آلمانی'],
                        ['value' => 'ru', 'label' => 'روسی'],
                        ['value' => 'it', 'label' => 'ایتالیایی'],
                        ['value' => 'es', 'label' => 'اسپانیایی'],
                    ],
                ],
            ],
            [
                'key'        => 'dialects',
                'label'      => 'گویش‌ها',
                'type'       => 'multiselect',
                'sort_order' => 21,
                'options'    => [
                    'items' => [
                        ['value' => 'azeri_turkish',  'label' => 'ترکی آذری'],
                        ['value' => 'kurdish',        'label' => 'کردی'],
                        ['value' => 'luri',           'label' => 'لری'],
                        ['value' => 'gilaki',         'label' => 'گیلکی'],
                        ['value' => 'mazandarani',    'label' => 'مازندرانی'],
                        ['value' => 'arabic_khu',     'label' => 'عربی خوزستانی'],
                        ['value' => 'baluchi',        'label' => 'بلوچی'],
                        ['value' => 'isfahani',       'label' => 'اصفهانی'],
                        ['value' => 'shirazi',        'label' => 'شیرازی'],
                        ['value' => 'tehrani',        'label' => 'تهرانی'],
                        ['value' => 'khorasani',      'label' => 'خراسانی'],
                    ],
                ],
            ],

            // ── توانایی‌های ویژه ──────────────────────────────────────────────
            ['key' => 'special_abilities_desc', 'label' => 'توضیح توانایی‌های ویژه', 'type' => 'textarea',  'sort_order' => 22],
            [
                'key'        => 'special_abilities_docs',
                'label'      => 'مدارک توانایی‌های ویژه',
                'type'       => 'gallery',
                'sort_order' => 23,
                'options'    => ['max' => 10],
            ],
        ];
    }
}
