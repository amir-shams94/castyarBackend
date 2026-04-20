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
            'title'                          => 'required|string|max:255',
            'description'                    => 'nullable|string',
            'classified_category_id'         => 'nullable|exists:classified_categories,id',
            'category'                       => 'nullable|string|max:80',
            'classified_city_id'             => 'nullable|exists:classified_cities,id',
            'city'                           => 'nullable|string|max:80',
            'classified_district_id'         => 'nullable|exists:classified_districts,id',
            'district'                       => 'nullable|string|max:80',
            'classified_equipment_type_id'   => 'nullable|exists:classified_equipment_types,id',
            'equipment_type'                 => 'nullable|string|max:80',
            'area'                           => 'nullable|string|max:120',
            'price'                          => 'nullable|integer|min:0',
            'price_type'                     => 'nullable|in:fixed,negotiable',
            'contact_phone'                  => 'required|string|max:20',
            'chat_option'                    => 'nullable|boolean',
            'listing_duration_days'          => 'nullable|integer|min:7|max:90',
            'project_type'                   => 'nullable|in:film,series,theater,commercial',
            'genre'                          => 'nullable|string|max:80',
            'story_summary'                  => 'nullable|string',
            'images'                         => 'nullable|array|max:10',
            'images.*'                       => 'string|max:500',
            'roles_needed'                   => 'nullable|array|max:20',
            'roles_needed.*.title'           => 'required|string|max:255',
            'roles_needed.*.description'     => 'nullable|string',
            'roles_needed.*.age_range'       => 'nullable|string|max:40',
            'roles_needed.*.gender'          => 'nullable|string|max:40',
            'roles_needed.*.skills'          => 'nullable|array',
            'roles_needed.*.skills.*'        => 'string|max:100',
            'roles_needed.*.proposed_salary' => 'nullable|string|max:120',
        ]);

        // Resolve category FK — required (either ID or slug)
        $categoryId = $this->resolveCategoryId($validated);
        if (! $categoryId) {
            return response()->json([
                'message' => 'دسته‌بندی آگهی الزامی است.',
                'errors'  => ['classified_category_id' => ['دسته‌بندی را انتخاب کنید.']],
            ], 422, [], JSON_UNESCAPED_UNICODE);
        }

        // Resolve city FK — required (either ID or slug)
        $cityId = $this->resolveCityId($validated);
        if (! $cityId) {
            return response()->json([
                'message' => 'شهر الزامی است.',
                'errors'  => ['classified_city_id' => ['شهر را انتخاب کنید.']],
            ], 422, [], JSON_UNESCAPED_UNICODE);
        }

        $districtId    = $this->resolveDistrictId($validated, $cityId);
        $equipmentId   = $this->resolveEquipmentTypeId($validated);
        $durationDays  = (int) ($validated['listing_duration_days'] ?? 30);

        $ad = ClassifiedAd::create([
            'user_id'                      => $request->user()->id,
            'title'                        => $validated['title'],
            'description'                  => $validated['description'] ?? null,
            'classified_category_id'       => $categoryId,
            'classified_city_id'           => $cityId,
            'classified_district_id'       => $districtId,
            'classified_equipment_type_id' => $equipmentId,
            'area'                         => $validated['area'] ?? null,
            'price'                        => $validated['price'] ?? null,
            'price_type'                   => $validated['price_type'] ?? 'fixed',
            'contact_phone'                => $validated['contact_phone'],
            'chat_option'                  => $validated['chat_option'] ?? true,
            'listing_duration_days'        => $durationDays,
            'project_type'                 => $validated['project_type'] ?? null,
            'genre'                        => $validated['genre'] ?? null,
            'story_summary'                => $validated['story_summary'] ?? null,
            'start_date'                   => now(),
            'end_date'                     => now()->addDays($durationDays),
            'is_active'                    => true,
        ]);

        $this->syncImages($ad, $validated['images'] ?? []);
        $this->syncRoles($ad, $validated['roles_needed'] ?? []);

        $ad->load(['images', 'collaborationRoles', 'category', 'cityRelation', 'districtRelation', 'equipmentTypeRelation']);

        return response()->json([
            'message' => 'آگهی با موفقیت ثبت شد.',
            'data'    => $this->formatAd($ad, true),
        ], 201, [], JSON_UNESCAPED_UNICODE);
    }

    /** Update ad (auth, owner). */
    public function update(Request $request, string $id): JsonResponse
    {
        $ad = ClassifiedAd::findOrFail($id);

        if ($ad->user_id !== $request->user()->id) {
            return response()->json(['message' => 'شما مجاز به ویرایش این آگهی نیستید.'], 403, [], JSON_UNESCAPED_UNICODE);
        }

        $validated = $request->validate([
            'title'                          => 'sometimes|required|string|max:255',
            'description'                    => 'nullable|string',
            'classified_category_id'         => 'nullable|exists:classified_categories,id',
            'category'                       => 'nullable|string|max:80',
            'classified_city_id'             => 'nullable|exists:classified_cities,id',
            'city'                           => 'nullable|string|max:80',
            'classified_district_id'         => 'nullable|exists:classified_districts,id',
            'district'                       => 'nullable|string|max:80',
            'classified_equipment_type_id'   => 'nullable|exists:classified_equipment_types,id',
            'equipment_type'                 => 'nullable|string|max:80',
            'area'                           => 'nullable|string|max:120',
            'price'                          => 'nullable|integer|min:0',
            'price_type'                     => 'nullable|in:fixed,negotiable',
            'contact_phone'                  => 'sometimes|required|string|max:20',
            'chat_option'                    => 'nullable|boolean',
            'listing_duration_days'          => 'nullable|integer|min:7|max:90',
            'expired'                        => 'nullable|boolean',
            'project_type'                   => 'nullable|in:film,series,theater,commercial',
            'genre'                          => 'nullable|string|max:80',
            'story_summary'                  => 'nullable|string',
            'images'                         => 'nullable|array|max:10',
            'images.*'                       => 'string|max:500',
            'roles_needed'                   => 'nullable|array|max:20',
            'roles_needed.*.title'           => 'required|string|max:255',
            'roles_needed.*.description'     => 'nullable|string',
            'roles_needed.*.age_range'       => 'nullable|string|max:40',
            'roles_needed.*.gender'          => 'nullable|string|max:40',
            'roles_needed.*.skills'          => 'nullable|array',
            'roles_needed.*.skills.*'        => 'string|max:100',
            'roles_needed.*.proposed_salary' => 'nullable|string|max:120',
        ]);

        // Update simple scalar fields (use array_key_exists so explicit null is applied)
        foreach (['title', 'description', 'area', 'price', 'price_type', 'contact_phone',
                  'chat_option', 'listing_duration_days', 'expired',
                  'project_type', 'genre', 'story_summary'] as $field) {
            if (array_key_exists($field, $validated)) {
                $ad->$field = $validated[$field];
            }
        }

        // Resolve FK relations (only when present in request)
        if (array_key_exists('classified_category_id', $validated) || array_key_exists('category', $validated)) {
            $categoryId = $this->resolveCategoryId($validated);
            if ($categoryId) {
                $ad->classified_category_id = $categoryId;
            }
        }

        if (array_key_exists('classified_city_id', $validated) || array_key_exists('city', $validated)) {
            $cityId = $this->resolveCityId($validated);
            if ($cityId) {
                $ad->classified_city_id = $cityId;
            }
        }

        if (array_key_exists('classified_district_id', $validated) || array_key_exists('district', $validated)) {
            $ad->classified_district_id = $this->resolveDistrictId($validated, $ad->classified_city_id);
        }

        if (array_key_exists('classified_equipment_type_id', $validated) || array_key_exists('equipment_type', $validated)) {
            $ad->classified_equipment_type_id = $this->resolveEquipmentTypeId($validated);
        }

        // Extend end_date when listing_duration_days changes
        if (array_key_exists('listing_duration_days', $validated) && $validated['listing_duration_days']) {
            $base = $ad->start_date ?? now();
            $ad->end_date = $base->copy()->addDays((int) $validated['listing_duration_days']);
        }

        $ad->save();

        // Replace images when the key is present (pass empty array to remove all)
        if (array_key_exists('images', $validated)) {
            $this->syncImages($ad, $validated['images'] ?? []);
        }

        // Replace roles when the key is present (pass empty array to remove all)
        if (array_key_exists('roles_needed', $validated)) {
            $this->syncRoles($ad, $validated['roles_needed'] ?? []);
        }

        $ad->load(['images', 'collaborationRoles', 'category', 'cityRelation', 'districtRelation', 'equipmentTypeRelation']);

        return response()->json([
            'message' => 'آگهی با موفقیت ویرایش شد.',
            'data'    => $this->formatAd($ad, true),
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
        $rawPaths   = $ad->images->pluck('path')->values()->all();
        $firstImage = $rawPaths[0] ?? null;
        $toUrl = fn ($p) => str_starts_with($p, 'http') ? $p : asset('storage/' . $p);

        $item = [
            'id'                   => $ad->id,
            'title'                => $ad->title,
            'description'          => $ad->description,
            'price'                => $ad->price,
            'price_type'           => $ad->price_type,
            'image'                => $firstImage ? $toUrl($firstImage) : null,
            'images'               => array_map($toUrl, $rawPaths),
            'image_paths'          => $rawPaths, // relative paths برای ارسال مجدد هنگام ویرایش
            'location'             => $ad->location,
            'city'                 => $ad->city,
            'district'             => $ad->district,
            'area'                 => $ad->area,
            'posted_at'            => $ad->created_at->diffForHumans(),
            'start_date'           => $ad->start_date?->format('Y/m/d'),
            'end_date'             => $ad->end_date?->format('Y/m/d'),
            'expired'              => $ad->expired,
            'featured'             => $ad->featured,
            'badge'                => $ad->badge,
            'category'             => $ad->ad_type,
            'ad_type'              => $ad->ad_type,
            'equipment_type'       => $ad->equipment_type,
            'contact_phone'        => $ad->contact_phone,
            'chat_option'          => $ad->chat_option,
            'listing_duration_days'=> $ad->listing_duration_days,
            'views'                => $ad->views,
            'clicks'               => $ad->clicks,
            'ctr'                  => $ad->ctr ? (float) $ad->ctr : null,
            'user_id'              => $ad->user_id,
            // FK IDs — برای پر کردن فرم ویرایش
            'classified_category_id'       => $ad->classified_category_id,
            'classified_city_id'           => $ad->classified_city_id,
            'classified_district_id'       => $ad->classified_district_id,
            'classified_equipment_type_id' => $ad->classified_equipment_type_id,
        ];

        if ($full) {
            $item['project_type']   = $ad->project_type;
            $item['genre']          = $ad->genre;
            $item['story_summary']  = $ad->story_summary;
            $item['roles_needed']   = $ad->collaborationRoles->map(fn ($r) => [
                'title'           => $r->title,
                'description'     => $r->description,
                'age_range'       => $r->age_range,
                'gender'          => $r->gender,
                'skills'          => $r->skills ?? [],
                'proposed_salary' => $r->proposed_salary,
            ])->values()->all();
        }

        return $item;
    }

    // ──────────── Private helpers ────────────

    private function resolveCategoryId(array $validated): ?int
    {
        if (! empty($validated['classified_category_id'])) {
            return (int) $validated['classified_category_id'];
        }
        if (! empty($validated['category'])) {
            $cat = $validated['category'];
            return is_numeric($cat)
                ? (int) $cat
                : \App\Models\ClassifiedCategory::where('slug', $cat)->value('id');
        }
        return null;
    }

    private function resolveCityId(array $validated): ?int
    {
        if (! empty($validated['classified_city_id'])) {
            return (int) $validated['classified_city_id'];
        }
        if (! empty($validated['city'])) {
            $c = $validated['city'];
            return is_numeric($c)
                ? (int) $c
                : \App\Models\ClassifiedCity::where('slug', $c)->value('id');
        }
        return null;
    }

    private function resolveDistrictId(array $validated, ?int $cityId): ?int
    {
        if (array_key_exists('classified_district_id', $validated)) {
            return $validated['classified_district_id'] ? (int) $validated['classified_district_id'] : null;
        }
        if (! empty($validated['district'])) {
            $d = $validated['district'];
            return is_numeric($d)
                ? (int) $d
                : \App\Models\ClassifiedDistrict::where('classified_city_id', $cityId)->where('slug', $d)->value('id');
        }
        return null;
    }

    private function resolveEquipmentTypeId(array $validated): ?int
    {
        if (array_key_exists('classified_equipment_type_id', $validated)) {
            return $validated['classified_equipment_type_id'] ? (int) $validated['classified_equipment_type_id'] : null;
        }
        if (! empty($validated['equipment_type'])) {
            $eq = $validated['equipment_type'];
            return is_numeric($eq)
                ? (int) $eq
                : \App\Models\ClassifiedEquipmentType::where('slug', $eq)->value('id');
        }
        return null;
    }

    private function syncImages(ClassifiedAd $ad, array $paths): void
    {
        $ad->images()->delete();
        foreach ($paths as $i => $path) {
            $ad->images()->create(['path' => $path, 'sort_order' => $i]);
        }
    }

    private function syncRoles(ClassifiedAd $ad, array $roles): void
    {
        $ad->collaborationRoles()->delete();
        foreach ($roles as $i => $role) {
            $ad->collaborationRoles()->create([
                'title'           => $role['title'],
                'description'     => $role['description'] ?? null,
                'age_range'       => $role['age_range'] ?? null,
                'gender'          => $role['gender'] ?? null,
                'skills'          => $role['skills'] ?? null,
                'proposed_salary' => $role['proposed_salary'] ?? null,
                'sort_order'      => $i,
            ]);
        }
    }
}
