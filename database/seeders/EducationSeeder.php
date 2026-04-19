<?php

namespace Database\Seeders;

use App\Models\Course;
use App\Models\CourseChapter;
use App\Models\CourseLesson;
use App\Models\CourseReview;
use App\Models\EducationArticle;
use App\Models\Instructor;
use App\Models\Profile;
use App\Models\ProfileType;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class EducationSeeder extends Seeder
{
    public function run(): void
    {
        $educatorType = ProfileType::where('slug', 'educator')->first();
        if (! $educatorType) {
            return;
        }

        $educatorType->update(['can_use_education' => true]);

        $educatorRole = Role::where('slug', 'educator')->first();

        $educators = [
            [
                'name' => 'مریم کریمی',
                'phone' => '09125551111',
                'slug' => 'mariam-karimi',
                'title' => 'بازیگر و مدرس',
            ],
            [
                'name' => 'علی رضایی',
                'phone' => '09125552222',
                'slug' => 'ali-rezaei',
                'title' => 'کارگردان',
            ],
        ];

        $instructorIds = [];
        foreach ($educators as $e) {
            $user = User::updateOrCreate(
                ['phone' => $e['phone']],
                [
                    'name' => $e['name'],
                    'email' => $e['phone'] . '@phone.castyar.local',
                    'password' => Hash::make('123456'),
                    'profile_type' => 'educator',
                ]
            );

            $profile = Profile::firstOrCreate(
                ['user_id' => $user->id],
                ['profile_type_id' => $educatorType->id]
            );
            if ($profile->profile_type_id !== $educatorType->id) {
                $profile->update(['profile_type_id' => $educatorType->id]);
            }

            if ($educatorRole && ! $user->roles()->where('slug', 'educator')->exists()) {
                $user->roles()->attach($educatorRole->id);
            }

            $instructor = Instructor::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'name' => $e['name'],
                    'slug' => $e['slug'],
                    'title' => $e['title'],
                    'sort_order' => count($instructorIds) + 1,
                    'is_active' => true,
                ]
            );
            $instructorIds[] = $instructor->id;
        }

        $mariamInstructor = Instructor::where('slug', 'mariam-karimi')->first();
        $aliInstructor = Instructor::where('slug', 'ali-rezaei')->first();

        $course1 = Course::updateOrCreate(
            ['slug' => 'amozesh-bazigari-moghadamati'],
            [
                'instructor_id' => $mariamInstructor->id,
                'title' => 'آموزش بازیگری مقدماتی',
                'description' => 'دوره مقدماتی برای آشنایی با اصول بازیگری و تمرین‌های پایه.',
                'level' => 'مقدماتی',
                'price' => 0,
                'sessions' => 12,
                'duration' => '08:30:00',
                'duration_label' => '۱۲ جلسه',
                'discount_percent' => 0,
                'is_popular' => true,
                'is_free' => true,
                'sort_order' => 1,
                'is_active' => true,
            ]
        );

        $course2 = Course::updateOrCreate(
            ['slug' => 'kargardani-pishrafte'],
            [
                'instructor_id' => $aliInstructor->id,
                'title' => 'کارگردانی پیشرفته',
                'description' => 'دوره پیشرفته کارگردانی سینما و تئاتر.',
                'level' => 'پیشرفته',
                'price' => 2500000,
                'sessions' => 20,
                'duration' => '15:00:00',
                'duration_label' => '۲۰ جلسه',
                'discount_percent' => 0,
                'is_popular' => true,
                'is_free' => false,
                'sort_order' => 2,
                'is_active' => true,
            ]
        );

        $course3 = Course::updateOrCreate(
            ['slug' => 'dore-testi'],
            [
                'instructor_id' => $aliInstructor->id,
                'title' => 'دوره تستی — آشنایی با سینما',
                'description' => 'این دوره صرفاً برای تست و نمایش رابط کاربری صفحه آموزش است.',
                'level' => 'مقدماتی',
                'price' => 0,
                'sessions' => 5,
                'duration' => '02:30:00',
                'duration_label' => '۵ جلسه',
                'discount_percent' => 0,
                'is_popular' => false,
                'is_free' => true,
                'sort_order' => 3,
                'is_active' => true,
            ]
        );

        $chaptersData = [
            $course1->id => [
                ['title' => 'معرفی و آشنایی', 'lessons' => [
                    ['title' => 'جلسه اول — آشنایی با دوره', 'duration' => '۳۰ دقیقه'],
                    ['title' => 'جلسه دوم — اصول اولیه', 'duration' => '۴۵ دقیقه'],
                ]],
                ['title' => 'تمرین‌های پایه', 'lessons' => [
                    ['title' => 'جلسه سوم — بدن و حرکت', 'duration' => '۴۵ دقیقه'],
                    ['title' => 'جلسه چهارم — صدا و بیان', 'duration' => '۴۵ دقیقه'],
                ]],
            ],
            $course2->id => [
                ['title' => 'مبانی کارگردانی', 'lessons' => [
                    ['title' => 'جلسه اول — نقش کارگردان', 'duration' => '۶۰ دقیقه'],
                    ['title' => 'جلسه دوم — تحلیل فیلمنامه', 'duration' => '۶۰ دقیقه'],
                ]],
            ],
            $course3->id => [
                ['title' => 'معرفی دوره', 'lessons' => [
                    ['title' => 'جلسه اول — آشنایی', 'duration' => '۳۰ دقیقه'],
                ]],
                ['title' => 'مبانی سینما', 'lessons' => [
                    ['title' => 'جلسه دوم', 'duration' => '۳۰ دقیقه'],
                    ['title' => 'جلسه سوم', 'duration' => '۳۰ دقیقه'],
                ]],
            ],
        ];

        foreach ($chaptersData as $courseId => $chapters) {
            $order = 0;
            foreach ($chapters as $ch) {
                $chapter = CourseChapter::updateOrCreate(
                    ['course_id' => $courseId, 'title' => $ch['title']],
                    ['sort_order' => ++$order]
                );
                $lessonOrder = 0;
                foreach ($ch['lessons'] as $les) {
                    CourseLesson::updateOrCreate(
                        [
                            'course_chapter_id' => $chapter->id,
                            'title' => $les['title'],
                        ],
                        [
                            'duration' => $les['duration'] ?? null,
                            'sort_order' => ++$lessonOrder,
                        ]
                    );
                }
            }
        }

        CourseReview::updateOrCreate(
            ['course_id' => $course3->id, 'user' => 'تست'],
            [
                'score' => 5,
                'text' => 'دوره تستی با موفقیت نمایش داده شد.',
                'is_approved' => true,
            ]
        );

        $articles = [
            [
                'title' => 'چگونه برای نقش آماده شویم؟',
                'slug' => 'prepare-for-role',
                'excerpt' => 'نکات عملی برای آمادگی بازیگر قبل از ایفای نقش.',
                'published_at' => now()->subDays(10),
            ],
            [
                'title' => 'تفاوت سینمای مستقل و هالیوود',
                'slug' => 'independent-vs-hollywood',
                'excerpt' => 'مقایسه ساختار تولید و تأمین مالی.',
                'published_at' => now()->subDays(15),
            ],
            [
                'title' => 'اصول کار با دوربین برای بازیگر',
                'slug' => 'camera-basics-for-actors',
                'excerpt' => 'آشنایی با زوایا و موقعیت دوربین در صحنه.',
                'published_at' => now()->subDays(5),
            ],
        ];

        foreach ($articles as $i => $a) {
            EducationArticle::updateOrCreate(
                ['slug' => $a['slug']],
                [
                    'title' => $a['title'],
                    'excerpt' => $a['excerpt'],
                    'published_at' => $a['published_at'],
                    'sort_order' => $i + 1,
                    'is_active' => true,
                ]
            );
        }
    }
}
