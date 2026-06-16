<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class MT5AdminController extends Controller
{
    public function index()
    {
        $latestTick = DB::table('aurum_mt5_ticks')->latest('id')->first();
        $latestAccount = DB::table('aurum_mt5_account_state')->latest('id')->first();
        $latestHeartbeat = DB::table('aurum_mt5_heartbeats')->latest('id')->first();
        
        $isAlive = false;
        $secondsSinceHeartbeat = null;
        if ($latestHeartbeat) {
            $secondsSinceHeartbeat = now()->diffInSeconds($latestHeartbeat->heartbeat_at);
            $isAlive = $secondsSinceHeartbeat < 120;
        }
        
        $pendingOrders = DB::table('aurum_mt5_orders_queue')
            ->whereIn('status', ['pending', 'sent'])
            ->count();
        
        $todayOrders = DB::table('aurum_mt5_orders_queue')
            ->whereDate('created_at', today())
            ->count();
        
        $todayExecuted = DB::table('aurum_mt5_orders_queue')
            ->whereDate('created_at', today())
            ->where('status', 'success')
            ->count();
        
        $activePositions = DB::table('aurum_mt5_positions')
            ->where('status', 'open')
            ->count();
        
        $todayClosed = DB::table('aurum_mt5_closed_trades')
            ->whereDate('closed_at', today())
            ->count();
        
        return view('app.admin.mt5.index', compact(
            'latestTick', 'latestAccount', 'latestHeartbeat',
            'isAlive', 'secondsSinceHeartbeat',
            'pendingOrders', 'todayOrders', 'todayExecuted',
            'activePositions', 'todayClosed'
        ));
    }
    
    public function liveData()
    {
        $tick = DB::table('aurum_mt5_ticks')->latest('id')->first();
        $account = DB::table('aurum_mt5_account_state')->latest('id')->first();
        $heartbeat = DB::table('aurum_mt5_heartbeats')->latest('id')->first();
        
        $isAlive = false;
        $secondsSinceHeartbeat = null;
        if ($heartbeat) {
            $secondsSinceHeartbeat = now()->diffInSeconds($heartbeat->heartbeat_at);
            $isAlive = $secondsSinceHeartbeat < 120;
        }
        
        return response()->json([
            'tick' => $tick,
            'account' => $account,
            'heartbeat' => $heartbeat,
            'is_alive' => $isAlive,
            'seconds_since_heartbeat' => $secondsSinceHeartbeat,
            'server_time' => now()->toIso8601String(),
        ]);
    }
    
    public function showOrderForm()
    {
        $latestTick = DB::table('aurum_mt5_ticks')->latest('id')->first();
        $account = DB::table('aurum_mt5_account_state')->latest('id')->first();
        return view('app.admin.mt5.order-form', compact('latestTick', 'account'));
    }
    
    public function placeOrder(Request $request)
    {
        $validated = $request->validate([
            'action' => 'required|in:OPEN_BUY,OPEN_SELL',
            'symbol' => 'required|string|max:20',
            'lot_size' => 'required|numeric|min:0.01|max:0.10',
            'sl_price' => 'required|numeric|min:0',
            'tp_price' => 'required|numeric|min:0',
            'comment' => 'nullable|string|max:50',
        ]);
        
        $tick = DB::table('aurum_mt5_ticks')->latest('id')->first();
        if (!$tick) {
            return back()->withErrors(['error' => 'No live price data.']);
        }
        
        $currentPrice = $validated['action'] === 'OPEN_BUY' ? $tick->ask : $tick->bid;
        
        if ($validated['action'] === 'OPEN_BUY') {
            if ($validated['sl_price'] >= $currentPrice) {
                return back()->withErrors(['error' => 'BUY: SL must be below ' . $currentPrice]);
            }
            if ($validated['tp_price'] <= $currentPrice) {
                return back()->withErrors(['error' => 'BUY: TP must be above ' . $currentPrice]);
            }
        } else {
            if ($validated['sl_price'] <= $currentPrice) {
                return back()->withErrors(['error' => 'SELL: SL must be above ' . $currentPrice]);
            }
            if ($validated['tp_price'] >= $currentPrice) {
                return back()->withErrors(['error' => 'SELL: TP must be below ' . $currentPrice]);
            }
        }
        
        $uuid = 'AUR' . strtoupper(Str::random(10));
        
        DB::table('aurum_mt5_orders_queue')->insert([
            'order_uuid' => $uuid,
            'action' => $validated['action'],
            'symbol' => $validated['symbol'],
            'lot_size' => $validated['lot_size'],
            'sl_price' => $validated['sl_price'],
            'tp_price' => $validated['tp_price'],
            'magic_number' => 20260515,
            'comment' => $validated['comment'] ?? 'Aurum-Manual-' . $uuid,
            'status' => 'pending',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        
        return redirect()->route('app.admin.mt5.orders')->with('success', 
            "Order queued · {$validated['action']} {$validated['lot_size']} lot · UUID: {$uuid}"
        );
    }
    
    public function orders()
    {
        $pendingOrders = DB::table('aurum_mt5_orders_queue')
            ->whereIn('status', ['pending', 'sent'])
            ->orderBy('id', 'desc')
            ->get();
        
        $recentOrders = DB::table('aurum_mt5_orders_queue')
            ->whereIn('status', ['success', 'failed'])
            ->orderBy('id', 'desc')
            ->limit(50)
            ->get();
        
        return view('app.admin.mt5.orders', compact('pendingOrders', 'recentOrders'));
    }
    
    public function closePosition(Request $request)
    {
        $validated = $request->validate([
            'mt5_ticket' => 'required|integer',
        ]);
        
        $uuid = 'AURCLS' . strtoupper(Str::random(8));
        
        DB::table('aurum_mt5_orders_queue')->insert([
            'order_uuid' => $uuid,
            'action' => 'CLOSE',
            'symbol' => 'XAUUSDc',
            'lot_size' => 0,
            'mt5_ticket' => $validated['mt5_ticket'],
            'magic_number' => 20260515,
            'status' => 'pending',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        
        return back()->with('success', "Close queued for ticket #{$validated['mt5_ticket']}");
    }
    
    public function cancelOrder(Request $request, $id)
    {
        $order = DB::table('aurum_mt5_orders_queue')->where('id', $id)->first();
        if (!$order) return back()->withErrors(['error' => 'Not found']);
        if ($order->status !== 'pending') return back()->withErrors(['error' => 'Cannot cancel']);
        
        DB::table('aurum_mt5_orders_queue')
            ->where('id', $id)
            ->update(['status' => 'cancelled', 'updated_at' => now()]);
        
        return back()->with('success', 'Order cancelled');
    }
    
    public function ticks()
    {
        $ticks = DB::table('aurum_mt5_ticks')->latest('id')->limit(100)->get();
        return view('app.admin.mt5.ticks', compact('ticks'));
    }
    
    /**
     * PHASE 7: Active Aurum positions
     */
    public function positions()
    {
        $activePositions = DB::table('aurum_mt5_positions')
            ->where('status', 'open')
            ->orderBy('opened_at', 'desc')
            ->get();
        
        $totalFloatingPnl = $activePositions->sum('floating_pnl');
        
        return view('app.admin.mt5.positions', compact('activePositions', 'totalFloatingPnl'));
    }
    
    /**
     * PHASE 7: Closed trades history
     */
    public function tradesHistory()
    {
        $closedTrades = DB::table('aurum_mt5_closed_trades')
            ->orderBy('closed_at', 'desc')
            ->limit(100)
            ->get();
        
        $totalTrades = DB::table('aurum_mt5_closed_trades')->count();
        $totalWins = DB::table('aurum_mt5_closed_trades')->where('outcome', 'win')->count();
        $totalLosses = DB::table('aurum_mt5_closed_trades')->where('outcome', 'loss')->count();
        $totalPnl = DB::table('aurum_mt5_closed_trades')->sum('net_pnl');
        $winRate = $totalTrades > 0 ? round(($totalWins / $totalTrades) * 100, 1) : 0;
        
        return view('app.admin.mt5.history', compact(
            'closedTrades', 'totalTrades', 'totalWins', 'totalLosses', 'totalPnl', 'winRate'
        ));
    }
    
    /**
     * PHASE 7: Live positions data (AJAX)
     */
    public function positionsLiveData()
    {
        $positions = DB::table('aurum_mt5_positions')
            ->where('status', 'open')
            ->orderBy('opened_at', 'desc')
            ->get();
        
        return response()->json([
            'positions' => $positions,
            'total_pnl' => $positions->sum('floating_pnl'),
            'count' => $positions->count(),
            'server_time' => now()->toIso8601String(),
        ]);
    }
}
