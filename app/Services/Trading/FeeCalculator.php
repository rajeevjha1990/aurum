<?php

namespace App\Services\Trading;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class FeeCalculator
{
    // Fee rates (configurable in config/fees.php)
    const PROFIT_FEE_PERCENT = 10.0;
    const LOSS_FEE_PERCENT = 2.0;
    const AGENT_COMMISSION_PERCENT = 40.0;
    const TDS_PERCENT = 5.0;
    
    /**
     * Calculate fee for a closed trade
     * Called when a trade closes (TP/SL/manual)
     */
    public function calculateForTrade(int $closedTradeId): array
    {
        $trade = DB::table('aurum_mt5_closed_trades')->find($closedTradeId);
        if (!$trade) {
            return ['error' => 'Trade not found'];
        }
        
        $netPnlUsdt = (float)$trade->net_pnl;
        $netPnlUsc = (int)round($netPnlUsdt * 100); // Convert to USC (cents)
        
        $isProfit = $netPnlUsc > 0;
        $feePercent = $isProfit ? self::PROFIT_FEE_PERCENT : self::LOSS_FEE_PERCENT;
        
        // For profit fee: only charged above HWM
        $hwmCheckPassed = true;
        $hwmAtCharge = null;
        
        if ($isProfit) {
            // Get current HWM (admin user for now · Phase 13 will link to pool members)
            $adminUser = DB::table('aurum_users')->where('role', 'admin')->first();
            if ($adminUser) {
                $hwmAtCharge = $this->getCurrentHwm($adminUser->id);
                
                // For now · always charge profit fee
                // Real logic: check if balance exceeds HWM
                $hwmCheckPassed = true;
            }
        }
        
        $baseAmountUsc = abs($netPnlUsc);
        $feeAmountUsc = (int)round($baseAmountUsc * $feePercent / 100);
        
        // Agent commission
        $agentCommissionUsc = (int)round($feeAmountUsc * self::AGENT_COMMISSION_PERCENT / 100);
        $adminShareUsc = $feeAmountUsc - $agentCommissionUsc;
        
        return [
            'trade_id' => $closedTradeId,
            'mt5_ticket' => $trade->mt5_ticket,
            'is_profit' => $isProfit,
            'net_pnl_usdt' => $netPnlUsdt,
            'net_pnl_usc' => $netPnlUsc,
            'base_amount_usc' => $baseAmountUsc,
            'fee_percent' => $feePercent,
            'fee_amount_usc' => $feeAmountUsc,
            'fee_amount_usdt' => $feeAmountUsc / 100,
            'agent_commission_usc' => $agentCommissionUsc,
            'admin_share_usc' => $adminShareUsc,
            'hwm_at_charge_usc' => $hwmAtCharge,
            'hwm_check_passed' => $hwmCheckPassed,
        ];
    }
    
    /**
     * Get current HWM for user
     */
    public function getCurrentHwm(int $userId): int
    {
        $hwm = DB::table('aurum_hwm_records')
            ->where('aurum_user_id', $userId)
            ->orderBy('id', 'desc')
            ->first();
        
        return $hwm ? (int)$hwm->new_hwm_usc : 0;
    }
    
