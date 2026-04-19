<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Instructor;
use App\Models\ProfileType;
use Illuminate\Http\JsonResponse;

class InstructorController extends Controller
{
    public function index(): JsonResponse
    {
        $educatorTypeId = ProfileType::where('slug', 'educator')->value('id');
        if (! $educatorTypeId) {
            return response()->json(['data' => [], 'meta' => ['total' => 0]], 200, [], JSON_UNESCAPED_UNICODE);
        }

        $instructors = Instructor::query()
            ->whereNotNull('user_id')
            ->whereHas('user', fn ($q) => $q->whereHas('profiles', fn ($q2) => $q2->where('profile_type_id', $educatorTypeId)))
            ->where('is_active', true)
            ->withCount('courses')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $data = $instructors->map(fn (Instructor $i) => [
            'id' => $i->id,
            'name' => $i->name,
            'slug' => $i->slug,
            'title' => $i->title ?? '',
            'coursesCount' => $i->courses_count ?? 0,
            'avatar' => $i->avatar ?? '',
        ]);

        return response()->json([
            'data' => $data,
            'meta' => ['total' => $data->count()],
        ], 200, [], JSON_UNESCAPED_UNICODE);
    }
}
