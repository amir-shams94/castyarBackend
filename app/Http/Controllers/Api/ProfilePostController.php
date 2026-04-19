<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Profile;
use App\Models\ProfilePost;
use App\Models\ProfilePostComment;
use App\Models\ProfilePostCommentLike;
use App\Models\ProfilePostLike;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

class ProfilePostController extends Controller
{
    /**
     * Latest posts from all crews (for home page).
     * GET /posts
     */
    public function latest(Request $request): JsonResponse
    {
        $query = ProfilePost::query()
            ->posts()
            ->published()
            ->withCount(['likes', 'comments'])
            ->orderByDesc('published_at')
            ->with(['profile.user', 'profile.crewRoles']);
        $perPage = (int) $request->query('per_page', 12);
        $posts = $query->paginate(min($perPage, 24));
        $currentUserId = $request->user()?->id;
        $data = $posts->getCollection()->map(fn (ProfilePost $p) => $this->formatPostForFrontend($p, $p->profile, $currentUserId));
        return response()->json([
            'data' => $data,
            'meta' => [
                'current_page' => $posts->currentPage(),
                'last_page' => $posts->lastPage(),
                'per_page' => $posts->perPage(),
                'total' => $posts->total(),
            ],
        ]);
    }

    /** id می‌تواند user_id یا profile_id باشد. اول user_id چک می‌شود (مطابق URL معمول /crew/{user_id}). */
    private function resolveCrewUserId(string $id): ?int
    {
        $user = \App\Models\User::find($id);
        if ($user !== null) {
            return (int) $user->id;
        }
        $userId = Profile::where('id', $id)->value('user_id');

        return $userId !== null ? (int) $userId : null;
    }

    /**
     * List posts for a crew profile (id = user_id or profile_id).
     * GET /crew/{id}/posts
     */
    public function index(Request $request, string $id): JsonResponse
    {
        $userId = $this->resolveCrewUserId($id);
        if ($userId === null) {
            return response()->json(['message' => 'پروفایل یافت نشد.'], 404);
        }
        $profileIds = Profile::where('user_id', $userId)->pluck('id');
        if ($profileIds->isEmpty()) {
            return response()->json(['message' => 'پروفایل یافت نشد.'], 404);
        }

        $query = ProfilePost::query()
            ->whereIn('profile_id', $profileIds)
            ->posts()
            ->published()
            ->withCount(['likes', 'comments'])
            ->orderByDesc('published_at');
        $perPage = (int) $request->query('per_page', 15);
        $posts = $query->paginate(min($perPage, 50));

        $posts->getCollection()->load(['profile.user', 'profile.crewRoles']);
        $currentUserId = $request->user()?->id;
        $likedPostIds = $currentUserId
            ? ProfilePostLike::whereIn('profile_post_id', $posts->getCollection()->pluck('id'))->where('user_id', $currentUserId)->pluck('profile_post_id')->flip()->keys()->all()
            : [];
        $data = $posts->getCollection()->map(fn (ProfilePost $p) => $this->formatPost($p, $p->profile, $currentUserId, $likedPostIds));

        return response()->json([
            'data' => $data,
            'meta' => [
                'current_page' => $posts->currentPage(),
                'last_page' => $posts->lastPage(),
                'per_page' => $posts->perPage(),
                'total' => $posts->total(),
            ],
        ]);
    }

    /**
     * List stories for a crew profile.
     * GET /crew/{id}/stories
     */
    public function stories(Request $request, string $id): JsonResponse
    {
        $userId = $this->resolveCrewUserId($id);
        if ($userId === null) {
            return response()->json(['message' => 'پروفایل یافت نشد.'], 404);
        }
        $profileIds = Profile::where('user_id', $userId)->pluck('id');
        if ($profileIds->isEmpty()) {
            return response()->json(['message' => 'پروفایل یافت نشد.'], 404);
        }

        $items = ProfilePost::query()
            ->whereIn('profile_id', $profileIds)
            ->stories()
            ->published()
            ->orderByDesc('published_at')
            ->limit(50)
            ->get();
        $items->load(['profile.user']);
        $data = $items->map(fn (ProfilePost $p) => $this->formatStory($p, $p->profile));

        return response()->json(['data' => $data]);
    }

