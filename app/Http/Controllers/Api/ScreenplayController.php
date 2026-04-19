<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Screenplay;
use App\Models\ScreenplayAdaptationRequest;
use App\Models\ScreenplayPriceOffer;
use App\Models\ScreenplayPurchase;
use App\Services\ScreenplayService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ScreenplayController extends Controller
{
    public function __construct(
        protected ScreenplayService $screenplayService
    ) {}

    /** List screenplays with filters (genre, type, status, price_type). */
    public function index(Request $request): JsonResponse
    {
        $query = Screenplay::query()
            ->where('is_active', true)
            ->with(['profile.user:id,name', 'genre:id,name,slug', 'type:id,name,slug', 'status:id,name,slug', 'priceType:id,name,slug']);

        if ($request->filled('genre_id')) {
            $query->where('screenplay_genre_id', $request->genre_id);
        }
        if ($request->filled('type_id')) {
            $query->where('screenplay_type_id', $request->type_id);
        }
        if ($request->filled('status_id')) {
            $query->where('screenplay_status_id', $request->status_id);
        }
        if ($request->filled('price_type_id')) {
            $query->where('screenplay_price_type_id', $request->price_type_id);
        }
        if ($request->filled('profile_id')) {
            $query->where('profile_id', $request->profile_id);
        }

        $perPage = min((int) $request->query('per_page', 15), 50);
        $screenplays = $query->orderByDesc('created_at')->paginate($perPage);

        $user = $request->user();
        $isVip = $user ? $this->screenplayService->userHasVipAccess($user) : false;

        $data = $screenplays->getCollection()->map(function (Screenplay $s) use ($user, $isVip) {
            $item = [
                'id' => $s->id,
                'title' => $s->title,
                'slug' => $s->slug,
                'summary' => $s->summary ?? '',
                'genre' => $s->genre ? ['id' => $s->genre->id, 'name' => $s->genre->name, 'slug' => $s->genre->slug] : null,
                'type' => $s->type ? ['id' => $s->type->id, 'name' => $s->type->name, 'slug' => $s->type->slug] : null,
                'status' => $s->status ? ['id' => $s->status->id, 'name' => $s->status->name, 'slug' => $s->status->slug] : null,
                'price_type' => $s->priceType ? ['id' => $s->priceType->id, 'name' => $s->priceType->name, 'slug' => $s->priceType->slug] : null,
                'price_amount' => $s->price_amount,
                'author' => $s->profile && $s->profile->user
                    ? ['id' => $s->profile->user->id, 'name' => $s->profile->user->name]
                    : null,
            ];
            $item['access_level'] = $this->accessLevel($s, $user, $isVip);
            return $item;
        });

        return response()->json([
            'data' => $data,
            'meta' => [
                'current_page' => $screenplays->currentPage(),
                'last_page' => $screenplays->lastPage(),
                'per_page' => $screenplays->perPage(),
                'total' => $screenplays->total(),
            ],
        ], 200, [], JSON_UNESCAPED_UNICODE);
    }

    /** Show single screenplay; body/excerpts according to access. */
    public function show(Request $request, string $id): JsonResponse
    {
        $screenplay = Screenplay::with(['profile.user:id,name', 'genre', 'type', 'status', 'priceType'])
            ->where('is_active', true)
            ->findOrFail($id);

        $user = $request->user();
        $isVip = $user ? $this->screenplayService->userHasVipAccess($user) : false;
        $isOwner = $user && $screenplay->profile && $screenplay->profile->user_id === $user->id;
        $hasPurchased = $user ? $this->screenplayService->userHasPurchasedScreenplay($user, (int) $screenplay->id) : false;

        $level = $this->accessLevel($screenplay, $user, $isVip);
        if ($hasPurchased) {
            $level = 'buyer';
        }
        if ($isOwner) {
            $level = 'owner';
        }

        $payload = [
            'id' => $screenplay->id,
            'title' => $screenplay->title,
            'slug' => $screenplay->slug,
            'summary' => $screenplay->summary ?? '',
            'genre' => $screenplay->genre ? ['id' => $screenplay->genre->id, 'name' => $screenplay->genre->name, 'slug' => $screenplay->genre->slug] : null,
            'type' => $screenplay->type ? ['id' => $screenplay->type->id, 'name' => $screenplay->type->name, 'slug' => $screenplay->type->slug] : null,
            'status' => $screenplay->status ? ['id' => $screenplay->status->id, 'name' => $screenplay->status->name, 'slug' => $screenplay->status->slug] : null,
            'price_type' => $screenplay->priceType ? ['id' => $screenplay->priceType->id, 'name' => $screenplay->priceType->name, 'slug' => $screenplay->priceType->slug] : null,
            'price_amount' => $screenplay->price_amount,
            'author' => $screenplay->profile && $screenplay->profile->user
                ? ['id' => $screenplay->profile->user->id, 'name' => $screenplay->profile->user->name]
                : null,
            'access_level' => $level,
        ];

        $payload['excerpt_public'] = $screenplay->excerpt_public ?? '';
        if (in_array($level, ['vip', 'buyer', 'owner'], true)) {
            $payload['excerpt_vip'] = $screenplay->excerpt_vip ?? '';
        }
        if (in_array($level, ['buyer', 'owner'], true)) {
            $payload['body'] = $screenplay->body ?? '';
        }

        return response()->json($payload, 200, [], JSON_UNESCAPED_UNICODE);
    }

    /** Create screenplay (auth + can_use_screenplay). */
    public function store(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $this->screenplayService->userCanUseScreenplay($user)) {
            return response()->json(['message' => 'نوع پروفایل شما به بخش فیلمنامه دسترسی ندارد.'], 403, [], JSON_UNESCAPED_UNICODE);
        }

        $profile = $user->profile ?? $user->profiles()->first();
        if (! $profile) {
            return response()->json(['message' => 'لطفاً ابتدا پروفایل خود را تکمیل کنید.'], 422, [], JSON_UNESCAPED_UNICODE);
        }

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'slug' => 'nullable|string|max:120|unique:screenplays,slug|regex:/^[a-z0-9\-]+$/',
            'summary' => 'nullable|string',
            'excerpt_public' => 'nullable|string',
            'excerpt_vip' => 'nullable|string',
            'body' => 'nullable|string',
            'screenplay_genre_id' => 'nullable|exists:screenplay_genres,id',
            'screenplay_type_id' => 'nullable|exists:screenplay_types,id',
            'screenplay_status_id' => 'nullable|exists:screenplay_statuses,id',
            'screenplay_price_type_id' => 'nullable|exists:screenplay_price_types,id',
            'price_amount' => 'nullable|integer|min:0',
            'is_active' => 'nullable|boolean',
        ]);

        $validated['profile_id'] = $profile->id;
        if (empty($validated['slug'])) {
            $validated['slug'] = Str::slug($validated['title']) . '-' . substr(uniqid(), -5);
        }
        $validated['is_active'] = $validated['is_active'] ?? true;

        $screenplay = Screenplay::create($validated);

        return response()->json([
            'message' => 'فیلمنامه با موفقیت ثبت شد.',
            'data' => ['id' => $screenplay->id, 'slug' => $screenplay->slug, 'title' => $screenplay->title],
        ], 201, [], JSON_UNESCAPED_UNICODE);
    }

    /** Update screenplay (auth + owner). */
    public function update(Request $request, string $id): JsonResponse
    {
        $screenplay = Screenplay::findOrFail($id);
        $user = $request->user();
        if (! $screenplay->profile || $screenplay->profile->user_id !== $user->id) {
            return response()->json(['message' => 'شما مجاز به ویرایش این فیلمنامه نیستید.'], 403, [], JSON_UNESCAPED_UNICODE);
        }

        $validated = $request->validate([
            'title' => 'sometimes|string|max:255',
            'slug' => 'nullable|string|max:120|unique:screenplays,slug,' . $id . '|regex:/^[a-z0-9\-]+$/',
            'summary' => 'nullable|string',
            'excerpt_public' => 'nullable|string',
            'excerpt_vip' => 'nullable|string',
            'body' => 'nullable|string',
            'screenplay_genre_id' => 'nullable|exists:screenplay_genres,id',
            'screenplay_type_id' => 'nullable|exists:screenplay_types,id',
            'screenplay_status_id' => 'nullable|exists:screenplay_statuses,id',
            'screenplay_price_type_id' => 'nullable|exists:screenplay_price_types,id',
            'price_amount' => 'nullable|integer|min:0',
            'is_active' => 'nullable|boolean',
        ]);

        $screenplay->update($validated);

        return response()->json([
            'message' => 'فیلمنامه به‌روزرسانی شد.',
            'data' => ['id' => $screenplay->id, 'slug' => $screenplay->slug],
        ], 200, [], JSON_UNESCAPED_UNICODE);
    }

    /** Delete screenplay (auth + owner). */
    public function destroy(Request $request, string $id): JsonResponse
    {
        $screenplay = Screenplay::findOrFail($id);
        $user = $request->user();
        if (! $screenplay->profile || $screenplay->profile->user_id !== $user->id) {
            return response()->json(['message' => 'شما مجاز به حذف این فیلمنامه نیستید.'], 403, [], JSON_UNESCAPED_UNICODE);
        }
        $screenplay->delete();
        return response()->json(['message' => 'فیلمنامه حذف شد.'], 200, [], JSON_UNESCAPED_UNICODE);
    }

    /** My screenplays (auth). */
    public function my(Request $request): JsonResponse
    {
        $user = $request->user();
        $profileIds = $user->profiles()->pluck('id');
        $screenplays = Screenplay::whereIn('profile_id', $profileIds)
            ->with(['genre:id,name,slug', 'type:id,name,slug', 'status:id,name,slug', 'priceType:id,name,slug'])
            ->orderByDesc('created_at')
            ->get();

        $data = $screenplays->map(fn (Screenplay $s) => [
            'id' => $s->id,
            'title' => $s->title,
            'slug' => $s->slug,
            'summary' => $s->summary ?? '',
            'genre' => $s->genre ? ['id' => $s->genre->id, 'name' => $s->genre->name] : null,
            'type' => $s->type ? ['id' => $s->type->id, 'name' => $s->type->name] : null,
            'status' => $s->status ? ['id' => $s->status->id, 'name' => $s->status->name] : null,
            'price_type' => $s->priceType ? ['id' => $s->priceType->id, 'name' => $s->priceType->name] : null,
            'price_amount' => $s->price_amount,
            'is_active' => $s->is_active,
            'created_at' => $s->created_at->toIso8601String(),
        ]);

        return response()->json(['data' => $data], 200, [], JSON_UNESCAPED_UNICODE);
    }

    /** Request adaptation rights (auth). */
    public function adaptationRequest(Request $request, string $id): JsonResponse
    {
        $screenplay = Screenplay::where('is_active', true)->findOrFail($id);
        $user = $request->user();

        $exists = ScreenplayAdaptationRequest::where('screenplay_id', $screenplay->id)->where('user_id', $user->id)->exists();
        if ($exists) {
            return response()->json(['message' => 'شما قبلاً درخواست خرید حق اقتباس این فیلمنامه را ثبت کرده‌اید.'], 422, [], JSON_UNESCAPED_UNICODE);
        }

        $validated = $request->validate(['message' => 'nullable|string|max:2000']);

        ScreenplayAdaptationRequest::create([
            'screenplay_id' => $screenplay->id,
            'user_id' => $user->id,
            'message' => $validated['message'] ?? null,
            'status' => ScreenplayAdaptationRequest::STATUS_PENDING,
        ]);

        return response()->json(['message' => 'درخواست خرید حق اقتباس ثبت شد.'], 201, [], JSON_UNESCAPED_UNICODE);
    }

    /** Submit price offer (auth). */
    public function priceOffer(Request $request, string $id): JsonResponse
    {
        $screenplay = Screenplay::where('is_active', true)->findOrFail($id);
        $user = $request->user();

        $validated = $request->validate([
            'amount' => 'required|integer|min:0',
            'message' => 'nullable|string|max:2000',
        ]);

        ScreenplayPriceOffer::create([
            'screenplay_id' => $screenplay->id,
            'user_id' => $user->id,
            'amount' => $validated['amount'],
            'message' => $validated['message'] ?? null,
            'status' => 'pending',
        ]);

        return response()->json(['message' => 'پیشنهاد قیمت ثبت شد.'], 201, [], JSON_UNESCAPED_UNICODE);
    }

    /** Meta: genres, types, statuses, price_types for filters. */
    public function meta(): JsonResponse
    {
        $genres = \App\Models\ScreenplayGenre::where('is_active', true)->orderBy('sort_order')->get(['id', 'name', 'slug']);
        $types = \App\Models\ScreenplayType::where('is_active', true)->orderBy('sort_order')->get(['id', 'name', 'slug']);
        $statuses = \App\Models\ScreenplayStatus::where('is_active', true)->orderBy('sort_order')->get(['id', 'name', 'slug']);
        $priceTypes = \App\Models\ScreenplayPriceType::where('is_active', true)->orderBy('sort_order')->get(['id', 'name', 'slug']);

        return response()->json([
            'genres' => $genres,
            'types' => $types,
            'statuses' => $statuses,
            'price_types' => $priceTypes,
        ], 200, [], JSON_UNESCAPED_UNICODE);
    }

    private function accessLevel(?Screenplay $s, $user, bool $isVip): string
    {
        if (! $s) {
            return 'public';
        }
        if ($user && ScreenplayPurchase::where('screenplay_id', $s->id)->where('user_id', $user->id)->exists()) {
            return 'buyer';
        }
        if ($isVip) {
            return 'vip';
        }
        return 'public';
    }
}
