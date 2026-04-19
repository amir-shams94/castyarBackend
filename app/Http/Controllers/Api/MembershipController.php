<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\MembershipPlan;
use App\Services\MembershipService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MembershipController extends Controller
{
    public function plans(): JsonResponse
    {
        $plans = MembershipPlan::where('is_active', true)
            ->orderBy('sort_order')
            ->get(['id', 'name', 'slug', 'description', 'price_toman', 'interval', 'features', 'sort_order']);
        return response()->json($plans);
    }

    public function usage(Request $request): JsonResponse
    {
        $user = $request->user();
        $service = app(MembershipService::class);
        return response()->json($service->usageSummary($user));
    }

    /** ثبت یک جستجو (برای کاربران رایگان محدود به ۱۰ بار در روز). */
    public function recordSearch(Request $request): JsonResponse
    {
        $user = $request->user();
        $service = app(MembershipService::class);
        $result = $service->recordSearch($user);
        return response()->json($result);
    }

    /** درگاه پرداخت و فعال‌سازی اشتراک (نمادین؛ بعداً به درگاه واقعی وصل شود). */
    public function subscribe(Request $request): JsonResponse
    {
        $request->validate([
            'membership_plan_id' => 'required|exists:membership_plans,id',
        ]);
        $plan = MembershipPlan::findOrFail($request->membership_plan_id);
        if ($plan->isFree()) {
            return response()->json(['message' => 'این طرح رایگان است؛ نیازی به پرداخت نیست.'], 422);
        }
        // TODO: اتصال به درگاه پرداخت و پس از تأیید پرداخت، ایجاد/تمدید Subscription
        return response()->json([
            'message' => 'درگاه پرداخت به زودی فعال می‌شود.',
            'plan' => ['id' => $plan->id, 'name' => $plan->name, 'price_toman' => $plan->price_toman, 'interval' => $plan->interval],
        ], 200);
    }
}
