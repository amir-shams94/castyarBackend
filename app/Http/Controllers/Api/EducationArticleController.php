<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\EducationArticle;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;

class EducationArticleController extends Controller
{
    public function index(): JsonResponse
    {
        $articles = EducationArticle::query()
            ->where('is_active', true)
            ->orderBy('published_at', 'desc')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $data = $articles->map(fn (EducationArticle $a) => [
            'id' => $a->id,
            'title' => $a->title,
            'slug' => $a->slug,
            'excerpt' => $a->excerpt ?? '',
            'image' => $a->image ?? '',
            'date' => $a->published_at ? Carbon::parse($a->published_at)->locale('fa')->format('Y/m/d') : '',
        ]);

        return response()->json([
            'data' => $data,
            'meta' => ['total' => $data->count()],
        ], 200, [], JSON_UNESCAPED_UNICODE);
    }
}
