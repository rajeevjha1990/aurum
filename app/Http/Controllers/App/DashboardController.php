<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Domain\Users\UserRole;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    /**
     * Generic dashboard · routes to role-specific
     */
    public function index()
    {
        $user = Auth::guard('aurum')->user();
        
        if (!$user) {
            return redirect()->route('app.login');
        }
        
        // Route to role-specific dashboard
        return match($user->role) {
            UserRole::ADMIN => $this->adminDashboard($user),
            UserRole::USER => $this->userDashboard($user),
            UserRole::AGENT => $this->agentDashboard($user),
            UserRole::EMPLOYEE => $this->employeeDashboard($user),
        };
    }

    /**
     * User Dashboard
     */
    public function userDashboard($user = null)
    {
        $user = $user ?? Auth::guard('aurum')->user();
        $userId = $user->id;
        $wallet = \DB::table('aurum_wallets')->where('aurum_user_id', $userId)->first();
        $openTrades = \DB::table('aurum_virtual_trades')->where('aurum_user_id', $userId)->where('status', 'open')->get();
        $floatingPnl = $openTrades->sum('floating_pnl_usc');
        $todayPnl = \DB::table('aurum_virtual_trades')->where('aurum_user_id', $userId)->whereIn('status', ['closed_tp', 'closed_sl', 'closed_manual'])->whereDate('closed_at', today())->sum('net_pnl_usc');
        $todayTrades = \DB::table('aurum_virtual_trades')->where('aurum_user_id', $userId)->whereIn('status', ['closed_tp', 'closed_sl', 'closed_manual'])->whereDate('closed_at', today())->count();
        $totalTrades = \DB::table('aurum_virtual_trades')->where('aurum_user_id', $userId)->whereIn('status', ['closed_tp', 'closed_sl', 'closed_manual', 'closed_admin', 'closed_margin_call'])->count();
        $wins = \DB::table('aurum_virtual_trades')->where('aurum_user_id', $userId)->whereIn('status', ['closed_tp', 'closed_sl', 'closed_manual', 'closed_admin', 'closed_margin_call'])->where('net_pnl_usc', '>', 0)->count();
        $winRate = $totalTrades > 0 ? round(($wins / $totalTrades) * 100, 1) : 0;
        $settings = \DB::table('aurum_user_trade_settings')->where('aurum_user_id', $userId)->first();
        $currentPrice = \DB::table('aurum_mt5_ticks')->orderBy('id', 'desc')->first();
        $recentTrades = \DB::table('aurum_virtual_trades')->where('aurum_user_id', $userId)->whereIn('status', ['closed_tp', 'closed_sl', 'closed_manual'])->orderBy('closed_at', 'desc')->limit(5)->get();
        $unreadNotifications = \DB::table('aurum_notifications')->where('aurum_user_id', $userId)->where('is_read', 0)->count();
        $todaySignals = \DB::table('aurum_signals')->whereDate('created_at', today())->count();
        return view('app.dashboards.user', compact('user', 'wallet', 'openTrades', 'floatingPnl', 'todayPnl', 'todayTrades', 'totalTrades', 'wins', 'winRate', 'settings', 'currentPrice', 'recentTrades', 'unreadNotifications', 'todaySignals'));
    }

    /**
     * Agent Dashboard
     */
    public function agentDashboard($user = null)
    {
        $user = $user ?? Auth::guard('aurum')->user();
        
        return view('app.dashboards.agent', [
            'user' => $user,
            'stats' => [
                'lifetime_earnings' => 0,
                'this_month' => 0,
                'pending_payout' => 0,
                'active_referrals' => 0,
            ],
        ]);
    }

    /**
     * Employee Dashboard
     */
    public function employeeDashboard($user = null)
    {
        $user = $user ?? Auth::guard('aurum')->user();
        
        return view('app.dashboards.employee', [
            'user' => $user,
            'stats' => [
                'department' => 'Operations',
                'tasks_today' => 0,
                'issues_resolved' => 0,
                'pending_kyc' => 0,
            ],
        ]);
    }

    /**
     * Admin Dashboard
     */
    public function adminDashboard($user = null)
    {
        $user = $user ?? Auth::guard('aurum')->user();
        
        return view('app.dashboards.admin', [
            'user' => $user,
            'stats' => [
                'total_users' => \App\Models\AurumUser::count(),
                'active_users' => \App\Models\AurumUser::where('status', 'active')->count(),
                'today_signups' => \App\Models\AurumUser::whereDate('created_at', today())->count(),
                'pool_size_usc' => 0,
                'today_pnl_usdt' => 0,
                'active_signals' => 0,
            ],
        ]);
    }
}