    /**
     * Show single post.
     * GET /crew/{id}/posts/{postId}
     */
    public function show(Request $request, string $id, string $postId): JsonResponse
    {
        $userId = $this->resolveCrewUserId($id);
        if ($userId === null) {
            return response()->json(['message' => 'پروفایل یافت نشد.'], 404);
        }
        $profileIds = Profile::where('user_id', $userId)->pluck('id');
        if ($profileIds->isEmpty()) {
            return response()->json(['message' => 'پروفایل یافت نشد.'], 404);
        }

        $post = ProfilePost::query()
            ->whereIn('profile_id', $profileIds)
            ->posts()
            ->published()
            ->withCount(['likes', 'comments'])
            ->find($postId);
        if (! $post) {
            return response()->json(['message' => 'پست یافت نشد.'], 404);
        }
        $post->load(['profile.user', 'profile.crewRoles']);
        $currentUserId = $request->user()?->id;
        $likedPostIds = $currentUserId && $post->likes()->where('user_id', $currentUserId)->exists() ? [$post->id] : [];
        $formatted = $this->formatPost($post, $post->profile, $currentUserId, $likedPostIds);
        $commentsCollection = $post->comments()->with('user:id,name')->withCount('likes')->orderBy('created_at')->limit(10)->get();
        $formatted['comments'] = $this->formatCommentsForResponse($commentsCollection, $currentUserId);
        return response()->json(['data' => $formatted]);
    }

