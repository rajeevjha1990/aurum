<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TradeHistoryController extends Controller
{
    private function userId(): int
    {
        return \Auth::guard('aurum')->id() ?? 1;
    }
    
    public function index(Request $request)
    {
        $userId = $this->userId();
        $filter = $request->get('filter', 'all'); // all, wins, losses, today, week, month
        $type = $request->get('type'); // buy, sell
        $source = $request->get('source'); // user_manual, auto_signal, admin_pool
        
        $query = DB::table('aurum_virtual_trades')
            ->where('aurum_user_id', $userId)
            ->whereIn('status', ['closed_tp', 'closed_sl', 'closed_manual', 'closed_admin', 'closed_margin_call'])
            ->orderBy('closed_at', 'desc');
        
        // Apply filters
        if ($filter === 'wins') $query->where('net_pnl_usc', '>', 0);
        if ($filter === 'losses') $query->where('net_pnl_usc', '<', 0);
        if ($filter === 'today') $query->whereDate('closed_at', today());
        if ($filter === 'week') $query->where('closed_at', '>=', now()->subDays(7));
        if ($filter === 'month') $query->where('closed_at', '>=', now()->subDays(30));
        
        if ($type) $query->where('trade_type', $type);
        if ($source) $query->where('source_type', $source);
        
        $trades = $query->limit(200)->get();
        
        // Aggregate stats (all-time)
        $stats = [
            'total_trades' => DB::table('aurum_virtual_trades')
                ->where('aurum_user_id', $userId)
                ->whereIn('status', ['closed_tp', 'closed_sl', 'closed_manual', 'closed_admin', 'closed_margin_call'])
                ->count(),
            'wins' => DB::table('aurum_virtual_trades')
                ->where('aurum_user_id', $userId)
                ->whereIn('status', ['closed_tp', 'closed_sl', 'closed_manual', 'closed_admin', 'closed_margin_call'])
                ->where('net_pnl_usc', '>', 0)->count(),
            'losses' => DB::table('aurum_virtual_trades')
                ->where('aurum_user_id', $userId)
                ->whereIn('status', ['closed_tp', 'closed_sl', 'closed_manual', 'closed_admin', 'closed_margin_call'])
                ->where('net_pnl_usc', '<', 0)->count(),
            'total_pnl' => DB::table('aurum_virtual_trades')
                ->where('aurum_user_id', $userId)
                ->whereIn('status', ['closed_tp', 'closed_sl', 'closed_manual', 'closed_admin', 'closed_margin_call'])
                ->sum('net_pnl_usc'),
            'total_fees' => DB::table('aurum_virtual_trades')
                ->where('aurum_user_id', $userId)
                ->whereIn('status', ['closed_tp', 'closed_sl', 'closed_manual', 'closed_admin', 'closed_margin_call'])
                ->sum('fee_usc'),
            'best_trade' => DB::table('aurum_virtual_trades')
                ->where('aurum_user_id', $userId)
                ->whereIn('status', ['closed_tp', 'closed_sl', 'closed_manual', 'closed_admin', 'closed_margin_call'])
                ->max('net_pnl_usc'),
            'worst_trade' => DB::table('aurum_virtual_trades')
                ->where('aurum_user_id', $userId)
                ->whereIn('status', ['closed_tp', 'closed_sl', 'closed_manual', 'closed_admin', 'closed_margin_call'])
                ->min('net_pnl_usc'),
        ];
        $stats['win_rate'] = $stats['total_trades'] > 0 
            ? round(($stats['wins'] / $stats['total_trades']) * 100, 1) 
            : 0;
        $stats['avg_pnl'] = $stats['total_trades'] > 0 
            ? round($stats['total_pnl'] / $stats['total_trades']) 
            : 0;
        
        return view('app.user.trade-history.index', compact('trades', 'stats', 'filter', 'type', 'source'));
    }
}
