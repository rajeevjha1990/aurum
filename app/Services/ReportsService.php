<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class ReportsService
{
    /**
     * Platform overview · admin dashboard
     */
    public function getPlatformOverview(?string $from = null, ?string $to = null): array
    {
        $from = $from ?? now()->subDays(30)->toDateString();
        $to = $to ?? now()->toDateString();
        
        return [
            'date_range' => ['from' => $from, 'to' => $to],
            
            // Users
            'users' => [
                'total' => DB::table('aurum_users')->count(),
                'new_in_range' => DB::table('aurum_users')->whereBetween('created_at', [$from, $to])->count(),
                'kyc_verified' => DB::table('aurum_users')->where('is_kyc_verified', 1)->count(),
                'active_traders' => DB::table('aurum_virtual_trades')->distinct('aurum_user_id')->count('aurum_user_id'),
            ],
            
            // Trades
            'trades' => [
                'total_virtual' => DB::table('aurum_virtual_trades')->whereBetween('created_at', [$from, $to])->count(),
                'open' => DB::table('aurum_virtual_trades')->where('status', 'open')->count(),
                'closed' => DB::table('aurum_virtual_trades')->where('status', '!=', 'open')->whereBetween('closed_at', [$from, $to])->count(),
                'total_volume_usc' => DB::table('aurum_virtual_trades')->whereBetween('created_at', [$from, $to])->sum('margin_locked_usc'),
                'total_pnl_usc' => DB::table('aurum_virtual_trades')->where('status', '!=', 'open')->whereBetween('closed_at', [$from, $to])->sum('net_pnl_usc'),
                'platform_fees_usc' => DB::table('aurum_virtual_trades')->whereBetween('closed_at', [$from, $to])->sum('fee_usc'),
            ],
            
            // P2P
            'p2p' => [
                'total_offers' => DB::table('aurum_p2p_offers')->whereBetween('created_at', [$from, $to])->count(),
                'total_trades' => DB::table('aurum_p2p_trades')->whereBetween('created_at', [$from, $to])->count(),
                'completed_trades' => DB::table('aurum_p2p_trades')->where('status', 'completed')->whereBetween('completed_at', [$from, $to])->count(),
                'total_volume_usc' => DB::table('aurum_p2p_trades')->where('status', 'completed')->whereBetween('completed_at', [$from, $to])->sum('amount_usc'),
                'total_inr_paise' => DB::table('aurum_p2p_trades')->where('status', 'completed')->whereBetween('completed_at', [$from, $to])->sum('total_inr_paise'),
                'disputes_raised' => DB::table('aurum_p2p_disputes')->whereBetween('created_at', [$from, $to])->count(),
            ],
            
            // Wallets
            'wallets' => [
                'total_balance_usc' => DB::table('aurum_wallets')->sum('balance_usc'),
                'total_locked_usc' => DB::table('aurum_wallets')->sum('locked_usc'),
                'total_users_with_wallet' => DB::table('aurum_wallets')->count(),
            ],
            
            // KYC
            'kyc' => [
                'submissions_in_range' => DB::table('aurum_kyc_submissions')->whereBetween('created_at', [$from, $to])->count(),
                'pending' => DB::table('aurum_kyc_submissions')->where('status', 'pending')->count(),
                'approved' => DB::table('aurum_kyc_submissions')->where('status', 'approved')->whereBetween('reviewed_at', [$from, $to])->count(),
                'rejected' => DB::table('aurum_kyc_submissions')->where('status', 'rejected')->whereBetween('reviewed_at', [$from, $to])->count(),
            ],
            
            // TDS
            'tds' => [
                'total_records' => DB::table('aurum_tds_calculations')->whereBetween('created_at', [$from, $to])->count(),
                'total_tds_usc' => DB::table('aurum_tds_calculations')->whereBetween('created_at', [$from, $to])->sum('tds_amount_usc'),
                'paid_to_govt' => DB::table('aurum_tds_calculations')->where('status', 'paid_to_govt')->sum('tds_amount_usc'),
                'pending_govt_payment' => DB::table('aurum_tds_calculations')->where('status', '!=', 'paid_to_govt')->sum('tds_amount_usc'),
            ],
            
            // Support
            'support' => [
                'tickets_total' => DB::table('aurum_support_tickets')->whereBetween('created_at', [$from, $to])->count(),
                'tickets_open' => DB::table('aurum_support_tickets')->whereIn('status', ['open', 'in_progress'])->count(),
                'tickets_resolved' => DB::table('aurum_support_tickets')->where('status', 'resolved')->whereBetween('resolved_at', [$from, $to])->count(),
            ],
        ];
    }
    
    /**
     * User personal P&L report
     */
    public function getUserPnlReport(int $userId, ?string $from = null, ?string $to = null): array
    {
        $from = $from ?? now()->subDays(30)->toDateString();
        $to = $to ?? now()->toDateString();
        
        $trades = DB::table('aurum_virtual_trades')
            ->where('aurum_user_id', $userId)
            ->where('status', '!=', 'open')
            ->whereBetween('closed_at', [$from, $to])
            ->get();
        
        $totalTrades = $trades->count();
        $wins = $trades->where('net_pnl_usc', '>', 0)->count();
        $losses = $trades->where('net_pnl_usc', '<', 0)->count();
        $totalPnl = $trades->sum('net_pnl_usc');
        $totalFees = $trades->sum('fee_usc');
        $totalProfit = $trades->where('net_pnl_usc', '>', 0)->sum('net_pnl_usc');
        $totalLoss = abs($trades->where('net_pnl_usc', '<', 0)->sum('net_pnl_usc'));
        
        return [
            'date_range' => ['from' => $from, 'to' => $to],
            'summary' => [
                'total_trades' => $totalTrades,
                'wins' => $wins,
                'losses' => $losses,
                'win_rate' => $totalTrades > 0 ? round(($wins / $totalTrades) * 100, 2) : 0,
                'total_pnl_usc' => $totalPnl,
                'total_profit_usc' => $totalProfit,
                'total_loss_usc' => $totalLoss,
                'total_fees_usc' => $totalFees,
                'avg_win_usc' => $wins > 0 ? round($totalProfit / $wins) : 0,
                'avg_loss_usc' => $losses > 0 ? round($totalLoss / $losses) : 0,
                'profit_factor' => $totalLoss > 0 ? round($totalProfit / $totalLoss, 2) : 0,
            ],
            'trades' => $trades,
        ];
    }
    
    /**
     * Tax statement (Indian FY)
     */
    public function getTaxStatement(int $userId, string $financialYear): array
    {
        // FY format: 2025-2026 means Apr 2025 - Mar 2026
        [$fyStart, $fyEnd] = explode('-', $financialYear);
        $from = $fyStart . '-04-01';
        $to = $fyEnd . '-03-31';
        
        // P&L
        $tradingPnl = DB::table('aurum_virtual_trades')
            ->where('aurum_user_id', $userId)
            ->where('status', '!=', 'open')
            ->whereBetween('closed_at', [$from, $to])
            ->sum('net_pnl_usc');
        
        // TDS deducted
        $tdsDeducted = DB::table('aurum_tds_calculations')
            ->where('aurum_user_id', $userId)
            ->where('financial_year', $financialYear)
            ->sum('tds_amount_usc');
        
        // Deposits + withdrawals
        $deposits = DB::table('aurum_wallet_transactions')
            ->where('aurum_user_id', $userId)
            ->where('type', 'credit')
            ->where('source', 'deposit')
            ->whereBetween('created_at', [$from, $to])
            ->sum('amount_usc');
        
        $withdrawals = DB::table('aurum_wallet_transactions')
            ->where('aurum_user_id', $userId)
            ->where('type', 'debit')
            ->where('source', 'withdrawal')
            ->whereBetween('created_at', [$from, $to])
            ->sum('amount_usc');
        
        return [
            'financial_year' => $financialYear,
            'date_range' => ['from' => $from, 'to' => $to],
            'trading_pnl_usc' => $tradingPnl,
            'trading_pnl_usd' => round($tradingPnl / 100, 2),
            'tds_deducted_usc' => $tdsDeducted,
            'tds_deducted_usd' => round($tdsDeducted / 100, 2),
            'deposits_usc' => $deposits,
            'withdrawals_usc' => $withdrawals,
            'net_movement_usc' => $deposits - $withdrawals,
        ];
    }
    
    /**
     * Export trades to CSV string
     */
    public function exportTradesCsv(int $userId, ?string $from = null, ?string $to = null): string
    {
        $from = $from ?? now()->subYear()->toDateString();
        $to = $to ?? now()->toDateString();
        
        $trades = DB::table('aurum_virtual_trades')
            ->where('aurum_user_id', $userId)
            ->whereBetween('created_at', [$from, $to])
            ->orderBy('opened_at', 'desc')
            ->get();
        
        $csv = "Reference,Type,Symbol,Lot,Entry,Exit,P&L (USC),Fee (USC),Net P&L (USC),Status,Opened,Closed\n";
        
        foreach ($trades as $t) {
            $csv .= sprintf(
                "%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,%s\n",
                $t->reference,
                strtoupper($t->trade_type),
                $t->symbol,
                $t->lot_size,
                $t->entry_price,
                $t->exit_price ?? '',
                $t->pnl_usc,
                $t->fee_usc,
                $t->net_pnl_usc,
                str_replace('_', ' ', $t->status),
                $t->opened_at,
                $t->closed_at ?? ''
            );
        }
        
        return $csv;
    }
    
    /**
     * Daily volume chart data
     */
    public function getDailyVolume(int $days = 30): array
    {
        $data = DB::table('aurum_virtual_trades')
            ->select(DB::raw('DATE(opened_at) as date'), DB::raw('count(*) as count'), DB::raw('sum(margin_locked_usc) as volume'))
            ->where('opened_at', '>=', now()->subDays($days))
            ->groupBy('date')
            ->orderBy('date')
            ->get();
        
        return $data->toArray();
    }
}
