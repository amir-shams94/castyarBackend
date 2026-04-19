<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CrewRole;
use Illuminate\Http\JsonResponse;

class CrewRoleController extends Controller
{
    public function index(): JsonResponse
    {
        $roles = CrewRole::orderBy('sort_order')->orderBy('name')->get(['id', 'name', 'slug']);
        return response()->json($roles);
    }
}
