<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class UserLiveController extends Controller
{
    public function priceAndPositions(Request $request)
    {
        $userId = \Auth::guard('aurum')->id();
        if (!$userId) return response()->json(['error' => 'Unauthorized'], 401);
        
        // AUTO-SYNC · Run on every poll · catches new trades fast
        try {
            $service = new \App\Services\Trading\UserTradeService();
            $service->autoSyncExecutedOrders($userId);
        } catch (\Exception $e) {}
        
        // Latest tick
        $tick = DB::table('aurum_mt5_ticks')->orderBy('id', 'desc')->first();
        
        // Wallet
        $wallet = DB::table('aurum_wallets')->where('aurum_user_id', $userId)->first();
        
        // Open virtual trades
        $openTrades = DB::table('aurum_virtual_trades')
            ->where('aurum_user_id', $userId)
            ->where('status', 'open')
            ->get();
        
        $floatingPnl = $openTrades->sum('floating_pnl_usc');
        
        return response()->json([
            'price' => $tick ? [
                'bid' => (float)$tick->bid,
                'ask' => (float)$tick->ask,
                'time' => $tick->received_at,
            ] : null,
            'wallet' => [
                'balance' => $wallet->balance_usc ?? 0,
                'locked' => $wallet->locked_usc ?? 0,
                'available' => ($wallet->balance_usc ?? 0) - ($wallet->locked_usc ?? 0),
                'floating_pnl' => $floatingPnl,
            ],
            'trades' => $openTrades->map(function($t) {
                return [
                    'id' => $t->id,
                    'type' => $t->trade_type,
                    'lot' => $t->lot_size,
                    'entry' => (float)$t->entry_price,
                    'current' => (float)$t->current_price,
                    'pnl' => $t->floating_pnl_usc,
                ];
            }),
            'timestamp' => now()->toIso8601String(),
        ]);
    }
}
