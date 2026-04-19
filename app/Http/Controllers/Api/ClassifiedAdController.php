<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ClassifiedAd;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ClassifiedAdController extends Controller
{
    /** List ads with filters. */
    public function index(Request $request): JsonResponse
    {
        $query = ClassifiedAd::query()
            ->where('is_active', true)
            ->where('expired', false)
            ->with(['images' => fn ($q) => $q->orderBy('sort_order'), 'category', 'cityRelation', 'districtRelation', 'equipmentTypeRelation']);

        if ($request->filled('category') || $request->filled('ad_type')) {
            $cat = $request->query('category') ?: $request->query('ad_type');
            if (is_numeric($cat)) {
                $query->where('classified_category_id', $cat);
            } else {
                $query->where('ad_type', $cat);
            }
        }
        if ($request->filled('city')) {
            $city = $request->query('city');
            if (is_numeric($city)) {
                $query->where('classified_city_id', $city);
            } else {
                $query->where('city', $city);
            }
        }
        if ($request->filled('district')) {
            $dist = $request->query('district');
            if (is_numeric($dist)) {
                $query->where('classified_district_id', $dist);
            } else {
                $query->where('district', $dist);
            }
        }
        if ($request->filled('price_min') && is_numeric($request->price_min)) {
            $query->where('price', '>=', (int) $request->price_min);
        }
        if ($request->filled('price_max') && is_numeric($request->price_max)) {
            $query->where('price', '<=', (int) $request->price_max);
        }
        if ($request->filled('equipment_type')) {
            $eq = $request->query('equipment_type');
            if (is_numeric($eq)) {
                $query->where('classified_equipment_type_id', $eq);
            } else {
                $query->where('equipment_type', $eq);
            }
        }

        $sortBy = $request->query('sort_by', 'newest');
        if ($sortBy === 'price_asc') {
            $query->orderBy('price', 'asc');
        } elseif ($sortBy === 'price_desc') {
            $query->orderBy('price', 'desc');
        } elseif ($sortBy === 'most_viewed') {
            $query->orderBy('views', 'desc');
        } else {
            $query->orderByDesc('created_at');
        }

        $perPage = min((int) $request->query('per_page', 15), 50);
        $ads = $query->paginate($perPage);

        $data = $ads->getCollection()->map(fn (ClassifiedAd $ad) => $this->formatAd($ad));

        return response()->json([
            'data' => $data,
            'meta' => [
                'current_page' => $ads->currentPage(),
                'last_page' => $ads->lastPage(),
                'per_page' => $ads->perPage(),
                'total' => $ads->total(),
            ],
        ], 200, [], JSON_UNESCAPED_UNICODE);
    }

    /** Show single ad; increment views. */
    public function show(Request $request, string $id): JsonResponse
    {
        $ad = ClassifiedAd::with(['images' => fn ($q) => $q->orderBy('sort_order'), 'collaborationRoles' => fn ($q) => $q->orderBy('sort_order'), 'category', 'cityRelation', 'districtRelation', 'equipmentTypeRelation'])
            ->where('is_active', true)
            ->findOrFail($id);

        $ad->increment('views');
        if ($ad->views && $ad->clicks) {
            $ad->update(['ctr' => round($ad->clicks / $ad->views * 100, 2)]);
        }

        return response()->json($this->formatAd($ad, true), 200, [], JSON_UNESCAPED_UNICODE);
    }

    /** Create ad (auth). */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'category' => 'required', // slug or id
            'city' => 'required', // slug or id
            'area' => 'nullable|string|max:120',
            'district' => 'nullable', // slug or id
            'price' => 'nullable|integer|min:0',
            'price_type' => 'nullable|in:fixed,negotiable',
            'images' => 'nullable|array',
            'images.*' => 'string|max:500',
            'contact_phone' => 'required|string|max:20',
            'chat_option' => 'nullable|boolean',
            'listing_duration_days' => 'nullable|integer|min:7|max:90',
            'project_type' => 'nullable|in:film,series,theater,commercial',
            'genre' => 'nullable|string|max:80',
            'story_summary' => 'nullable|string',
            'roles_needed' => 'nullable|array',
            'roles_needed.*.title' => 'required|string|max:255',
            'roles_needed.*.description' => 'nullable|string',
            'roles_needed.*.age_range' => 'nullable|string|max:40',
            'roles_needed.*.gender' => 'nullable|string|max:40',
            'roles_needed.*.skills' => 'nullable|array',
            'roles_needed.*.skills.*' => 'string|max:100',
            'roles_needed.*.proposed_salary' => 'nullable|string|max:120',
            'classified_category_id' => 'nullable|exists:classified_categories,id',
            'classified_city_id' => 'nullable|exists:classified_cities,id',
            'classified_district_id' => 'nullable|exists:classified_districts,id',
            'classified_equipment_type_id' => 'nullable|exists:classified_equipment_types,id',
        ]);

        $user = $request->user();
        $ad = new ClassifiedAd();
        $ad->user_id = $user?->id;
        $ad->title = $validated['title'];
        $ad->description = $validated['description'] ?? null;
        $ad->classified_category_id = $validated['classified_category_id'] ?? (is_numeric($validated['category'] ?? null) ? (int) $validated['category'] : \App\Models\ClassifiedCategory::where('slug', $validated['category'])->value('id'));
        $ad->classified_city_id = $validated['classified_city_id'] ?? (is_numeric($validated['city'] ?? null) ? (int) $validated['city'] : \App\Models\ClassifiedCity::where('slug', $validated['city'])->value('id'));
        $ad->classified_district_id = $validated['classified_district_id'] ?? null;
        if (empty($ad->classified_district_id) && ! empty($validated['district'])) {
            $ad->classified_district_id = is_numeric($validated['district']) ? (int) $validated['district'] : \App\Models\ClassifiedDistrict::where('classified_city_id', $ad->classified_city_id)->where('slug', $validated['district'])->value('id');
        }
        $ad->classified_equipment_type_id = $validated['classified_equipment_type_id'] ?? null;
        if (empty($ad->classified_equipment_type_id) && ! empty($validated['equipment_type'] ?? null)) {
            $eq = $validated['equipment_type'];
            $ad->classified_equipment_type_id = is_numeric($eq) ? (int) $eq : \App\Models\ClassifiedEquipmentType::where('slug', $eq)->value('id');
        }
        $ad->price = $validated['price'] ?? null;
        $ad->price_type = $validated['price_type'] ?? 'fixed';
        $ad->contact_phone = $validated['contact_phone'];
        $ad->chat_option = $validated['chat_option'] ?? true;
        $ad->listing_duration_days = $validated['listing_duration_days'] ?? 30;
        $ad->project_type = $validated['project_type'] ?? null;
        $ad->genre = $validated['genre'] ?? null;
        $ad->story_summary = $validated['story_summary'] ?? null;
        $ad->area = $validated['area'] ?? null;
        $ad->location = trim(($validated['city'] ?? '') . ' ' . ($validated['area'] ?? ''));
        $ad->start_date = now();
        $ad->end_date = now()->addDays($ad->listing_duration_days);
        $ad->is_active = true;
        $ad->save();

        if (! empty($validated['images'])) {
            foreach ($validated['images'] as $i => $path) {
                $ad->images()->create(['path' => $path, 'sort_order' => $i]);
            }
        }
        if (! empty($validated['roles_needed'])) {
            foreach ($validated['roles_needed'] as $i => $role) {
                $ad->collaborationRoles()->create([
                    'title' => $role['title'],
                    'description' => $role['description'] ?? null,
                    'age_range' => $role['age_range'] ?? null,
                    'gender' => $role['gender'] ?? null,
                    'skills' => $role['skills'] ?? null,
                    'proposed_salary' => $role['proposed_salary'] ?? null,
                    'sort_order' => $i,
                ]);
            }
        }

        return response()->json([
            'message' => 'آگهی با موفقیت ثبت شد.',
            'data' => ['id' => $ad->id, 'title' => $ad->title],
        ], 201, [], JSON_UNESCAPED_UNICODE);
    }

    /** Update ad (auth, owner). */
    public function update(Request $request, string $id): JsonResponse
    {
        $ad = ClassifiedAd::findOrFail($id);
        $user = $request->user();
        if ($ad->user_id && $ad->user_id !== $user?->id) {
            return response()->json(['message' => 'شما مجاز به ویرایش این آگهی نیستید.'], 403, [], JSON_UNESCAPED_UNICODE);
        }

        $validated = $request->validate([
            'title' => 'sometimes|string|max:255',
            'description' => 'nullable|string',
            'category' => 'sometimes|in:equipment_rental,location_listing,collaboration,job_listing,other',
            'city' => 'sometimes|string|max:60',
            'area' => 'nullable|string|max:120',
            'district' => 'nullable|string|max:60',
            'price' => 'nullable|integer|min:0',
            'price_type' => 'nullable|in:fixed,negotiable',
            'contact_phone' => 'nullable|string|max:20',
            'chat_option' => 'nullable|boolean',
            'listing_duration_days' => 'nullable|integer|min:7|max:90',
            'expired' => 'nullable|boolean',
            'project_type' => 'nullable|in:film,series,theater,commercial',
            'genre' => 'nullable|string|max:80',
            'story_summary' => 'nullable|string',
        ]);

        $ad->fill(array_filter($validated, fn ($v) => $v !== null));
        if (isset($validated['category'])) {
            $ad->ad_type = $validated['category'];
        }
        $ad->save();

        return response()->json([
            'message' => 'آگهی به‌روزرسانی شد.',
            'data' => ['id' => $ad->id],
        ], 200, [], JSON_UNESCAPED_UNICODE);
    }

    /** Delete ad (auth, owner). */
    public function destroy(Request $request, string $id): JsonResponse
    {
        $ad = ClassifiedAd::findOrFail($id);
        $user = $request->user();
        if ($ad->user_id && $ad->user_id !== $user?->id) {
            return response()->json(['message' => 'شما مجاز به حذف این آگهی نیستید.'], 403, [], JSON_UNESCAPED_UNICODE);
        }
        $ad->delete();
        return response()->json(['message' => 'آگهی حذف شد.'], 200, [], JSON_UNESCAPED_UNICODE);
    }

    /** Increment click (e.g. when user clicks contact or link). */
    public function click(Request $request, string $id): JsonResponse
    {
        $ad = ClassifiedAd::where('is_active', true)->findOrFail($id);
        $ad->increment('clicks');
        if ($ad->views) {
            $ad->update(['ctr' => round($ad->clicks / $ad->views * 100, 2)]);
        }
        return response()->json(['message' => 'ثبت شد.'], 200, [], JSON_UNESCAPED_UNICODE);
    }

    /** My ads (auth). */
    public function my(Request $request): JsonResponse
    {
        $user = $request->user();
        $ads = ClassifiedAd::where('user_id', $user->id)
            ->with(['images' => fn ($q) => $q->orderBy('sort_order')])
            ->orderByDesc('created_at')
            ->get();
        $data = $ads->map(fn (ClassifiedAd $ad) => $this->formatAd($ad));
        return response()->json(['data' => $data], 200, [], JSON_UNESCAPED_UNICODE);
    }

    /** Meta: categories and cities for filters. */
    public function meta(): JsonResponse
    {
        $categories = \App\Models\ClassifiedCategory::where('is_active', true)->orderBy('sort_order')->get(['id', 'name', 'slug']);
        $cities = \App\Models\ClassifiedCity::where('is_active', true)->with(['districts' => fn ($q) => $q->where('is_active', true)->orderBy('sort_order')])->orderBy('sort_order')->get(['id', 'name', 'slug']);
        $equipmentTypes = \App\Models\ClassifiedEquipmentType::where('is_active', true)->orderBy('sort_order')->get(['id', 'name', 'slug']);
        $sortOptions = [
            ['value' => 'newest', 'label' => 'جدیدترین'],
            ['value' => 'price_asc', 'label' => 'ارزان‌ترین'],
            ['value' => 'price_desc', 'label' => 'گران‌ترین'],
            ['value' => 'most_viewed', 'label' => 'پربازدیدترین'],
        ];
        return response()->json([
            'categories' => $categories->map(fn ($c) => ['id' => $c->id, 'name' => $c->name, 'slug' => $c->slug]),
            'cities' => $cities->map(fn ($c) => [
                'id' => $c->id,
                'name' => $c->name,
                'slug' => $c->slug,
                'districts' => $c->districts->map(fn ($d) => ['id' => $d->id, 'name' => $d->name, 'slug' => $d->slug])->values()->all(),
            ])->values()->all(),
            'equipment_types' => $equipmentTypes->map(fn ($e) => ['id' => $e->id, 'name' => $e->name, 'slug' => $e->slug])->values()->all(),
            'sort_options' => $sortOptions,
        ], 200, [], JSON_UNESCAPED_UNICODE);
    }

    /** Upload image for ad (auth). Returns path to use in images[]. */
    public function uploadImage(Request $request): JsonResponse
    {
        $request->validate(['image' => 'required|image|max:5120']);
        $file = $request->file('image');
        $path = $file->store('classified-ads', 'public');
        return response()->json(['path' => $path], 201, [], JSON_UNESCAPED_UNICODE);
    }

    /** List active categories. */
    public function categories(): JsonResponse
    {
        $categories = \App\Models\ClassifiedCategory::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get(['id', 'name', 'slug']);

        return response()->json([
            'data' => $categories->map(fn ($c) => [
                'id' => $c->id,
                'name' => $c->name,
                'slug' => $c->slug,
            ])->values(),
        ], 200, [], JSON_UNESCAPED_UNICODE);
    }

    /** List active cities with their districts. */
    public function cities(): JsonResponse
    {
        $cities = \App\Models\ClassifiedCity::query()
            ->where('is_active', true)
            ->with(['districts' => fn ($q) => $q->where('is_active', true)->orderBy('sort_order')->orderBy('id')])
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get(['id', 'name', 'slug']);

        return response()->json([
            'data' => $cities->map(fn ($c) => [
                'id' => $c->id,
                'name' => $c->name,
                'slug' => $c->slug,
                'districts' => $c->districts->map(fn ($d) => [
                    'id' => $d->id,
                    'name' => $d->name,
                    'slug' => $d->slug,
                ])->values()->all(),
            ])->values(),
        ], 200, [], JSON_UNESCAPED_UNICODE);
    }

    /** List active equipment types. */
    public function equipmentTypes(): JsonResponse
    {
        $types = \App\Models\ClassifiedEquipmentType::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get(['id', 'name', 'slug']);

        return response()->json([
            'data' => $types->map(fn ($t) => [
                'id' => $t->id,
                'name' => $t->name,
                'slug' => $t->slug,
            ])->values(),
        ], 200, [], JSON_UNESCAPED_UNICODE);
    }

    private function formatAd(ClassifiedAd $ad, bool $full = false): array
    {
        $images = $ad->images->pluck('path')->values()->all();
        $firstImage = $images[0] ?? null;

        $item = [
            'id' => $ad->id,
            'title' => $ad->title,
            'description' => $ad->description,
            'price' => $ad->price,
            'price_type' => $ad->price_type,
            'priceType' => $ad->price_type,
            'image' => $firstImage ? (str_starts_with($firstImage, 'http') ? $firstImage : asset('storage/' . $firstImage)) : null,
            'images' => array_map(fn ($p) => str_starts_with($p, 'http') ? $p : asset('storage/' . $p), $images),
            'location' => $ad->location,
            'city' => $ad->city,
            'district' => $ad->district,
            'area' => $ad->area,
            'posted_at' => $ad->created_at->diffForHumans(),
            'postedAt' => $ad->created_at->diffForHumans(),
            'start_date' => $ad->start_date?->format('Y/m/d'),
            'startDate' => $ad->start_date?->format('Y/m/d'),
            'end_date' => $ad->end_date?->format('Y/m/d'),
            'endDate' => $ad->end_date?->format('Y/m/d'),
            'expired' => $ad->expired,
            'featured' => $ad->featured,
            'badge' => $ad->badge,
            'category' => $ad->ad_type,
            'ad_type' => $ad->ad_type,
            'equipment_type' => $ad->equipment_type,
            'equipmentType' => $ad->equipment_type,
            'contact_phone' => $ad->contact_phone,
            'contactPhone' => $ad->contact_phone,
            'chat_option' => $ad->chat_option,
            'chatOption' => $ad->chat_option,
            'listing_duration_days' => $ad->listing_duration_days,
            'listingDurationDays' => $ad->listing_duration_days,
            'views' => $ad->views,
            'clicks' => $ad->clicks,
            'ctr' => $ad->ctr ? (float) $ad->ctr : null,
            'user_id' => $ad->user_id,
        ];

        if ($full) {
            $item['project_type'] = $ad->project_type;
            $item['genre'] = $ad->genre;
            $item['story_summary'] = $ad->story_summary;
            $item['roles_needed'] = $ad->collaborationRoles->map(fn ($r) => [
                'title' => $r->title,
                'description' => $r->description,
                'age_range' => $r->age_range,
                'gender' => $r->gender,
                'skills' => $r->skills ?? [],
                'proposed_salary' => $r->proposed_salary,
            ])->values()->all();
        }

        return $item;
    }
}
