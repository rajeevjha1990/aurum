<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Trading\UserTradeService;
use App\Services\SettingsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class UserTradeApprovalController extends Controller
{
    /**
     * Pending approval queue
     */
    public function queue()
    {
        $pendingOrders = DB::table('aurum_user_trade_orders')
            ->leftJoin('aurum_users', 'aurum_user_trade_orders.aurum_user_id', '=', 'aurum_users.id')
            ->select(
                'aurum_user_trade_orders.*',
                'aurum_users.name as user_name',
                'aurum_users.email as user_email'
            )
            ->where('aurum_user_trade_orders.approval_status', 'pending')
            ->orderBy('aurum_user_trade_orders.queued_at', 'asc')
            ->get();
        
        // AUTO-SYNC · Match MT5 execution results to approved orders
        $awaitingOrders = DB::table('aurum_user_trade_orders')
            ->where('approval_status', 'approved')
            ->where('status', 'pending')
            ->whereNull('mt5_ticket')
            ->get();
        
        foreach ($awaitingOrders as $awaiting) {
            $mt5Result = DB::table('aurum_mt5_orders_queue')
                ->where('magic_number', $awaiting->magic_number)
                ->where('status', 'success')
                ->whereNotNull('result_ticket')
                ->orderBy('id', 'desc')
                ->first();
            
            if ($mt5Result) {
                // Update order to executed
                DB::table('aurum_user_trade_orders')->where('id', $awaiting->id)->update([
                    'status' => 'executed',
                    'mt5_ticket' => $mt5Result->result_ticket,
                    'executed_at' => $mt5Result->executed_at ?? now(),
                    'updated_at' => now(),
                ]);
                
                // Create virtual trade if doesn't exist
                // Check only by MT5 ticket (truly unique)
                $existingVT = DB::table('aurum_virtual_trades')
                    ->where('mt5_ticket', $mt5Result->result_ticket)
                    ->first();
                
                if (!$existingVT) {
                    $pos = DB::table('aurum_mt5_positions')
                        ->where('mt5_ticket', $mt5Result->result_ticket)
                        ->first();
                    
                    if ($pos) {
                        DB::table('aurum_virtual_trades')->insert([
                            'reference' => 'VT' . date('YmdHis') . str_pad((string)$awaiting->aurum_user_id, 3, '0', STR_PAD_LEFT) . strtoupper(\Illuminate\Support\Str::random(3)),
                            'aurum_user_id' => $awaiting->aurum_user_id,
                            'order_id' => $awaiting->id,
                            'symbol' => $pos->symbol,
                            'trade_type' => strtolower($pos->direction),
                            'lot_size' => $pos->lot_size,
                            'entry_price' => $pos->open_price,
                            'current_price' => $pos->current_price,
                            'sl_price' => $pos->sl_price,
                            'tp_price' => $pos->tp_price,
                            'mt5_ticket' => $pos->mt5_ticket,
                            'magic_number' => $pos->magic_number,
                            'margin_locked_usc' => $awaiting->margin_required_usc,
                            'floating_pnl_usc' => 0,
                            'fee_usc' => 0,
                            'net_pnl_usc' => 0,
                            'status' => 'open',
                            'source_type' => 'user_manual',
                            'opened_at' => $pos->opened_at,
                            'last_price_update_at' => now(),
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                    }
                }
            }
        }
        
        $approvedAwaitingExec = DB::table('aurum_user_trade_orders')
            ->leftJoin('aurum_users', 'aurum_user_trade_orders.aurum_user_id', '=', 'aurum_users.id')
            ->select(
                'aurum_user_trade_orders.*',
                'aurum_users.name as user_name'
            )
            ->where('aurum_user_trade_orders.approval_status', 'approved')
            ->where('aurum_user_trade_orders.status', 'pending')
            ->orderBy('aurum_user_trade_orders.approved_at', 'asc')
            ->get();
        
        $recentExecuted = DB::table('aurum_user_trade_orders')
            ->leftJoin('aurum_users', 'aurum_user_trade_orders.aurum_user_id', '=', 'aurum_users.id')
            ->select(
                'aurum_user_trade_orders.*',
                'aurum_users.name as user_name'
            )
            ->where('aurum_user_trade_orders.status', 'executed')
            ->orderBy('aurum_user_trade_orders.executed_at', 'desc')
            ->limit(20)
            ->get();
        
        $autoApproveEnabled = SettingsService::get('admin_auto_approve_user_trades', false);
        
        $stats = [
            'pending_approval' => $pendingOrders->count(),
            'awaiting_execution' => $approvedAwaitingExec->count(),
            'today_executed' => DB::table('aurum_user_trade_orders')
                ->where('status', 'executed')
                ->whereDate('executed_at', today())
                ->count(),
            'today_rejected' => DB::table('aurum_user_trade_orders')
                ->where('approval_status', 'rejected')
                ->whereDate('updated_at', today())
                ->count(),
        ];
        
        return view('app.admin.user-trades.queue', compact(
            'pendingOrders', 'approvedAwaitingExec', 'recentExecuted', 'autoApproveEnabled', 'stats'
        ));
    }
    
    /**
     * Approve a trade order
     */
    public function approve(Request $request, $orderId)
    {
        $validated = $request->validate([
            'notes' => 'nullable|string|max:500',
        ]);
        
        $order = DB::table('aurum_user_trade_orders')->find($orderId);
        if (!$order) return back()->withErrors(['error' => 'Order not found']);
        if ($order->approval_status !== 'pending') return back()->withErrors(['error' => 'Already processed']);
        
        DB::table('aurum_user_trade_orders')
            ->where('id', $orderId)
            ->update([
                'approval_status' => 'approved',
                'approved_by' => \Auth::guard('aurum')->id() ?? 1,
                'approved_at' => now(),
                'approval_notes' => $validated['notes'] ?? null,
                'updated_at' => now(),
            ]);
        
        return back()->with('success', 'Order approved · Place on MT5 with magic ' . $order->magic_number);
    }
    
    /**
     * Reject a trade order
     */
    public function reject(Request $request, $orderId)
    {
        $validated = $request->validate([
            'notes' => 'required|string|max:500',
        ]);
        
        $order = DB::table('aurum_user_trade_orders')->find($orderId);
        if (!$order) return back()->withErrors(['error' => 'Order not found']);
        if ($order->approval_status !== 'pending') return back()->withErrors(['error' => 'Already processed']);
        
        DB::beginTransaction();
        try {
            // Unlock margin
            DB::table('aurum_wallets')
                ->where('aurum_user_id', $order->aurum_user_id)
                ->update([
                    'locked_usc' => DB::raw('locked_usc - ' . $order->margin_required_usc),
                    'updated_at' => now(),
                ]);
            
            // Mark rejected
            DB::table('aurum_user_trade_orders')
                ->where('id', $orderId)
                ->update([
                    'approval_status' => 'rejected',
                    'status' => 'cancelled',
                    'approved_by' => \Auth::guard('aurum')->id() ?? 1,
                    'approved_at' => now(),
                    'approval_notes' => $validated['notes'],
                    'error_message' => 'Rejected by admin: ' . $validated['notes'],
                    'updated_at' => now(),
                ]);
            
            DB::commit();
            return back()->with('success', 'Order rejected · margin returned to user');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }
    
    /**
     * Admin enters MT5 ticket after manual execution
     */
    public function markExecuted(Request $request, $orderId, UserTradeService $service)
    {
        $validated = $request->validate([
            'mt5_ticket' => 'required|integer|min:1',
            'execution_price' => 'required|numeric|min:0.01',
        ]);
        
        $order = DB::table('aurum_user_trade_orders')->find($orderId);
        if (!$order) return back()->withErrors(['error' => 'Order not found']);
        if ($order->approval_status !== 'approved') return back()->withErrors(['error' => 'Order not approved']);
        if ($order->status === 'executed') return back()->withErrors(['error' => 'Already executed']);
        
        $result = $service->confirmOrderExecuted(
            (int)$orderId,
            (int)$validated['mt5_ticket'],
            (float)$validated['execution_price']
        );
        
        if (isset($result['error'])) {
            return back()->withErrors(['error' => $result['error']]);
        }
        
        return back()->with('success', 'Trade executed · Virtual trade #' . $result['virtual_trade_id'] . ' created');
    }
    
    /**
     * Trade audit view · ALL virtual trades with user info
     */
    public function audit(Request $request)
    {
        $filterStatus = $request->get("status", "all");
        $filterUser = $request->get("user_id", "all");
        
        $query = DB::table("aurum_virtual_trades")
            ->leftJoin("aurum_users", "aurum_virtual_trades.aurum_user_id", "=", "aurum_users.id")
            ->select(
                "aurum_virtual_trades.*",
                "aurum_users.name as user_name",
                "aurum_users.email as user_email"
            )
            ->orderBy("aurum_virtual_trades.id", "desc");
        
        if ($filterStatus !== "all") {
            $query->where("aurum_virtual_trades.status", $filterStatus);
        }
        if ($filterUser !== "all") {
            $query->where("aurum_virtual_trades.aurum_user_id", $filterUser);
        }
        
        $trades = $query->limit(100)->get();
        
        // Stats
        $stats = [
            "total_open" => DB::table("aurum_virtual_trades")->where("status", "open")->count(),
            "total_closed_today" => DB::table("aurum_virtual_trades")
                ->where("status", "!=", "open")
                ->whereDate("closed_at", today())->count(),
            "total_floating_pnl" => DB::table("aurum_virtual_trades")
                ->where("status", "open")->sum("floating_pnl_usc"),
            "total_closed_pnl_today" => DB::table("aurum_virtual_trades")
                ->where("status", "!=", "open")
                ->whereDate("closed_at", today())->sum("net_pnl_usc"),
            "total_users_trading" => DB::table("aurum_virtual_trades")
                ->where("status", "open")
                ->distinct("aurum_user_id")->count("aurum_user_id"),
        ];
        
        // All users with trades (for filter dropdown)
        $tradingUsers = DB::table("aurum_users")
            ->whereIn("id", DB::table("aurum_virtual_trades")->distinct()->pluck("aurum_user_id"))
            ->get();
        
        return view("app.admin.user-trades.audit", compact("trades", "stats", "tradingUsers", "filterStatus", "filterUser"));
    }
    
    /**
     * Force-close a virtual trade (admin override)
     */
    public function forceClose(Request $request, $vtId, \App\Services\Trading\UserTradeService $service)
    {
        $vt = DB::table("aurum_virtual_trades")->find($vtId);
        if (!$vt) return back()->withErrors(["error" => "Trade not found"]);
        if ($vt->status !== "open") return back()->withErrors(["error" => "Already closed"]);
        
        // Use current price from latest tick
        $tick = DB::table("aurum_mt5_ticks")->orderBy("id", "desc")->first();
        $exitPrice = $vt->trade_type === "buy" ? (float)$tick->bid : (float)$tick->ask;
        
        $result = $service->closeVirtualTrade((int)$vtId, $exitPrice, "admin");
        
        if (isset($result["error"])) {
            return back()->withErrors(["error" => $result["error"]]);
        }
        
        // Also need to send close to MT5 (queue close order)
        DB::table("aurum_user_trade_orders")->insert([
            "reference" => "FCO" . strtoupper(\Illuminate\Support\Str::random(10)),
            "aurum_user_id" => $vt->aurum_user_id,
            "magic_number" => $vt->magic_number,
            "order_type" => $vt->trade_type === "buy" ? "sell" : "buy",
            "symbol" => $vt->symbol,
            "lot_size" => $vt->lot_size,
            "margin_required_usc" => 0,
            "status" => "pending",
            "approval_status" => "approved",
            "approved_by" => \Auth::guard("aurum")->id() ?? 1,
            "approved_at" => now(),
            "source_type" => "admin_copy",
            "mt5_ticket" => $vt->mt5_ticket,
            "metadata" => json_encode(["close_reason" => "admin_force_close", "vt_id" => $vtId]),
            "queued_at" => now(),
            "created_at" => now(),
            "updated_at" => now(),
        ]);
        
        return back()->with("success", "Trade #{$vtId} force-closed · P&L applied · MT5 close queued");
    }
    
    /**
     * Toggle admin auto-approval setting
     */
    public function toggleAutoApprove(Request $request)
    {
        $current = SettingsService::get('admin_auto_approve_user_trades', false);
        $new = !$current;
        
        SettingsService::set('admin_auto_approve_user_trades', $new, 'boolean', 'trading');
        
        return back()->with('success', 'Auto-approve mode: ' . ($new ? 'ENABLED · all trades auto-approved' : 'DISABLED · manual approval required'));
    }
}
