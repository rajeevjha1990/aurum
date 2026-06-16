<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Services\Trading\UserTradeService;
use App\Services\Trading\WalletService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class UserTradeController extends Controller
{
    private function userId(): int
    {
        return \Auth::guard('aurum')->id() ?? 0;
    }
    
    /**
     * Trade dashboard
     */
    public function dashboard(UserTradeService $service, WalletService $walletService)
    {
        $userId = $this->userId();
        
        // AUTO-SYNC · Match approved orders with MT5 execution results
        $service->autoSyncExecutedOrders($userId);
        
        
        // Get current price
        $currentPrice = $service->getCurrentPrice();
        
        // Get user settings
        $settings = $service->getSettings($userId);
        
        // Wallet
        $wallet = $walletService->getBalance($userId);
        
        // Open virtual trades
        $openTrades = DB::table('aurum_virtual_trades')
            ->where('aurum_user_id', $userId)
            ->where('status', 'open')
            ->orderBy('opened_at', 'desc')
            ->get();
        
        // Pending orders · ONLY truly pending (not yet approved AND not executed)
        $pendingOrders = DB::table('aurum_user_trade_orders')
            ->where('aurum_user_id', $userId)
            ->where('status', 'pending')
            ->where('approval_status', 'pending')
            ->whereNull('mt5_ticket')
            ->orderBy('created_at', 'desc')
            ->get();
        
        // Closed trades (last 20)
        $closedTrades = DB::table('aurum_virtual_trades')
            ->where('aurum_user_id', $userId)
            ->where('status', '!=', 'open')
            ->orderBy('closed_at', 'desc')
            ->limit(20)
            ->get();
        
        // Daily stats
        $dailyStats = DB::table('aurum_user_daily_stats')
            ->where('aurum_user_id', $userId)
            ->where('trade_date', today())
            ->first();
        
        // Total floating P&L
        $floatingPnl = $openTrades->sum('floating_pnl_usc');
        $projectedBalance = $wallet['balance_usc'] + $floatingPnl;
        
        return view('app.user.trades.dashboard', compact(
            'currentPrice', 'settings', 'wallet', 'openTrades', 'pendingOrders', 
            'closedTrades', 'dailyStats', 'floatingPnl', 'projectedBalance'
        ));
    }
    
    /**
     * Submit new manual trade
     */
    public function submitOrder(Request $request, UserTradeService $service)
    {
        $validated = $request->validate([
            'order_type' => 'required|in:buy,sell',
            'lot_size' => 'required|numeric|min:0.01|max:1.00',
            'sl_price' => 'nullable|numeric|min:0.01',
            'tp_price' => 'nullable|numeric|min:0.01',
        ]);
        
        $userId = $this->userId();
        if (!$userId) return back()->withErrors(['error' => 'Not logged in']);
        
        $result = $service->placeOrder($userId, $validated);
        
        if (isset($result['error'])) {
            return back()->withErrors(['error' => $result['error']])->withInput();
        }
        
        return back()->with('success', 
            'Order submitted · ' . $result['reference'] . 
            ' · Margin locked: ' . number_format($result['margin_locked_usc']) . ' USC · ' .
            'Waiting for admin approval'
        );
    }
    
    /**
     * Cancel pending order (before admin approval)
     */
    public function cancelOrder(Request $request, $orderId)
    {
        $userId = $this->userId();
        
        $order = DB::table('aurum_user_trade_orders')->find($orderId);
        if (!$order) return back()->withErrors(['error' => 'Order not found']);
        if ($order->aurum_user_id !== $userId) return back()->withErrors(['error' => 'Not your order']);
        if ($order->status !== 'pending') return back()->withErrors(['error' => 'Cannot cancel · status: ' . $order->status]);
        if ($order->approval_status === 'approved') return back()->withErrors(['error' => 'Already approved · contact admin']);
        
        DB::beginTransaction();
        try {
            // Unlock margin
            DB::table('aurum_wallets')
                ->where('aurum_user_id', $userId)
                ->update([
                    'locked_usc' => DB::raw('locked_usc - ' . $order->margin_required_usc),
                    'updated_at' => now(),
                ]);
            
            // Mark cancelled
            DB::table('aurum_user_trade_orders')
                ->where('id', $orderId)
                ->update([
                    'status' => 'cancelled',
                    'updated_at' => now(),
                ]);
            
            DB::commit();
            return back()->with('success', 'Order cancelled · margin returned');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }
    
    /**
     * Update trade settings
     */
    public function updateSettings(Request $request, UserTradeService $service)
    {
        $validated = $request->validate([
            'auto_trade_enabled' => 'nullable|boolean',
            'min_signal_confidence' => 'nullable|integer|min:50|max:100',
            'auto_trade_lot_size' => 'nullable|numeric|min:0.01|max:1.00',
            'margin_call_threshold_usc' => 'nullable|integer|min:10000', // Min $100
            'max_daily_loss_usc' => 'nullable|integer|min:10000',
            'max_single_trade_usc' => 'nullable|integer|min:10000',
            'max_trades_per_day' => 'nullable|integer|min:1|max:100',
        ]);
        
        $userId = $this->userId();
        
        // Boolean conversion
        $validated['auto_trade_enabled'] = isset($validated['auto_trade_enabled']) && $validated['auto_trade_enabled'];
        
        $service->updateSettings($userId, $validated);
        
        return back()->with('success', 'Settings updated');
    }
    
    /**
     * Close trade manually (user-initiated)
     * Note: This just marks intent · admin/EA closes on MT5
     */
    public function modifyTrade(Request $request, $id)
    {
        $userId = $this->userId();
        $vt = DB::table('aurum_virtual_trades')->find($id);
        if (!$vt) return back()->withErrors(['error' => 'Trade not found']);
        if ($vt->aurum_user_id !== $userId) return back()->withErrors(['error' => 'Not your trade']);
        if ($vt->status !== 'open') return back()->withErrors(['error' => 'Trade not open']);
        
        $validated = $request->validate([
            'sl_price' => 'nullable|numeric|min:0',
            'tp_price' => 'nullable|numeric|min:0',
        ]);
        
        $newSl = $validated['sl_price'] ?? null;
        $newTp = $validated['tp_price'] ?? null;
        
        // Validate logic
        if ($newSl !== null && $newTp !== null && $newSl > 0 && $newTp > 0) {
            if ($vt->trade_type === 'buy' && $newSl >= $newTp) {
                return back()->withErrors(['error' => 'BUY: SL must be below TP']);
            }
            if ($vt->trade_type === 'sell' && $newSl <= $newTp) {
                return back()->withErrors(['error' => 'SELL: SL must be above TP']);
            }
        }
        
        // Send MODIFY to MT5 queue
        DB::table('aurum_mt5_orders_queue')->insert([
            'order_uuid' => 'AURMOD' . strtoupper(\Illuminate\Support\Str::random(10)),
            'action' => 'MODIFY_SLTP',
            'symbol' => $vt->symbol,
            'lot_size' => $vt->lot_size,
            'sl_price' => $newSl,
            'tp_price' => $newTp,
            'mt5_ticket' => $vt->mt5_ticket,
            'magic_number' => $vt->magic_number,
            'comment' => 'AurumModify-VT' . $id,
            'status' => 'pending',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        
        // Update virtual trade immediately (optimistic)
        DB::table('aurum_virtual_trades')->where('id', $id)->update([
            'sl_price' => $newSl,
            'tp_price' => $newTp,
            'updated_at' => now(),
        ]);
        
        return back()->with('success', 'Modify request sent · SL/TP will update on MT5');
    }
    
    public function requestClose(Request $request, $id)
    {
        $userId = $this->userId();
        
        $vt = DB::table('aurum_virtual_trades')->find($id);
        if (!$vt) return back()->withErrors(['error' => 'Trade not found']);
        if ($vt->aurum_user_id !== $userId) return back()->withErrors(['error' => 'Not your trade']);
        if ($vt->status !== 'open') return back()->withErrors(['error' => 'Trade not open']);

        // POOL 2.0 · If pool trade, route through exit request system
        if ($vt->pool_trade_id) {
            if ($vt->exit_requested) {
                return back()->withErrors(['error' => 'Exit already requested · awaiting admin']);
            }
            $reason = $request->input('reason', '');
            $poolService = new \App\Services\Trading\PoolTradeService();
            $result = $poolService->requestExit((int)$id, $userId, $reason);
            if (isset($result['error'])) {
                return back()->withErrors(['error' => $result['error']]);
            }
            return back()->with('success', 'Exit request sent to admin · You will be notified when reviewed');
        }
        
        // Queue CLOSE order directly to MT5 (no admin approval needed for close)
        DB::table('aurum_mt5_orders_queue')->insert([
            'order_uuid' => 'AURCLS' . strtoupper(\Illuminate\Support\Str::random(10)),
            'action' => 'CLOSE',
            'symbol' => $vt->symbol,
            'lot_size' => $vt->lot_size,
            'mt5_ticket' => $vt->mt5_ticket,
            'magic_number' => $vt->magic_number,
            'comment' => 'AurumClose-VT' . $id,
            'status' => 'pending',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        
        return back()->with('success', 'Close request sent · EA will close trade shortly');
        
        // Legacy code below (not reached)
        DB::table('aurum_user_trade_orders')->insert([
            'reference' => 'CLO' . strtoupper(\Illuminate\Support\Str::random(10)),
            'aurum_user_id' => $userId,
            'magic_number' => $vt->magic_number,
            'order_type' => $vt->trade_type === 'buy' ? 'sell' : 'buy',
            'symbol' => $vt->symbol,
            'lot_size' => $vt->lot_size,
            'margin_required_usc' => 0,
            'status' => 'pending',
            'approval_status' => 'approved', // Closes don't need re-approval per design
            'approved_at' => now(),
            'source_type' => 'user_manual',
            'mt5_ticket' => $vt->mt5_ticket,
            'metadata' => json_encode(['close_request' => true, 'vt_id' => $id]),
            'queued_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        
        return back()->with('success', 'Close requested · admin will close on MT5 shortly');
    }
}