    /**
     * Create post or story (authenticated user, own profile).
     * POST /profile/posts
     */
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'type' => 'required|in:post,story',
            'title' => 'nullable|string|max:255',
            'caption' => 'nullable|string|max:5000',
            'image' => 'nullable|image|max:10240',
        ]);

        $user = $request->user();
        $profile = $user->profiles()->first();
        if (! $profile) {
            return response()->json(['message' => 'پروفایل یافت نشد. ابتدا پروفایل خود را تکمیل کنید.'], 403);
        }

        $type = $request->input('type', 'post');
        $imagePath = null;
        if ($request->hasFile('image')) {
            $imagePath = $request->file('image')->store('profile-posts', 'public');
        }

        $expiresAt = null;
        if ($type === ProfilePost::TYPE_STORY) {
            $expiresAt = now()->addDay();
        }

        $post = $profile->profilePosts()->create([
            'type' => $type,
            'title' => $request->input('title'),
            'caption' => $request->input('caption'),
            'image_path' => $imagePath,
            'image_disk' => 'public',
            'expires_at' => $expiresAt,
            'is_published' => true,
            'published_at' => now(),
        ]);

        $formatted = $type === ProfilePost::TYPE_STORY
            ? $this->formatStory($post, $profile)
            : $this->formatPost($post, $profile);

        return response()->json(['data' => $formatted], 201);
    }

    /**
     * Toggle like on a post. id می‌تواند user_id یا profile_id باشد.
     * POST /crew/{id}/posts/{postId}/like (auth).
     */
    public function toggleLike(Request $request, string $id, string $postId): JsonResponse
    {
        $user = $request->user();
        $userId = $this->resolveCrewUserId($id);
        if ($userId === null) {
            return response()->json(['message' => 'پروفایل یافت نشد.'], 404);
        }
        $profileIds = Profile::where('user_id', $userId)->pluck('id');
        $post = ProfilePost::query()
            ->whereIn('profile_id', $profileIds)
            ->posts()
            ->published()
            ->find($postId);
        if (! $post) {
            return response()->json(['message' => 'پست یافت نشد.'], 404);
        }
        $like = ProfilePostLike::where('profile_post_id', $post->id)->where('user_id', $user->id)->first();
        if ($like) {
            $like->delete();
            $liked = false;
        } else {
            ProfilePostLike::create(['profile_post_id' => $post->id, 'user_id' => $user->id]);
            $liked = true;
        }
        $likesCount = $post->likes()->count();
        return response()->json(['data' => ['liked' => $liked, 'likes_count' => $likesCount]]);
    }

    /**
     * List comments for a post. id می‌تواند user_id یا profile_id باشد.
     * GET /crew/{id}/posts/{postId}/comments
     */
    public function comments(Request $request, string $id, string $postId): JsonResponse
    {
        $userId = $this->resolveCrewUserId($id);
        if ($userId === null) {
            return response()->json(['message' => 'پروفایل یافت نشد.'], 404);
        }
        $profileIds = Profile::where('user_id', $userId)->pluck('id');
        $post = ProfilePost::query()
            ->whereIn('profile_id', $profileIds)
            ->posts()
            ->published()
            ->find($postId);
        if (! $post) {
            return response()->json(['message' => 'پست یافت نشد.'], 404);
        }
        $perPage = (int) $request->query('per_page', 20);
        $comments = $post->comments()->with('user:id,name')->withCount('likes')->orderBy('created_at')->paginate(min($perPage, 50));
        $currentUserId = $request->user()?->id;
        $data = $this->formatCommentsForResponse($comments->getCollection(), $currentUserId);
        return response()->json([
            'data' => $data,
            'meta' => [
                'current_page' => $comments->currentPage(),
                'last_page' => $comments->lastPage(),
                'per_page' => $comments->perPage(),
                'total' => $comments->total(),
            ],
        ]);
    }

    /**
     * Add comment to a post. id می‌تواند user_id یا profile_id باشد.
     * POST /crew/{id}/posts/{postId}/comments (auth).
     */
    public function storeComment(Request $request, string $id, string $postId): JsonResponse
    {
        $request->validate(['body' => 'required|string|max:2000']);
        $user = $request->user();
        $userId = $this->resolveCrewUserId($id);
        if ($userId === null) {
            return response()->json(['message' => 'پروفایل یافت نشد.'], 404);
        }
        $profileIds = Profile::where('user_id', $userId)->pluck('id');
        $post = ProfilePost::query()
            ->whereIn('profile_id', $profileIds)
            ->posts()
            ->published()
            ->find($postId);
        if (! $post) {
            return response()->json(['message' => 'پست یافت نشد.'], 404);
        }
        $comment = $post->comments()->create([
            'user_id' => $user->id,
            'body' => $request->input('body'),
        ]);
        $comment->load('user:id,name');
        $comment->likes_count = 0;
        $formattedComment = $this->formatSingleComment($comment, $user->id);
        return response()->json(['data' => $formattedComment], 201);
    }

    /**
     * لایک/آنلایک کامنت. برای به‌روزرسانی در لحظه در فرانت، liked و likes_count برگردانده می‌شود.
     * POST /crew/{id}/posts/{postId}/comments/{commentId}/like (auth).
     */
    public function toggleCommentLike(Request $request, string $id, string $postId, string $commentId): JsonResponse
    {
        $user = $request->user();
        $userId = $this->resolveCrewUserId($id);
        if ($userId === null) {
            return response()->json(['message' => 'پروفایل یافت نشد.'], 404);
        }
        $profileIds = Profile::where('user_id', $userId)->pluck('id');
        $post = ProfilePost::query()
            ->whereIn('profile_id', $profileIds)
            ->posts()
            ->published()
            ->find($postId);
        if (! $post) {
            return response()->json(['message' => 'پست یافت نشد.'], 404);
        }
        $comment = $post->comments()->find($commentId);
        if (! $comment) {
            return response()->json(['message' => 'کامنت یافت نشد.'], 404);
        }
        $like = ProfilePostCommentLike::where('profile_post_comment_id', $comment->id)->where('user_id', $user->id)->first();
        if ($like) {
            $like->delete();
            $liked = false;
        } else {
            ProfilePostCommentLike::create(['profile_post_comment_id' => $comment->id, 'user_id' => $user->id]);
            $liked = true;
        }
        $likesCount = $comment->likes()->count();
        return response()->json(['data' => ['liked' => $liked, 'likes_count' => $likesCount]]);
    }

    /** نقش user_id => avatar_url از اولین پروفایل و مدیای آواتار هر کاربر. */
    private function getUserAvatarMap(array $userIds): array
    {
        if (empty($userIds)) {
            return [];
        }
        $profiles = Profile::query()
            ->whereIn('user_id', array_unique($userIds))
            ->with(['media'])
            ->orderBy('id')
            ->get();
        $map = [];
        foreach ($profiles as $profile) {
            if (isset($map[$profile->user_id])) {
                continue;
            }
            $firstMedia = $profile->media->where('type', 'avatar')->first() ?? $profile->media->first();
            $map[$profile->user_id] = $firstMedia && $firstMedia->path
                ? Storage::disk($firstMedia->disk ?? 'public')->url($firstMedia->path)
                : null;
        }
        return $map;
    }

    /** @return array<int, array> */
    private function formatCommentsForResponse(Collection $comments, ?int $currentUserId): array
    {
        if ($comments->isEmpty()) {
            return [];
        }
        $userIds = $comments->pluck('user_id')->unique()->filter()->values()->all();
        $avatarMap = $this->getUserAvatarMap($userIds);
        $likedCommentIds = [];
        if ($currentUserId) {
            $likedCommentIds = ProfilePostCommentLike::whereIn('profile_post_comment_id', $comments->pluck('id'))
                ->where('user_id', $currentUserId)
                ->pluck('profile_post_comment_id')
                ->flip()
                ->keys()
                ->all();
        }
        return $comments->map(fn (ProfilePostComment $c) => $this->formatSingleComment($c, $currentUserId, $avatarMap, $likedCommentIds))->values()->all();
    }

    private function formatSingleComment(
        ProfilePostComment $c,
        ?int $currentUserId,
        ?array $avatarMap = null,
        ?array $likedCommentIds = null
    ): array {
        if ($avatarMap === null) {
            $avatarMap = $this->getUserAvatarMap([$c->user_id]);
        }
        if ($likedCommentIds === null && $currentUserId !== null) {
            $likedCommentIds = $c->likes()->where('user_id', $currentUserId)->exists() ? [$c->id] : [];
        } elseif ($likedCommentIds === null) {
            $likedCommentIds = [];
        }
        $likesCount = $c->likes_count ?? $c->likes()->count();
        $isLiked = $currentUserId && in_array((int) $c->id, $likedCommentIds, true);
        return [
            'id' => $c->id,
            'body' => $c->body,
            'user_id' => $c->user_id,
            'user_name' => $c->user?->name ?? 'کاربر',
            'user_avatar' => $avatarMap[$c->user_id] ?? null,
            'created_at' => $c->created_at?->toIso8601String(),
            'likes_count' => $likesCount,
            'is_liked' => $isLiked,
        ];
    }

    private function formatPost(ProfilePost $p, Profile $profile, ?int $currentUserId = null, array $likedPostIds = []): array
    {
        $user = $profile->user;
        $roles = $profile->crewRoles->pluck('name')->toArray();
        $likesCount = $p->likes_count ?? $p->likes()->count();
        $commentsCount = $p->comments_count ?? $p->comments()->count();
        $isLiked = $currentUserId && (
            in_array((int) $p->id, $likedPostIds, true)
            || (empty($likedPostIds) && $p->likes()->where('user_id', $currentUserId)->exists())
        );
        return [
            'id' => $p->id,
            'type' => 'post',
            'title' => $p->title,
            'caption' => $p->caption,
            'image' => $p->image_path ? Storage::disk($p->image_disk ?? 'public')->url($p->image_path) : null,
            'published_at' => $p->published_at?->toIso8601String(),
            'user_id' => $profile->user_id,
            'user_name' => $user->name ?? $profile->alias ?? 'نامشخص',
            'user_role' => $roles[0] ?? null,
            'user_avatar' => null,
            'to' => '/crew/'.$profile->user_id,
            'user_link' => '/crew/'.$profile->user_id,
            'likes_count' => $likesCount,
            'comments_count' => $commentsCount,
            'is_liked' => $isLiked,
        ];
    }

    /** Same as formatPost but with date/category for frontend home grid. */
    private function formatPostForFrontend(ProfilePost $p, Profile $profile): array
    {
        $base = $this->formatPost($p, $profile);
        $base['date'] = $p->published_at?->diffForHumans();
        $base['category'] = $base['user_role'];
        $base['description'] = $p->caption;
        return $base;
    }

    private function formatStory(ProfilePost $p, Profile $profile): array
    {
        $user = $profile->user;
        return [
            'id' => $p->id,
            'type' => 'story',
            'title' => $p->title ?? $user->name ?? $profile->alias ?? 'استوری',
            'image' => $p->image_path ? Storage::disk($p->image_disk ?? 'public')->url($p->image_path) : null,
            'to' => '/crew/'.$profile->user_id.'/story/'.$p->id,
            'expires_at' => $p->expires_at?->toIso8601String(),
        ];
    }
}
