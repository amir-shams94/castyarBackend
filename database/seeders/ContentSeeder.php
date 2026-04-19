<?php

namespace Database\Seeders;

use App\Models\ContentPage;
use App\Models\ContentPost;
use App\Models\HomeSlide;
use App\Models\Menu;
use App\Models\SidebarBlock;
use Illuminate\Database\Seeder;

class ContentSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedHomeSlides();
        $this->seedContentPages();
        $this->seedMenus();
        $this->seedContentPosts();
        $this->seedSidebarBlocks();
    }

    private function seedHomeSlides(): void
    {
        $slides = [
            [
                'title' => 'به کستیار خوش آمدید',
                'description' => 'پلتفرم فیلم، سریال، تجهیزات و همکاری در صنعت سینما',
                'category' => 'سینما',
                'link' => '/crew',
                'sort_order' => 1,
            ],
            [
                'title' => 'تجهیزات حرفه‌ای',
                'description' => 'اجاره دوربین، نور و صدا برای پروژه‌های خود',
                'category' => 'تجهیزات',
                'link' => '/classified',
                'sort_order' => 2,
            ],
            [
                'title' => 'پروژه‌ها و همکاری',
                'description' => 'پیدا کردن عوامل و همکاران برای ساخت فیلم و سریال',
                'category' => 'همکاری',
                'link' => '/projects',
                'sort_order' => 3,
            ],
        ];

        foreach ($slides as $i => $data) {
            HomeSlide::updateOrCreate(
                ['id' => $i + 1],
                array_merge($data, ['is_active' => true])
            );
        }
    }

    private function seedContentPages(): void
    {
        $pages = [
            [
                'title' => 'درباره ما',
                'slug' => 'about-us',
                'body' => "<h2>درباره کستیار</h2><p>کستیار پلتفرمی برای متخصصان صنعت سینما، فیلم و سریال است. اینجا می‌توانید عوامل را پیدا کنید، تجهیزات اجاره کنید و در پروژه‌ها همکاری کنید.</p>",
                'template' => null,
                'sort_order' => 1,
            ],
            [
                'title' => 'تماس با ما',
                'slug' => 'contact',
                'body' => "<h2>تماس با ما</h2><p>برای پشتیبانی و همکاری با ما در تماس باشید.</p>",
                'template' => null,
                'sort_order' => 2,
            ],
        ];

        foreach ($pages as $p) {
            ContentPage::updateOrCreate(
                ['slug' => $p['slug']],
                array_merge($p, ['is_active' => true])
            );
        }
    }

    private function seedMenus(): void
    {
        $headerItems = [
            ['title' => 'عوامل', 'url' => '/crew', 'location' => 'header', 'sort_order' => 1],
            ['title' => 'آگهی‌ها', 'url' => '/classified', 'location' => 'header', 'sort_order' => 2],
            ['title' => 'پروژه‌ها', 'url' => '/projects', 'location' => 'header', 'sort_order' => 3],
            ['title' => 'آموزش', 'url' => '/education', 'location' => 'header', 'sort_order' => 4],
        ];

        foreach ($headerItems as $item) {
            Menu::updateOrCreate(
                [
                    'location' => $item['location'],
                    'title' => $item['title'],
                ],
                array_merge($item, ['is_active' => true])
            );
        }

        $footerItems = [
            ['title' => 'درباره ما', 'url' => '/content/about-us', 'location' => 'footer', 'sort_order' => 1],
            ['title' => 'تماس با ما', 'url' => '/content/contact', 'location' => 'footer', 'sort_order' => 2],
        ];

        foreach ($footerItems as $item) {
            Menu::updateOrCreate(
                [
                    'location' => $item['location'],
                    'title' => $item['title'],
                ],
                array_merge($item, ['is_active' => true])
            );
        }
    }

    private function seedContentPosts(): void
    {
        $now = now();

        $articles = [
            [
                'title' => 'چگونه در صنعت سینما شروع کنیم؟',
                'slug' => 'how-to-start-in-cinema',
                'excerpt' => 'راهنمای اولیه برای ورود به دنیای سینما و تلویزیون.',
                'body' => '<p>ورود به صنعت سینما نیازمند شناخت مسیرها و فرصت‌هاست. در این مقاله با مراحل اولیه آشنا می‌شوید.</p>',
                'type' => 'article',
                'published_at' => $now,
                'sort_order' => 1,
            ],
            [
                'title' => 'اجاره تجهیزات فیلمبرداری؛ نکات مهم',
                'slug' => 'equipment-rental-tips',
                'excerpt' => 'قبل از اجاره دوربین و نور چه چیزهایی را چک کنید.',
                'body' => '<p>انتخاب درست تجهیزات و شرکت اجاره‌دهنده می‌تواند کیفیت پروژه را تحت تأثیر قرار دهد.</p>',
                'type' => 'article',
                'published_at' => $now,
                'sort_order' => 2,
            ],
            [
                'title' => 'همکاری در پروژه‌های سینمایی',
                'slug' => 'collaboration-in-projects',
                'excerpt' => 'چگونه در پروژه‌های فیلم و سریال همکاری پیدا کنیم.',
                'body' => '<p>پلتفرم کستیار امکان اتصال عوامل و پروژه‌سازها را فراهم می‌کند.</p>',
                'type' => 'article',
                'published_at' => $now,
                'sort_order' => 3,
            ],
            [
                'title' => 'پروفایل حرفه‌ای در کستیار',
                'slug' => 'professional-profile-castyar',
                'excerpt' => 'چگونه پروفایل خود را جذاب و کامل کنید.',
                'body' => '<p>یک پروفایل کامل شانس دیده شدن و همکاری را افزایش می‌دهد.</p>',
                'type' => 'article',
                'published_at' => $now,
                'sort_order' => 4,
            ],
        ];

        foreach ($articles as $a) {
            ContentPost::updateOrCreate(
                ['slug' => $a['slug']],
                array_merge($a, ['is_active' => true])
            );
        }

        $news = [
            [
                'title' => 'افتتاح بخش جدید آگهی‌های تجهیزات',
                'slug' => 'new-classified-section',
                'excerpt' => 'بخش اجاره و فروش تجهیزات با فیلترهای بهتر راه‌اندازی شد.',
                'body' => '<p>کاربران اکنون می‌توانند تجهیزات را راحت‌تر جستجو و مقایسه کنند.</p>',
                'type' => 'news',
                'published_at' => $now,
                'sort_order' => 1,
            ],
            [
                'title' => 'همکاری با جشنواره فیلم فجر',
                'slug' => 'fajr-festival-partnership',
                'excerpt' => 'کستیار به عنوان پلتفرم معرفی عوامل با جشنواره همکاری می‌کند.',
                'body' => '<p>این همکاری فرصت‌های بیشتری برای عوامل جوان فراهم می‌کند.</p>',
                'type' => 'news',
                'published_at' => $now,
                'sort_order' => 2,
            ],
            [
                'title' => 'به‌روزرسانی اپلیکیشن موبایل',
                'slug' => 'mobile-app-update',
                'excerpt' => 'نسخه جدید اپ با پشتیبانی از اعلان و چت در دسترس است.',
                'body' => '<p>کاربران می‌توانند از طریق اپ با هم در ارتباط باشند.</p>',
                'type' => 'news',
                'published_at' => $now,
                'sort_order' => 3,
            ],
        ];

        foreach ($news as $n) {
            ContentPost::updateOrCreate(
                ['slug' => $n['slug']],
                array_merge($n, ['is_active' => true])
            );
        }
    }

    private function seedSidebarBlocks(): void
    {
        $blocks = [
            [
                'title' => 'آخرین مقالات',
                'type' => SidebarBlock::TYPE_ARTICLES,
                'context' => SidebarBlock::CONTEXT_CREW_PROFILE,
                'config' => ['limit' => 3],
                'sort_order' => 1,
            ],
            [
                'title' => 'خبرهای جدید',
                'type' => SidebarBlock::TYPE_NEWS,
                'context' => SidebarBlock::CONTEXT_CREW_PROFILE,
                'config' => ['limit' => 3],
                'sort_order' => 2,
            ],
            [
                'title' => 'پست‌های مرتبط',
                'type' => SidebarBlock::TYPE_LINKS,
                'context' => SidebarBlock::CONTEXT_CREW_PROFILE,
                'config' => [
                    'links' => [
                        ['title' => 'عوامل پرطرفدار', 'url' => '/crew'],
                        ['title' => 'پروژه‌های فعال', 'url' => '/projects'],
                        ['title' => 'آگهی‌های جدید', 'url' => '/classified'],
                    ],
                ],
                'sort_order' => 3,
            ],
            [
                'title' => null,
                'type' => SidebarBlock::TYPE_BANNER,
                'context' => SidebarBlock::CONTEXT_CREW_PROFILE,
                'config' => ['href' => '#', 'image' => null],
                'sort_order' => 4,
            ],
        ];

        foreach ($blocks as $b) {
            SidebarBlock::updateOrCreate(
                [
                    'context' => $b['context'],
                    'type' => $b['type'],
                ],
                array_merge($b, ['is_active' => true])
            );
        }
    }
}
