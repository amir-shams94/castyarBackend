<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class RentalController extends Controller
{
    public function equipment(): JsonResponse
    {
        $data = [
            ['id' => 1, 'name' => 'دوربین سینمایی', 'category' => 'دوربین', 'price_daily' => 500000, 'city' => 'تهران', 'image' => '📷'],
            ['id' => 2, 'name' => 'کیت نور', 'category' => 'نور', 'price_daily' => 300000, 'city' => 'تهران', 'image' => '💡'],
        ];
        return response()->json(compact('data'), 200, [], JSON_UNESCAPED_UNICODE);
    }

    public function locations(): JsonResponse
    {
        $data = [
            ['id' => 1, 'name' => 'سالن تئاتر مرکز', 'type' => 'theater', 'city' => 'تهران', 'price_hourly' => 200000, 'image' => '🏛'],
            ['id' => 2, 'name' => 'لوکیشن ویلا', 'type' => 'filming', 'city' => 'شمال', 'price_daily' => 5000000, 'image' => '🏠'],
        ];
        return response()->json(compact('data'), 200, [], JSON_UNESCAPED_UNICODE);
    }
}
