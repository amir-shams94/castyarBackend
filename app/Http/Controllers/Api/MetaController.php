<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ClassifiedCity;
use App\Models\ProfileType;
use App\Services\ProfileFieldFormatter;
use Illuminate\Http\JsonResponse;

class MetaController extends Controller
{
    public function cities(): JsonResponse
    {
        $cities = ClassifiedCity::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->pluck('name');

        return response()->json($cities, 200, [], JSON_UNESCAPED_UNICODE);
    }

    public function profileTypes(): JsonResponse
    {
        $types = ProfileType::where('is_active', true)
            ->with('fields')
            ->orderBy('sort_order')
            ->get(['id', 'name', 'slug', 'description']);

        return response()->json($types->map(fn ($t) => [
            'id' => $t->id,
            'slug' => $t->slug,
            'name' => $t->name,
            'description' => $t->description,
            'fields' => $t->fields->map(fn ($f) => ProfileFieldFormatter::fieldSchema($f))->values()->all(),
        ])->values());
    }
}