    /**
     * Update HWM for user (when profit pushes above)
     */
    public function updateHwm(int $userId, int $newBalanceUsc, ?int $tradeId = null): void
    {
        $currentHwm = $this->getCurrentHwm($userId);
        
        if ($newBalanceUsc > $currentHwm) {
            DB::table('aurum_hwm_records')->insert([
                'aurum_user_id' => $userId,
                'previous_hwm_usc' => $currentHwm,
                'new_hwm_usc' => $newBalanceUsc,
                'change_usc' => $newBalanceUsc - $currentHwm,
                'trade_id' => null, // aurum_trades reference (not mt5)
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
    
    /**
     * Process fee for closed trade (full workflow)
     */
    public function processFeeForTrade(int $closedTradeId, ?int $userId = null): array
    {
        $calc = $this->calculateForTrade($closedTradeId);
        
        if (isset($calc['error'])) {
            return $calc;
        }
        
        // For now · use admin user as default (Phase 13 will use pool members)
        if (!$userId) {
            $adminUser = DB::table('aurum_users')->where('role', 'admin')->first();
            $userId = $adminUser ? $adminUser->id : null;
        }
        
        if (!$userId) {
            return ['error' => 'No user to charge fee'];
        }
        
        // Record fee
        $feeRef = 'FEE' . strtoupper(Str::random(10));
        $trade = DB::table('aurum_mt5_closed_trades')->find($closedTradeId);
        
        $feeId = DB::table('aurum_fees')->insertGetId([
            'reference' => $feeRef,
            'aurum_user_id' => $userId,
            'trade_id' => null, // aurum_trades reference (Phase 13)
            'fee_type' => $calc['is_profit'] ? 'profit_fee' : 'loss_fee',
            'base_amount_usc' => $calc['base_amount_usc'],
            'fee_percent' => $calc['fee_percent'],
            'fee_amount_usc' => $calc['fee_amount_usc'],
            'hwm_at_charge_usc' => $calc['hwm_at_charge_usc'],
            'was_above_hwm' => $calc['hwm_check_passed'],
            'agent_commission_usc' => $calc['agent_commission_usc'],
            'admin_share_usc' => $calc['admin_share_usc'],
            'status' => 'collected',
            'metadata' => json_encode([
                'mt5_ticket' => $calc['mt5_ticket'],
                'closed_trade_id' => $closedTradeId,
            ]),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        
        // Check if user has referrer (agent)
        $user = DB::table('aurum_users')->find($userId);
        $commissionId = null;
        
        if ($user && $user->referred_by_user_id && $calc['agent_commission_usc'] > 0) {
            // Verify referrer is agent
            $agent = DB::table('aurum_users')
                ->where('id', $user->referred_by_user_id)
                ->where('role', 'agent')
                ->first();
            
            if ($agent) {
                $commissionRef = 'COM' . strtoupper(Str::random(10));
                $commissionId = DB::table('aurum_commissions')->insertGetId([
                    'reference' => $commissionRef,
                    'agent_user_id' => $agent->id,
                    'referred_user_id' => $userId,
                    'fee_id' => $feeId,
                    'base_fee_usc' => $calc['fee_amount_usc'],
                    'commission_percent' => self::AGENT_COMMISSION_PERCENT,
                    'commission_usc' => $calc['agent_commission_usc'],
                    'status' => 'available',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
        
        return array_merge($calc, [
            'fee_id' => $feeId,
            'fee_reference' => $feeRef,
            'commission_id' => $commissionId,
        ]);
    }
    
    /**
     * Stats: Total fees collected
     */
    public function getStats(): array
    {
        return [
            'total_fees_collected' => DB::table('aurum_fees')->sum('fee_amount_usc'),
            'profit_fees' => DB::table('aurum_fees')->where('fee_type', 'profit_fee')->sum('fee_amount_usc'),
            'loss_fees' => DB::table('aurum_fees')->where('fee_type', 'loss_fee')->sum('fee_amount_usc'),
            'total_commissions' => DB::table('aurum_commissions')->sum('commission_usc'),
            'paid_commissions' => DB::table('aurum_commissions')->where('status', 'paid_out')->sum('commission_usc'),
            'pending_commissions' => DB::table('aurum_commissions')->whereIn('status', ['available', 'pending'])->sum('commission_usc'),
            'fees_today' => DB::table('aurum_fees')->whereDate('created_at', today())->sum('fee_amount_usc'),
            'fees_count' => DB::table('aurum_fees')->count(),
            'commissions_count' => DB::table('aurum_commissions')->count(),
        ];
    }
}
