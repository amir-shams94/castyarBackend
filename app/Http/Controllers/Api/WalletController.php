<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WalletController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $user = $request->user();
        if (!$user) {
            return response()->json(['message' => 'لطفاً وارد شوید.'], 401, [], JSON_UNESCAPED_UNICODE);
        }

        $wallet = Wallet::firstOrCreate(
            ['user_id' => $user->id],
            ['balance' => 0]
        );

        $transactions = WalletTransaction::where('user_id', $user->id)
            ->latest()
            ->take(50)
            ->get()
            ->map(fn ($t) => [
                'id' => $t->id,
                'type' => $t->type,
                'amount' => $t->amount,
                'description' => $t->description,
                'created_at' => $t->created_at?->toIso8601String(),
            ]);

        return response()->json([
            'balance' => $wallet->balance,
            'transactions' => $transactions,
        ], 200, [], JSON_UNESCAPED_UNICODE);
    }

    public function charge(Request $request): JsonResponse
    {
        $user = $request->user();
        if (!$user) {
            return response()->json(['message' => 'لطفاً وارد شوید.'], 401, [], JSON_UNESCAPED_UNICODE);
        }

        $request->validate(['amount' => 'required|integer|min:1000'], [], ['amount' => 'مبلغ']);

        $amount = (int) $request->amount;
        $wallet = Wallet::firstOrCreate(
            ['user_id' => $user->id],
            ['balance' => 0]
        );
        $wallet->increment('balance', $amount);

        WalletTransaction::create([
            'user_id' => $user->id,
            'amount' => $amount,
            'type' => WalletTransaction::TYPE_CHARGE,
            'description' => 'شارژ کیف پول',
        ]);

        return response()->json([
            'success' => true,
            'new_balance' => $wallet->fresh()->balance,
        ], 200, [], JSON_UNESCAPED_UNICODE);
    }
}
