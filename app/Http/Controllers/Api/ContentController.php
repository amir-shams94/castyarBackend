<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ContentPage;
use App\Models\ContentPost;
use App\Models\HomeSlide;
use App\Models\Menu;
use App\Models\SidebarBlock;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ContentController extends Controller
{
    /** اسلایدهای صفحه اصلی برای FeaturedSlider */
    public function slides(): JsonResponse
    {
        $slides = HomeSlide::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $data = $slides->map(fn (HomeSlide $s) => [
            'id' => $s->id,
            'title' => $s->title,
            'description' => $s->description,
            'category' => $s->category,
            'image' => $s->image ? asset('storage/' . $s->image) : null,
            'to' => $s->link ?: null,
        ]);

        return response()->json(['data' => $data], 200, [], JSON_UNESCAPED_UNICODE);
    }

    /** لیست همه صفحات فعال */
    public function pages(): JsonResponse
    {
        $pages = ContentPage::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get(['id', 'title', 'slug', 'template']);

        return response()->json([
            'data' => $pages->map(fn (ContentPage $p) => [
                'id' => $p->id,
                'title' => $p->title,
                'slug' => $p->slug,
                'template' => $p->template,
            ])->values(),
        ], 200, [], JSON_UNESCAPED_UNICODE);
    }

    /** صفحات داینامیک (بر اساس slug) */
    public function page(string $slug): JsonResponse
    {
        $page = ContentPage::query()
            ->where('is_active', true)
            ->where('slug', $slug)
            ->first();

        if (! $page) {
            return response()->json(['message' => 'صفحه یافت نشد'], 404, [], JSON_UNESCAPED_UNICODE);
        }

        return response()->json([
            'id' => $page->id,
            'title' => $page->title,
            'slug' => $page->slug,
            'body' => $page->body,
            'template' => $page->template,
        ], 200, [], JSON_UNESCAPED_UNICODE);
    }

    /** منوها بر اساس location (header, footer, sidebar) */
    public function menus(Request $request): JsonResponse
    {
        $location = $request->get('location', 'header');

        $items = Menu::query()
            ->where('is_active', true)
            ->where('location', $location)
            ->whereNull('parent_id')
            ->with('children')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $data = $items->map(function (Menu $m) {
            $node = [
                'id' => $m->id,
                'title' => $m->title,
                'url' => $m->url,
                'icon' => $m->icon,
                'open_in_new_tab' => $m->open_in_new_tab,
                'children' => $m->children->map(fn (Menu $c) => [
                    'id' => $c->id,
                    'title' => $c->title,
                    'url' => $c->url,
                    'icon' => $c->icon,
                    'open_in_new_tab' => $c->open_in_new_tab,
                ])->values()->all(),
            ];
            return $node;
        });

        return response()->json(['data' => $data], 200, [], JSON_UNESCAPED_UNICODE);
    }

    /** لیست اخبار یا مقالات (نوع: article | news) */
    public function posts(Request $request): JsonResponse
    {
        $type = $request->get('type', 'article');
        $limit = (int) $request->get('limit', 10);

        $posts = ContentPost::query()
            ->where('is_active', true)
            ->where('type', $type)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now())
            ->orderBy('published_at', 'desc')
            ->orderBy('sort_order')
            ->limit($limit)
            ->get();

        $data = $posts->map(fn (ContentPost $p) => [
            'id' => $p->id,
            'title' => $p->title,
            'slug' => $p->slug,
            'excerpt' => $p->excerpt,
            'image' => $p->image ? asset('storage/' . $p->image) : null,
            'published_at' => $p->published_at?->format('Y-m-d H:i'),
            'link' => '/content/' . $p->slug,
        ]);

        return response()->json(['data' => $data], 200, [], JSON_UNESCAPED_UNICODE);
    }

    /** یک خبر/مقاله با اسلاگ */
    public function post(string $slug): JsonResponse
    {
        $post = ContentPost::query()
            ->where('is_active', true)
            ->where('slug', $slug)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now())
            ->first();

        if (! $post) {
            return response()->json(['message' => 'مطلب یافت نشد'], 404, [], JSON_UNESCAPED_UNICODE);
        }

        return response()->json([
            'id' => $post->id,
            'title' => $post->title,
            'slug' => $post->slug,
            'excerpt' => $post->excerpt,
            'body' => $post->body,
            'image' => $post->image ? asset('storage/' . $post->image) : null,
            'type' => $post->type,
            'published_at' => $post->published_at?->format('Y-m-d H:i'),
        ], 200, [], JSON_UNESCAPED_UNICODE);
    }

    /** بلوک‌های سایدبار برای یک کانتکست (مثلا crew_profile) */
    public function sidebarBlocks(Request $request): JsonResponse
    {
        $context = $request->get('context', 'crew_profile');

        $blocks = SidebarBlock::query()
            ->where('is_active', true)
            ->where('context', $context)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $data = $blocks->map(function (SidebarBlock $b) {
            $out = [
                'id' => $b->id,
                'title' => $b->title,
                'type' => $b->type,
                'config' => $b->config ?? [],
            ];

            if ($b->type === SidebarBlock::TYPE_ARTICLES) {
                $limit = (int) ($b->config['limit'] ?? 3);
                $out['items'] = ContentPost::query()
                    ->where('is_active', true)
                    ->where('type', 'article')
                    ->whereNotNull('published_at')
                    ->where('published_at', '<=', now())
                    ->orderBy('published_at', 'desc')
                    ->limit($limit)
                    ->get()
                    ->map(fn (ContentPost $p) => [
                        'id' => $p->id,
                        'title' => $p->title,
                        'link' => '/content/' . $p->slug,
                    ])
                    ->values()
                    ->all();
            } elseif ($b->type === SidebarBlock::TYPE_NEWS) {
                $limit = (int) ($b->config['limit'] ?? 3);
                $out['items'] = ContentPost::query()
                    ->where('is_active', true)
                    ->where('type', 'news')
                    ->whereNotNull('published_at')
                    ->where('published_at', '<=', now())
                    ->orderBy('published_at', 'desc')
                    ->limit($limit)
                    ->get()
                    ->map(fn (ContentPost $p) => [
                        'id' => $p->id,
                        'title' => $p->title,
                        'image' => $p->image ? asset('storage/' . $p->image) : null,
                        'link' => '/content/' . $p->slug,
                    ])
                    ->values()
                    ->all();
            } elseif ($b->type === SidebarBlock::TYPE_LINKS) {
                $out['items'] = $b->config['links'] ?? [];
            } elseif ($b->type === SidebarBlock::TYPE_BANNER) {
                $out['image'] = isset($b->config['image']) ? asset('storage/' . $b->config['image']) : null;
                $out['href'] = $b->config['href'] ?? null;
            }

            return $out;
        });

        return response()->json(['data' => $data], 200, [], JSON_UNESCAPED_UNICODE);
    }
}
