<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ClassifiedBannerAd;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ClassifiedBannerAdController extends Controller
{
    /** List banners by size (e.g. sidebar, header). */
    public function index(Request $request): JsonResponse
    {
        $query = ClassifiedBannerAd::query()->where('is_active', true);

        if ($request->filled('size')) {
            $query->where('size', $request->size);
        }
        $query->where(function ($q) {
            $q->whereNull('start_date')->orWhere('start_date', '<=', now());
        });
        $query->where(function ($q) {
            $q->whereNull('end_date')->orWhere('end_date', '>=', now());
        });

        $banners = $query->orderBy('id')->get();

        $data = $banners->map(fn (ClassifiedBannerAd $b) => [
            'id' => $b->id,
            'size' => $b->size,
            'image' => $b->image_path ? (str_starts_with($b->image_path, 'http') ? $b->image_path : asset('storage/' . $b->image_path)) : null,
            'href' => $b->href,
            'alt' => $b->alt,
            'start_date' => $b->start_date?->format('Y/m/d'),
            'end_date' => $b->end_date?->format('Y/m/d'),
            'pricing_model' => $b->pricing_model,
            'placement_auction' => $b->placement_auction,
            'impressions' => $b->impressions,
            'clicks' => $b->clicks,
            'ctr' => $b->ctr ? (float) $b->ctr : null,
        ]);

        return response()->json(['data' => $data], 200, [], JSON_UNESCAPED_UNICODE);
    }

    /** Record click on banner. */
    public function click(string $id): JsonResponse
    {
        $banner = ClassifiedBannerAd::where('is_active', true)->findOrFail($id);
        $banner->increment('clicks');
        if ($banner->impressions) {
            $banner->update(['ctr' => round($banner->clicks / $banner->impressions * 100, 2)]);
        }
        return response()->json(['message' => 'ثبت شد.'], 200, [], JSON_UNESCAPED_UNICODE);
    }
}
