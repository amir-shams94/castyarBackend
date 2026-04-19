<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class GroupController extends Controller
{
    public function index(): JsonResponse
    {
        $data = [
            ['id' => 1, 'name' => 'گروه تئاتر شهر', 'type' => 'theater', 'city' => 'تهران', 'members_count' => 8, 'avatar' => '🎭'],
            ['id' => 2, 'name' => 'گروه فیلم کوتاه', 'type' => 'film', 'city' => 'اصفهان', 'members_count' => 12, 'avatar' => '🎬'],
        ];
        return response()->json(compact('data'), 200, [], JSON_UNESCAPED_UNICODE);
    }

    public function show(string $id): JsonResponse
    {
        $data = [
            'id' => (int) $id,
            'name' => 'گروه تئاتر شهر',
            'type' => 'theater',
            'city' => 'تهران',
            'description' => 'معرفی گروه...',
            'members' => [['id' => 1, 'name' => 'علی', 'role' => 'بازیگر'], ['id' => 2, 'name' => 'سارا', 'role' => 'کارگردان']],
        ];
        return response()->json($data, 200, [], JSON_UNESCAPED_UNICODE);
    }
}
