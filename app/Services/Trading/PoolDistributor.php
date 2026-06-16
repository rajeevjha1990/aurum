<?php

namespace App\Services\Trading;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Exception;

class PoolDistributor
{
    private WalletService $walletService;
    private PoolManager $poolManager;
    
    // Fee rates (consistent with FeeCalculator)
    const PROFIT_FEE_PERCENT = 10.0;
    const LOSS_FEE_PERCENT = 2.0;
    const AGENT_COMMISSION_PERCENT = 40.0;
    
    public function __construct()
    {
        $this->walletService = new WalletService();
        $this->poolManager = new PoolManager($this->walletService);
    }
    
    /**
     * Distribute a closed pool trade P&L to all members
     * 
     * Algorithm:
     *   1. Get trade P&L (net after broker swap/commission)
     *   2. For each active member:
     *      a. Calculate their share of P&L (proportional)
     *      b. Apply fee (10% profit / 2% loss)
     *      c. Net amount to member wallet
     *      d. Record transaction
     *      e. Update member balance
     *      f. Check HWM
     *      g. Trigger agent commission if applicable
     *   3. Update pool totals
     */
    public function distributeTradePnl(int $poolId, int $closedTradeId): array
    {
        $pool = DB::table('aurum_pools')->find($poolId);
        if (!$pool) return ['error' => 'Pool not found'];
        
        $trade = DB::table('aurum_mt5_closed_trades')->find($closedTradeId);
        if (!$trade) return ['error' => 'Trade not found'];
        
        $members = DB::table('aurum_pool_members')
            ->where('pool_id', $poolId)
            ->where('status', 'active')
            ->get();
        
        if ($members->isEmpty()) {
            return ['error' => 'No active members in pool'];
        }
        
        // Total trade P&L in USC (cents)
        $totalPnlUsc = (int)round((float)$trade->net_pnl * 100);
        $isProfit = $totalPnlUsc > 0;
        
        // Validate share percentages sum to ~100
        $totalShare = $members->sum('share_percent');
        if (abs($totalShare - 100.0) > 0.5) {
            // Recalculate shares before distributing
            $this->poolManager->recalculateShares($poolId);
            $members = DB::table('aurum_pool_members')
                ->where('pool_id', $poolId)
                ->where('status', 'active')
                ->get();
        }
        
        DB::beginTransaction();
        try {
            $distributions = [];
            $totalFeesCollected = 0;
            $totalDistributed = 0;
            
            foreach ($members as $member) {
                $sharePercent = (float)$member->share_percent;
                if ($sharePercent <= 0) continue;
                
                // Member's share of P&L
                $memberPnlUsc = (int)round($totalPnlUsc * $sharePercent / 100);
                
                // Calculate fee
                $feeRate = $isProfit ? self::PROFIT_FEE_PERCENT : self::LOSS_FEE_PERCENT;
                $memberFeeUsc = (int)round(abs($memberPnlUsc) * $feeRate / 100);
                
                // Net amount to member
                $netToMemberUsc = $isProfit 
                    ? $memberPnlUsc - $memberFeeUsc
                    : $memberPnlUsc - $memberFeeUsc; // For loss: negative pnl - fee (more negative)
                
                // Update member pool balance
                $newMemberBalance = (int)$member->current_balance_usc + $netToMemberUsc;
                
                DB::table('aurum_pool_members')
                    ->where('id', $member->id)
                    ->update([
                        'current_balance_usc' => max(0, $newMemberBalance),
                        'total_pnl_usc' => DB::raw('total_pnl_usc + ' . $netToMemberUsc),
                        'updated_at' => now(),
                    ]);
                
                // Record fee in aurum_fees table
                $feeRef = 'FEE' . strtoupper(Str::random(10));
                $feeId = DB::table('aurum_fees')->insertGetId([
                    'reference' => $feeRef,
                    'aurum_user_id' => $member->aurum_user_id,
                    'trade_id' => null, // aurum_trades reference · using metadata for mt5_ticket
                    'fee_type' => $isProfit ? 'profit_fee' : 'loss_fee',
                    'base_amount_usc' => abs($memberPnlUsc),
                    'fee_percent' => $feeRate,
                    'fee_amount_usc' => $memberFeeUsc,
                    'agent_commission_usc' => 0, // calculated below
                    'admin_share_usc' => $memberFeeUsc,
                    'status' => 'collected',
                    'metadata' => json_encode([
                        'pool_id' => $poolId,
                        'closed_trade_id' => $closedTradeId,
                        'mt5_ticket' => $trade->mt5_ticket,
                        'share_percent' => $sharePercent,
                    ]),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                
                // Check for agent commission
                $user = DB::table('aurum_users')->find($member->aurum_user_id);
                $agentCommissionUsc = 0;
                
                if ($user && $user->referred_by_user_id && $memberFeeUsc > 0) {
                    $agent = DB::table('aurum_users')
                        ->where('id', $user->referred_by_user_id)
                        ->where('role', 'agent')
                        ->first();
                    
                    if ($agent) {
                        $agentCommissionUsc = (int)round($memberFeeUsc * self::AGENT_COMMISSION_PERCENT / 100);
                        
                        DB::table('aurum_commissions')->insert([
                            'reference' => 'COM' . strtoupper(Str::random(10)),
                            'agent_user_id' => $agent->id,
                            'referred_user_id' => $member->aurum_user_id,
                            'fee_id' => $feeId,
                            'base_fee_usc' => $memberFeeUsc,
                            'commission_percent' => self::AGENT_COMMISSION_PERCENT,
                            'commission_usc' => $agentCommissionUsc,
                            'status' => 'available',
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                        
                        // Update fee record with commission
                        DB::table('aurum_fees')
                            ->where('id', $feeId)
                            ->update([
                                'agent_commission_usc' => $agentCommissionUsc,
                                'admin_share_usc' => $memberFeeUsc - $agentCommissionUsc,
                            ]);
                    }
                }
                
                // HWM check
                if ($isProfit && $newMemberBalance > (int)$member->current_balance_usc) {
                    DB::table('aurum_hwm_records')->insert([
                        'aurum_user_id' => $member->aurum_user_id,
                        'previous_hwm_usc' => (int)$member->current_balance_usc,
                        'new_hwm_usc' => $newMemberBalance,
                        'change_usc' => $netToMemberUsc,
                        'trade_id' => null,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
                
                $totalFeesCollected += $memberFeeUsc;
                $totalDistributed += $netToMemberUsc;
                
                $distributions[] = [
                    'user_id' => $member->aurum_user_id,
                    'user_name' => $user ? $user->name : 'Unknown',
                    'share_percent' => $sharePercent,
                    'gross_pnl_usc' => $memberPnlUsc,
                    'fee_usc' => $memberFeeUsc,
                    'net_pnl_usc' => $netToMemberUsc,
                    'new_balance_usc' => $newMemberBalance,
                    'agent_commission_usc' => $agentCommissionUsc,
                ];
            }
            
            // Update pool totals
            DB::table('aurum_pools')
                ->where('id', $poolId)
                ->update([
                    'total_balance_usc' => DB::raw('total_balance_usc + ' . $totalDistributed),
                    'available_balance_usc' => DB::raw('available_balance_usc + ' . $totalDistributed),
                    'updated_at' => now(),
                ]);
            
            // Recalculate shares after distribution
            $this->poolManager->recalculateShares($poolId);
            
            DB::commit();
            
            return [
                'success' => true,
                'pool_id' => $poolId,
                'trade_ticket' => $trade->mt5_ticket,
                'total_pnl_usc' => $totalPnlUsc,
                'total_pnl_usdt' => round($totalPnlUsc / 100, 2),
                'total_fees_usc' => $totalFeesCollected,
                'total_fees_usdt' => round($totalFeesCollected / 100, 2),
                'is_profit' => $isProfit,
                'members_distributed' => count($distributions),
                'distributions' => $distributions,
            ];
            
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('Pool distribution failed: ' . $e->getMessage());
            return ['error' => $e->getMessage()];
        }
    }
    
    /**
     * Get distribution history for pool
     */
    public function getDistributionHistory(int $poolId, int $limit = 50): array
    {
        // Get fees with pool_id metadata
        $fees = DB::table('aurum_fees')
            ->whereRaw("JSON_EXTRACT(metadata, '$.pool_id') = ?", [$poolId])
            ->orderBy('id', 'desc')
            ->limit($limit)
            ->get();
        
        return $fees->toArray();
    }
}
