<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class SystemMonitorService
{
    /**
     * Capture current system snapshot
     */
    public function captureSnapshot(): int
    {
        // User metrics
        $totalUsers = DB::table('aurum_users')->whereNull('deleted_at')->count();
        $loggedInNow = DB::table('aurum_users')
            ->whereNull('deleted_at')
            ->where('last_login_at', '>=', now()->subMinutes(15))
            ->count();
        $activeUsers5Min = DB::table('aurum_audit_logs')
            ->whereNotNull('actor_user_id')
            ->where('created_at', '>=', now()->subMinutes(5))
            ->distinct('actor_user_id')
            ->count('actor_user_id');
        
        // Trading metrics
        $openTrades = DB::table('aurum_virtual_trades')->where('status', 'open')->count();
        $pendingOrders = DB::table('aurum_user_trade_orders')->where('status', 'pending')->count();
        $tradesLastHour = DB::table('aurum_virtual_trades')
            ->where('created_at', '>=', now()->subHour())
            ->count();
        $floatingPnl = DB::table('aurum_virtual_trades')
            ->where('status', 'open')
            ->sum('floating_pnl_usc');
        $volumeLastHour = DB::table('aurum_virtual_trades')
            ->where('created_at', '>=', now()->subHour())
            ->sum('margin_locked_usc');
        
        // P2P metrics
        $activeP2P = DB::table('aurum_p2p_offers')->where('status', 'open')->count();
        $p2pEscrow = DB::table('aurum_p2p_trades')
            ->whereIn('status', ['initiated', 'payment_pending', 'payment_marked', 'in_dispute'])
            ->count();
        $p2pCompletedToday = DB::table('aurum_p2p_trades')
            ->where('status', 'completed')
            ->whereDate('completed_at', today())
            ->count();
        
        // Wallet metrics
        $totalBalance = DB::table('aurum_wallets')->sum('balance_usc');
        $totalLocked = DB::table('aurum_wallets')->sum('locked_usc');
        
        // System metrics
        $tickRate = DB::table('aurum_mt5_ticks')
            ->where('received_at', '>=', now()->subMinute())
            ->count();
        $errorCount5Min = DB::table('aurum_api_logs')
            ->where('created_at', '>=', now()->subMinutes(5))
            ->where('status_code', '>=', 500)
            ->count();
        $avgResponseMs = DB::table('aurum_api_logs')
            ->where('created_at', '>=', now()->subMinutes(5))
            ->avg('response_time_ms') ?? 0;
        $dbQueriesCount = DB::table('aurum_api_logs')
            ->where('created_at', '>=', now()->subMinutes(5))
            ->sum('db_query_count');
        
        return DB::table('aurum_system_metrics')->insertGetId([
            'captured_at' => now(),
            'active_users_5min' => $activeUsers5Min,
            'total_users' => $totalUsers,
            'logged_in_now' => $loggedInNow,
            'open_trades' => $openTrades,
            'pending_orders' => $pendingOrders,
            'trades_last_hour' => $tradesLastHour,
            'floating_pnl_total_usc' => $floatingPnl,
            'volume_last_hour_usc' => $volumeLastHour,
            'active_p2p_offers' => $activeP2P,
            'p2p_in_escrow' => $p2pEscrow,
            'p2p_completed_today' => $p2pCompletedToday,
            'total_balance_usc' => $totalBalance,
            'total_locked_usc' => $totalLocked,
            'tick_rate_per_min' => $tickRate,
            'avg_api_response_ms' => round($avgResponseMs, 2),
            'error_count_5min' => $errorCount5Min,
            'db_query_count_5min' => $dbQueriesCount ?? 0,
        ]);
    }
    
    /**
     * Get live stats (real-time queries)
     */
    public function getLiveStats(): array
    {
        return [
            'users' => [
                'total' => DB::table('aurum_users')->whereNull('deleted_at')->count(),
                'kyc_verified' => DB::table('aurum_users')->where('is_kyc_verified', 1)->count(),
                'logged_in_now' => DB::table('aurum_users')
                    ->where('last_login_at', '>=', now()->subMinutes(15))
                    ->count(),
                'active_today' => DB::table('aurum_audit_logs')
                    ->whereNotNull('actor_user_id')
                    ->whereDate('created_at', today())
                    ->distinct('actor_user_id')
                    ->count('actor_user_id'),
            ],
            'trades' => [
                'open' => DB::table('aurum_virtual_trades')->where('status', 'open')->count(),
                'pending' => DB::table('aurum_user_trade_orders')->where('status', 'pending')->count(),
                'today_total' => DB::table('aurum_virtual_trades')->whereDate('opened_at', today())->count(),
                'today_volume' => DB::table('aurum_virtual_trades')->whereDate('opened_at', today())->sum('margin_locked_usc'),
                'floating_pnl' => DB::table('aurum_virtual_trades')->where('status', 'open')->sum('floating_pnl_usc'),
                'today_pnl' => DB::table('aurum_virtual_trades')
                    ->where('status', '!=', 'open')
                    ->whereDate('closed_at', today())
                    ->sum('net_pnl_usc'),
            ],
            'p2p' => [
                'active_offers' => DB::table('aurum_p2p_offers')->where('status', 'open')->count(),
                'in_escrow' => DB::table('aurum_p2p_trades')
                    ->whereIn('status', ['initiated', 'payment_pending', 'payment_marked'])
                    ->count(),
                'disputes' => DB::table('aurum_p2p_trades')->where('status', 'in_dispute')->count(),
                'completed_today' => DB::table('aurum_p2p_trades')
                    ->where('status', 'completed')
                    ->whereDate('completed_at', today())
                    ->count(),
            ],
            'wallets' => [
                'total_usc' => DB::table('aurum_wallets')->sum('balance_usc'),
                'locked_usc' => DB::table('aurum_wallets')->sum('locked_usc'),
                'count' => DB::table('aurum_wallets')->count(),
            ],
            'mt5' => [
                'last_tick_seconds_ago' => $this->getLastTickAge(),
                'ticks_last_min' => DB::table('aurum_mt5_ticks')
                    ->where('received_at', '>=', now()->subMinute())
                    ->count(),
                'ticks_last_hour' => DB::table('aurum_mt5_ticks')
                    ->where('received_at', '>=', now()->subHour())
                    ->count(),
            ],
            'system' => [
                'errors_5min' => DB::table('aurum_api_logs')
                    ->where('created_at', '>=', now()->subMinutes(5))
                    ->where('status_code', '>=', 500)
                    ->count(),
                'requests_last_hour' => DB::table('aurum_api_logs')
                    ->where('created_at', '>=', now()->subHour())
                    ->count(),
                'avg_response_ms' => round(DB::table('aurum_api_logs')
                    ->where('created_at', '>=', now()->subHour())
                    ->avg('response_time_ms') ?? 0, 2),
                'active_alerts' => DB::table('aurum_system_alerts')
                    ->where('is_resolved', 0)
                    ->count(),
            ],
        ];
    }
    
    /**
     * Get last tick age in seconds
     */
    private function getLastTickAge(): int
    {
        $tick = DB::table('aurum_mt5_ticks')->orderBy('id', 'desc')->first();
        if (!$tick) return 999999;
        return (int)abs(now()->diffInSeconds(\Carbon\Carbon::parse($tick->received_at)));
    }
    
    /**
     * Get historical metrics (last N hours)
     */
    public function getHistoricalMetrics(int $hours = 24): array
    {
        return DB::table('aurum_system_metrics')
            ->where('captured_at', '>=', now()->subHours($hours))
            ->orderBy('captured_at', 'asc')
            ->get()
            ->toArray();
    }
    
    /**
     * Check thresholds and create alerts
     */
    public function checkThresholds(): array
    {
        $alerts = [];
        $stats = $this->getLiveStats();
        
        // MT5 disconnect alert
        if ($stats['mt5']['last_tick_seconds_ago'] > 300 && $stats['mt5']['last_tick_seconds_ago'] < 999999) {
            $alerts[] = $this->createAlert(
                'mt5_disconnect',
                'critical',
                'MT5 EA Offline',
                'No ticks received for ' . $stats['mt5']['last_tick_seconds_ago'] . ' seconds',
                ['seconds' => $stats['mt5']['last_tick_seconds_ago']]
            );
        }
        
        // High error rate
        if ($stats['system']['errors_5min'] > 10) {
            $alerts[] = $this->createAlert(
                'high_errors',
                'warning',
                'High Error Rate',
                $stats['system']['errors_5min'] . ' errors in last 5 minutes',
                ['count' => $stats['system']['errors_5min']]
            );
        }
        
        // Slow response
        if ($stats['system']['avg_response_ms'] > 2000) {
            $alerts[] = $this->createAlert(
                'slow_response',
                'warning',
                'Slow API Response',
                'Avg response time: ' . $stats['system']['avg_response_ms'] . 'ms',
                ['avg_ms' => $stats['system']['avg_response_ms']]
            );
        }
        
        // High open trades
        if ($stats['trades']['open'] > 50) {
            $alerts[] = $this->createAlert(
                'high_open_trades',
                'info',
                'High Trading Activity',
                $stats['trades']['open'] . ' open trades',
                ['count' => $stats['trades']['open']]
            );
        }
        
        // P2P disputes
        if ($stats['p2p']['disputes'] > 0) {
            $alerts[] = $this->createAlert(
                'p2p_disputes',
                'warning',
                'Open P2P Disputes',
                $stats['p2p']['disputes'] . ' disputes need attention',
                ['count' => $stats['p2p']['disputes']]
            );
        }
        
        return $alerts;
    }
    
    /**
     * Create alert (avoid duplicates within 1 hour)
     */
    private function createAlert(string $type, string $severity, string $title, string $message, array $metadata = []): int
    {
        $existing = DB::table('aurum_system_alerts')
            ->where('alert_type', $type)
            ->where('is_resolved', 0)
            ->where('created_at', '>=', now()->subHour())
            ->first();
        
        if ($existing) return $existing->id;
        
        return DB::table('aurum_system_alerts')->insertGetId([
            'alert_type' => $type,
            'severity' => $severity,
            'title' => $title,
            'message' => $message,
            'metadata' => json_encode($metadata),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
    
    /**
     * Get active alerts
     */
    public function getActiveAlerts(): array
    {
        return DB::table('aurum_system_alerts')
            ->where('is_resolved', 0)
            ->orderBy('severity', 'desc')
            ->orderBy('created_at', 'desc')
            ->limit(20)
            ->get()
            ->toArray();
    }
    
    /**
     * Resolve alert
     */
    public function resolveAlert(int $alertId): bool
    {
        return DB::table('aurum_system_alerts')
            ->where('id', $alertId)
            ->update([
                'is_resolved' => 1,
                'resolved_at' => now(),
                'updated_at' => now(),
            ]) > 0;
    }
}
