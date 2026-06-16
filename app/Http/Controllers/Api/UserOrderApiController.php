<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Trading\UserTradeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class UserOrderApiController extends Controller
{
    /**
     * EA polls for pending orders
     * GET /api/mt5/orders/pending
     */
    public function pending(Request $request)
    {
        // HMAC auth (EA must send proper hash)
        if (!$this->verifyHmac($request)) {
            return response()->json(['error' => 'Invalid HMAC'], 401);
        }
        
        // Get pending orders
        $orders = DB::table('aurum_user_trade_orders')
            ->whereIn('status', ['pending'])
            ->orderBy('queued_at', 'asc')
            ->limit(10) // EA processes 10 at a time
            ->get(['id', 'reference', 'magic_number', 'order_type', 'symbol', 'lot_size', 
                   'price_request', 'sl_price', 'tp_price', 'mt5_ticket', 'source_type', 'metadata']);
        
        // Mark as sent_to_ea
        if ($orders->count() > 0) {
            $ids = $orders->pluck('id')->toArray();
            DB::table('aurum_user_trade_orders')
                ->whereIn('id', $ids)
                ->update(['status' => 'sent_to_ea', 'updated_at' => now()]);
        }
        
        return response()->json([
            'success' => true,
            'count' => $orders->count(),
            'orders' => $orders,
            'server_time' => now()->toIso8601String(),
        ]);
    }
    
    /**
     * EA confirms order executed
     * POST /api/mt5/orders/{orderId}/confirm
     */
    public function confirm(Request $request, $orderId, UserTradeService $service)
    {
        if (!$this->verifyHmac($request)) {
            return response()->json(['error' => 'Invalid HMAC'], 401);
        }
        
        $validated = $request->validate([
            'mt5_ticket' => 'required|integer',
            'execution_price' => 'required|numeric|min:0.01',
        ]);
        
        $result = $service->confirmOrderExecuted(
            (int)$orderId,
            (int)$validated['mt5_ticket'],
            (float)$validated['execution_price']
        );
        
        return response()->json($result);
    }
    
    /**
     * EA reports order failed
     * POST /api/mt5/orders/{orderId}/fail
     */
    public function fail(Request $request, $orderId)
    {
        if (!$this->verifyHmac($request)) {
            return response()->json(['error' => 'Invalid HMAC'], 401);
        }
        
        $validated = $request->validate([
            'error' => 'required|string',
        ]);
        
        $order = DB::table('aurum_user_trade_orders')->find($orderId);
        if (!$order) return response()->json(['error' => 'Order not found'], 404);
        
        DB::beginTransaction();
        try {
            // Unlock margin
            if ($order->margin_required_usc > 0) {
                DB::table('aurum_wallets')
                    ->where('aurum_user_id', $order->aurum_user_id)
                    ->update([
                        'locked_usc' => DB::raw('locked_usc - ' . $order->margin_required_usc),
                        'updated_at' => now(),
                    ]);
            }
            
            // Mark order failed
            DB::table('aurum_user_trade_orders')
                ->where('id', $orderId)
                ->update([
                    'status' => 'failed',
                    'error_message' => $validated['error'],
                    'updated_at' => now(),
                ]);
            
            DB::commit();
            return response()->json(['success' => true]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }
    
    /**
     * EA reports position closed
     * POST /api/mt5/positions/closed
     */
    public function positionClosed(Request $request, UserTradeService $service)
    {
        if (!$this->verifyHmac($request)) {
            return response()->json(['error' => 'Invalid HMAC'], 401);
        }
        
        $validated = $request->validate([
            'mt5_ticket' => 'required|integer',
            'magic_number' => 'required|integer',
            'exit_price' => 'required|numeric|min:0.01',
            'close_reason' => 'required|string', // tp_hit, sl_hit, manual, etc.
        ]);
        
        // Find virtual trade by magic number
        $vt = DB::table('aurum_virtual_trades')
            ->where('magic_number', $validated['magic_number'])
            ->where('status', 'open')
            ->first();
        
        if (!$vt) {
            return response()->json(['error' => 'No matching open virtual trade'], 404);
        }
        
        $result = $service->closeVirtualTrade($vt->id, (float)$validated['exit_price'], $validated['close_reason']);
        
        return response()->json($result);
    }
    
    /**
     * Verify HMAC signature from EA
     */
    private function verifyHmac(Request $request): bool
    {
        $secret = env('MT5_HMAC_SECRET');
        if (!$secret) return false;
        
        $providedHmac = $request->header('X-HMAC') ?? $request->input('hmac');
        if (!$providedHmac) return false;
        
        // Use timestamp + payload for HMAC (prevents replay)
        $timestamp = $request->header('X-Timestamp') ?? $request->input('timestamp');
        if (!$timestamp) return false;
        
        // Allow 5 min clock skew
        if (abs(time() - (int)$timestamp) > 300) return false;
        
        $payload = $timestamp . $request->getContent();
        $expectedHmac = hash_hmac('sha256', $payload, $secret);
        
        return hash_equals($expectedHmac, $providedHmac);
    }
}
