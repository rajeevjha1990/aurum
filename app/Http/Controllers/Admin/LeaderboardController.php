<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class LeaderboardController extends Controller
{
    public function index(Request $request)
    {
        $period = $request->get('period', 'month');
        $metric = $request->get('metric', 'pnl');
        $minTrades = (int)$request->get('min_trades', 1);
        
        // Date range
        $from = match($period) {
            'today' => now()->startOfDay(),
            'week' => now()->startOfWeek(),
            'month' => now()->startOfMonth(),
            'all' => Carbon::parse('2020-01-01'),
            default => now()->subDays(30),
        };
        
        // Build aggregate query
        $rankings = DB::table('aurum_virtual_trades')
            ->join('aurum_users', 'aurum_virtual_trades.aurum_user_id', '=', 'aurum_users.id')
            ->where('aurum_virtual_trades.status', '!=', 'open')
            ->where('aurum_virtual_trades.closed_at', '>=', $from)
            ->whereNull('aurum_users.deleted_at')
            ->select(
                'aurum_users.id',
                'aurum_users.name',
                'aurum_users.email',
                'aurum_users.role',
                'aurum_users.avatar',
                DB::raw('COUNT(aurum_virtual_trades.id) as total_trades'),
                DB::raw('SUM(CASE WHEN aurum_virtual_trades.net_pnl_usc > 0 THEN 1 ELSE 0 END) as wins'),
                DB::raw('SUM(CASE WHEN aurum_virtual_trades.net_pnl_usc < 0 THEN 1 ELSE 0 END) as losses'),
                DB::raw('SUM(aurum_virtual_trades.net_pnl_usc) as total_pnl_usc'),
                DB::raw('SUM(aurum_virtual_trades.margin_locked_usc) as total_volume_usc'),
                DB::raw('SUM(aurum_virtual_trades.fee_usc) as total_fees_usc'),
                DB::raw('AVG(aurum_virtual_trades.net_pnl_usc) as avg_pnl_usc'),
                DB::raw('MAX(aurum_virtual_trades.net_pnl_usc) as best_trade_usc'),
                DB::raw('MIN(aurum_virtual_trades.net_pnl_usc) as worst_trade_usc')
            )
            ->groupBy('aurum_users.id', 'aurum_users.name', 'aurum_users.email', 'aurum_users.role', 'aurum_users.avatar')
            ->having('total_trades', '>=', $minTrades)
            ->get();
        
        // Calculate win rate
        $rankings = $rankings->map(function ($r) {
            $r->win_rate = $r->total_trades > 0 ? round(($r->wins / $r->total_trades) * 100, 1) : 0;
            $r->profit_factor = $r->losses > 0 && $r->total_pnl_usc !== 0 ? 
                round(abs($r->total_pnl_usc > 0 ? $r->total_pnl_usc + abs($r->worst_trade_usc) : 0) / max(abs($r->worst_trade_usc), 1), 2) : 0;
            return $r;
        });
        
        // Sort by metric
        $rankings = $rankings->sortByDesc(function ($r) use ($metric) {
            return match($metric) {
                'pnl' => $r->total_pnl_usc,
                'volume' => $r->total_volume_usc,
                'trades' => $r->total_trades,
                'win_rate' => $r->win_rate,
                'avg_pnl' => $r->avg_pnl_usc,
                'best' => $r->best_trade_usc,
                default => $r->total_pnl_usc,
            };
        })->values();
        
        // Platform stats
        $platformStats = [
            'total_traders' => $rankings->count(),
            'total_pnl' => $rankings->sum('total_pnl_usc'),
            'total_volume' => $rankings->sum('total_volume_usc'),
            'total_trades' => $rankings->sum('total_trades'),
            'platform_fees' => $rankings->sum('total_fees_usc'),
        ];
        
        // Top 3 by category
        $topByCategory = [
            'best_pnl' => $rankings->sortByDesc('total_pnl_usc')->take(3)->values(),
            'best_winrate' => $rankings->where('total_trades', '>=', 5)->sortByDesc('win_rate')->take(3)->values(),
            'most_active' => $rankings->sortByDesc('total_trades')->take(3)->values(),
        ];
        
        return view('app.admin.leaderboard.index', compact(
            'rankings', 'platformStats', 'topByCategory', 'period', 'metric', 'minTrades'
        ));
    }
}
