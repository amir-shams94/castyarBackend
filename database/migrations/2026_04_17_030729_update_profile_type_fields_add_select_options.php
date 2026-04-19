<?php

use App\Models\ProfileType;
use App\Models\ProfileTypeField;
use Illuminate\Database\Migrations\Migration;

/**
 * این migration فیلدهای موجود را بدون حذف/بازسازی جدول به‌روز می‌کند:
 *  - directing_style  (director)  → نوع جدید multiselect (ژانرها) + فیلد directing_genres اضافه می‌شود
 *  - specialty        (crew)       → multiselect با گزینه‌های تخصص
 *  - equipment        (crew)       → multiselect با گزینه‌های تجهیزات
 *  - activity_region  (crew)       → multiselect با گزینه‌های شهر
 *  - فیلد acting_domain به actor   اضافه می‌شود
 */
return new class extends Migration
{
    public function up(): void
    {
        // ── Director ────────────────────────────────────────────────────────
        $director = ProfileType::where('slug', 'director')->first();
        if ($director) {
            // فیلد directing_genres جدید اضافه می‌شود (اگر از قبل نبود)
            ProfileTypeField::updateOrCreate(
                ['profile_type_id' => $director->id, 'key' => 'directing_genres'],
                [
                    'label'      => 'ژانرهای مورد علاقه',
                    'type'       => ProfileTypeField::TYPE_MULTISELECT,
                    'sort_order' => 2,
                    'is_required'=> false,
                    'options'    => [
                        'items' => [
                            ['value' => 'drama',       'label' => 'درام'],
                            ['value' => 'comedy',      'label' => 'کمدی'],
                            ['value' => 'action',      'label' => 'اکشن'],
                            ['value' => 'thriller',    'label' => 'هیجان‌انگیز'],
                            ['value' => 'horror',      'label' => 'ترسناک'],
                            ['value' => 'romance',     'label' => 'عاشقانه'],
                            ['value' => 'documentary', 'label' => 'مستند'],
                            ['value' => 'animation',   'label' => 'انیمیشن'],
                            ['value' => 'musical',     'label' => 'موزیکال'],
                            ['value' => 'historical',  'label' => 'تاریخی'],
                            ['value' => 'sci_fi',      'label' => 'علمی‌تخیلی'],
                            ['value' => 'art_film',    'label' => 'هنری'],
                        ],
                    ],
                ]
            );

            // directing_style را فقط sort_order آن جابه‌جا می‌کنیم (پس از directing_genres)
            ProfileTypeField::where('profile_type_id', $director->id)
                ->where('key', 'directing_style')
                ->update(['sort_order' => 3, 'label' => 'سبک و رویکرد کارگردانی']);

            // sort_order بقیه فیلدها
            foreach (['portfolio' => 4, 'awards' => 5] as $key => $order) {
                ProfileTypeField::where('profile_type_id', $director->id)
                    ->where('key', $key)
                    ->update(['sort_order' => $order]);
            }
        }

        // ── Crew ─────────────────────────────────────────────────────────────
        $crew = ProfileType::where('slug', 'crew')->first();
        if ($crew) {
            $crewSpecialtyOptions = [
                'items' => [
                    ['value' => 'makeup',        'label' => 'گریم'],
                    ['value' => 'costume',        'label' => 'لباس و طراحی'],
                    ['value' => 'lighting',       'label' => 'نور'],
                    ['value' => 'sound',          'label' => 'صدا'],
                    ['value' => 'editing',        'label' => 'تدوین'],
                    ['value' => 'vfx',            'label' => 'جلوه‌های بصری (VFX)'],
                    ['value' => 'camera',         'label' => 'فیلمبرداری'],
                    ['value' => 'art_direction',  'label' => 'طراحی صحنه'],
                    ['value' => 'production',     'label' => 'تهیه و مدیریت فیلمبرداری'],
                    ['value' => 'stunt',          'label' => 'بدلکاری'],
                    ['value' => 'casting',        'label' => 'کستینگ'],
                ],
            ];

            ProfileTypeField::where('profile_type_id', $crew->id)
                ->where('key', 'specialty')
                ->update([
                    'type'    => ProfileTypeField::TYPE_MULTISELECT,
                    'label'   => 'تخصص اصلی',
                    'options' => json_encode($crewSpecialtyOptions),
                ]);

            ProfileTypeField::where('profile_type_id', $crew->id)
                ->where('key', 'equipment')
                ->update([
                    'type'  => ProfileTypeField::TYPE_MULTISELECT,
                    'options' => json_encode([
                        'items' => [
                            ['value' => 'lighting_kit',  'label' => 'کیت نور'],
                            ['value' => 'sound_kit',     'label' => 'کیت صدا'],
                            ['value' => 'camera_rig',    'label' => 'ریگ دوربین'],
                            ['value' => 'makeup_kit',    'label' => 'جعبه گریم حرفه‌ای'],
                            ['value' => 'costume_stock', 'label' => 'آرشیو لباس'],
                            ['value' => 'editing_suite', 'label' => 'اتاق تدوین'],
                            ['value' => 'dolly_crane',   'label' => 'دالی / جرثقیل'],
                            ['value' => 'drone',         'label' => 'درون / هوایی'],
                            ['value' => 'steadicam',     'label' => 'استدی‌کم'],
                        ],
                    ]),
                ]);

            ProfileTypeField::where('profile_type_id', $crew->id)
                ->where('key', 'activity_region')
                ->update([
                    'type'  => ProfileTypeField::TYPE_MULTISELECT,
                    'options' => json_encode([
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
                    ]),
                ]);
        }

        // ── Actor ─────────────────────────────────────────────────────────────
        $actor = ProfileType::where('slug', 'actor')->first();
        if ($actor) {
            ProfileTypeField::updateOrCreate(
                ['profile_type_id' => $actor->id, 'key' => 'acting_domain'],
                [
                    'label'       => 'حوزه فعالیت',
                    'type'        => ProfileTypeField::TYPE_MULTISELECT,
                    'sort_order'  => 12,
                    'is_required' => false,
                    'options'     => [
                        'items' => [
                            ['value' => 'cinema',  'label' => 'سینما'],
                            ['value' => 'theater', 'label' => 'تئاتر'],
                            ['value' => 'tv',      'label' => 'تلویزیون'],
                            ['value' => 'digital', 'label' => 'دیجیتال / آنلاین'],
                            ['value' => 'dubbing', 'label' => 'دوبله'],
                            ['value' => 'voice',   'label' => 'گویندگی'],
                        ],
                    ],
                ]
            );

            // فیلد‌های بعدی را یک پله جلو می‌بریم
            foreach (['skills' => 13, 'social_links' => 14] as $key => $order) {
                ProfileTypeField::where('profile_type_id', $actor->id)
                    ->where('key', $key)
                    ->update(['sort_order' => $order]);
            }
        }
    }

    public function down(): void
    {
        // بازگشت directing_genres
        $director = ProfileType::where('slug', 'director')->first();
        if ($director) {
            ProfileTypeField::where('profile_type_id', $director->id)
                ->where('key', 'directing_genres')
                ->delete();

            ProfileTypeField::where('profile_type_id', $director->id)
                ->where('key', 'directing_style')
                ->update(['sort_order' => 2, 'label' => 'سبک کارگردانی (ژانرهای مورد علاقه)']);

            foreach (['portfolio' => 3, 'awards' => 4] as $key => $order) {
                ProfileTypeField::where('profile_type_id', $director->id)
                    ->where('key', $key)->update(['sort_order' => $order]);
            }
        }

        // بازگشت crew به textarea/text
        $crew = ProfileType::where('slug', 'crew')->first();
        if ($crew) {
            ProfileTypeField::where('profile_type_id', $crew->id)->where('key', 'specialty')
                ->update(['type' => 'textarea', 'label' => 'تخصص (گریم، لباس، نور، صدا، تدوین و…)', 'options' => null]);
            ProfileTypeField::where('profile_type_id', $crew->id)->where('key', 'equipment')
                ->update(['type' => 'textarea', 'options' => null]);
            ProfileTypeField::where('profile_type_id', $crew->id)->where('key', 'activity_region')
                ->update(['type' => 'text', 'options' => null]);
        }

        // بازگشت actor
        $actor = ProfileType::where('slug', 'actor')->first();
        if ($actor) {
            ProfileTypeField::where('profile_type_id', $actor->id)->where('key', 'acting_domain')->delete();
            foreach (['skills' => 12, 'social_links' => 13] as $key => $order) {
                ProfileTypeField::where('profile_type_id', $actor->id)->where('key', $key)
                    ->update(['sort_order' => $order]);
            }
        }
    }
};
