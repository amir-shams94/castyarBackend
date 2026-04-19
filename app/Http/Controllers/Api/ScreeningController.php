<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class ScreeningController extends Controller
{
    public function index(): JsonResponse
    {
        $data = [
            ['id' => 1, 'title' => 'فیلم نمونه', 'type' => 'feature', 'genre' => 'درام', 'price' => 50000, 'is_free' => false, 'rating' => '۴.۲', 'status' => 'active', 'poster' => '🎬'],
            ['id' => 2, 'title' => 'تئاتر آنلاین', 'type' => 'theater', 'genre' => 'کمدی', 'price' => 0, 'is_free' => true, 'rating' => '۴.۵', 'status' => 'active', 'poster' => '🎭'],
        ];
        return response()->json(compact('data'), 200, [], JSON_UNESCAPED_UNICODE);
    }

    public function show(string $id): JsonResponse
    {
        $data = [
            'id' => (int) $id,
            'title' => 'فیلم نمونه',
            'type' => 'feature',
            'genre' => 'درام',
            'ticket_price' => 50000,
            'price' => 50000,
            'is_free' => false,
            'rating' => '۴.۲',
        ];
        return response()->json($data, 200, [], JSON_UNESCAPED_UNICODE);
    }
}
