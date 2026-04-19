<?php

namespace Database\Seeders;

use App\Models\MembershipPlan;
use Illuminate\Database\Seeder;

class MembershipPlanSeeder extends Seeder
{
    public function run(): void
    {
        $plans = [
            [
                'name' => 'رایگان',
                'slug' => MembershipPlan::SLUG_FREE,
                'description' => 'ثبت‌نام و ایجاد پروفایل، مشاهده محتوای رایگان، جستجوی محدود، دسترسی به خلاصه فیلمنامه‌ها',
                'price_toman' => 0,
                'interval' => 'month',
                'sort_order' => 0,
                'features' => [
                    'register_and_profile',
                    'free_content',
                    'search_limited_10_per_day',
                    'script_summary_only',
                ],
            ],
            [
                'name' => 'نقره‌ای',
                'slug' => MembershipPlan::SLUG_SILVER,
                'description' => 'جستجوی نامحدود، ۳۰ صفحه اول فیلمنامه، ۵۰ درخواست همکاری در ماه، حذف تبلیغات، بوکمارک نامحدود',
                'price_toman' => 500_000,
                'interval' => 'month',
                'sort_order' => 1,
                'features' => [
                    'unlimited_search',
                    'script_first_30_pages',
                    'collaboration_requests_50_per_month',
                    'no_ads',
                    'unlimited_bookmarks',
                ],
            ],
            [
                'name' => 'طلایی',
                'slug' => MembershipPlan::SLUG_GOLD,
                'description' => 'تمام مزایای نقره‌ای به‌اضافه تالار نویسندگان، درخواست نامحدود، نمایش در بالای جستجو، گزارش تحلیلی، پشتیبانی اختصاصی',
                'price_toman' => 1_500_000,
                'interval' => 'month',
                'sort_order' => 2,
                'features' => [
                    'all_silver',
                    'writer_hall_full_access',
                    'unlimited_collaboration_requests',
                    'profile_on_top_of_search',
                    'advanced_analytics',
                    'dedicated_support',
                ],
            ],
            [
                'name' => 'پلاتینیوم',
                'slug' => MembershipPlan::SLUG_PLATINUM,
                'description' => 'تمام مزایای طلایی، مشاوره رایگان با متخصصان، دسترسی زودهنگام به ویژگی‌های جدید، بج عضو حرفه‌ای',
                'price_toman' => 15_000_000,
                'interval' => 'year',
                'sort_order' => 3,
                'features' => [
                    'all_gold',
                    'free_expert_consultation',
                    'early_access_features',
                    'pro_member_badge',
                ],
            ],
        ];

        foreach ($plans as $plan) {
            MembershipPlan::updateOrCreate(
                ['slug' => $plan['slug']],
                $plan
            );
        }
    }
}
