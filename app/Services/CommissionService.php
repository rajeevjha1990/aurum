<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Exception;

class CommissionService
{
    /**
     * Calculate and credit commission when a virtual trade closes
     * Called from closeVirtualTrade in UserTradeService
     */
    public function processTradeCommission(int $virtualTradeId): array
    {
        $vt = DB::table('aurum_virtual_trades')->find($virtualTradeId);
        if (!$vt) return ['error' => 'Trade not found'];
        if ($vt->status === 'open') return ['error' => 'Trade still open'];
        
        // Get the user who made the trade
        $user = DB::table('aurum_users')->find($vt->aurum_user_id);
        if (!$user) return ['error' => 'User not found'];
        
        // No referrer = no commission
        if (!$user->referred_by) return ['skipped' => 'No referrer'];
        
        $agent = DB::table('aurum_users')->find($user->referred_by);
        if (!$agent || $agent->role !== 'agent') {
            return ['skipped' => 'Referrer not an active agent'];
        }
        
        // Determine source type and platform fee
        $isWin = $vt->net_pnl_usc > 0;
        $sourceType = $isWin ? 'trade_win' : 'trade_loss';
        $platformFeeUsc = $vt->fee_usc ?? 0;
        
        if ($platformFeeUsc <= 0) return ['skipped' => 'No platform fee'];
        
        // Get active rule
        $rule = DB::table('aurum_commission_rules')
            ->where('source_type', $sourceType)
            ->where('is_active', 1)
            ->first();
        
        if (!$rule) return ['skipped' => 'No active rule'];
        
        // Calculate commission · 40% of platform fee
        $commissionUsc = (int) round($platformFeeUsc * ($rule->agent_percent / 100));
        
        if ($commissionUsc <= 0) return ['skipped' => 'Commission too small'];
        
        // Check if already processed (idempotent)
        $existing = DB::table('aurum_commission_ledger')
            ->where('source_id', $virtualTradeId)
            ->where('source_type', $sourceType)
            ->first();
        
        if ($existing) return ['skipped' => 'Already processed', 'commission_id' => $existing->id];
        
        DB::beginTransaction();
        try {
            $reference = 'COM' . strtoupper(Str::random(10));
            
            // Create ledger entry
            $ledgerId = DB::table('aurum_commission_ledger')->insertGetId([
                'reference' => $reference,
                'agent_user_id' => $agent->id,
                'referred_user_id' => $user->id,
                'source_type' => $sourceType,
                'source_reference' => $vt->reference,
                'source_id' => $virtualTradeId,
                'base_amount_usc' => $platformFeeUsc,
                'commission_percent' => $rule->agent_percent,
                'commission_usc' => $commissionUsc,
                'status' => 'credited', // Auto-credit
                'credited_at' => now(),
                'metadata' => json_encode([
                    'trade_pnl_usc' => $vt->net_pnl_usc,
                    'is_win' => $isWin,
                ]),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            
            AuditLogService::log('commission.credited', [
                'category' => 'wallet',
                'target_type' => 'commission_ledger',
                'target_id' => $ledgerId,
                'target_name' => $agent->name,
                'description' => sprintf('Commission credited: %d USC to %s · from %s trade #%d',
                    $commissionUsc, $agent->name, $sourceType, $virtualTradeId),
                'new_values' => [
                    'commission_usc' => $commissionUsc,
                    'base_fee_usc' => $platformFeeUsc,
                    'agent_id' => $agent->id,
                ],
                'severity' => 'info',
            ]);
            
            DB::commit();
            
            return [
                'success' => true,
                'commission_id' => $ledgerId,
                'commission_usc' => $commissionUsc,
                'agent_id' => $agent->id,
            ];
        } catch (Exception $e) {
            DB::rollBack();
            return ['error' => $e->getMessage()];
        }
    }
    
    /**
     * Get agent's commission summary
     */
    public function getAgentSummary(int $agentId): array
    {
        $base = DB::table('aurum_commission_ledger')->where('agent_user_id', $agentId);
        
        return [
            'total_earned_usc' => (clone $base)->whereIn('status', ['credited', 'paid'])->sum('commission_usc'),
            'pending_payout_usc' => (clone $base)->where('status', 'credited')->sum('commission_usc'),
            'paid_out_usc' => (clone $base)->where('status', 'paid')->sum('commission_usc'),
            'total_transactions' => (clone $base)->count(),
            'this_month_usc' => (clone $base)
                ->whereIn('status', ['credited', 'paid'])
                ->whereMonth('created_at', now()->month)
                ->whereYear('created_at', now()->year)
                ->sum('commission_usc'),
            'last_month_usc' => (clone $base)
                ->whereIn('status', ['credited', 'paid'])
                ->whereMonth('created_at', now()->subMonth()->month)
                ->whereYear('created_at', now()->subMonth()->year)
                ->sum('commission_usc'),
        ];
    }
    
    /**
     * Get agent's commission history
     */
    public function getAgentHistory(int $agentId, int $limit = 50): array
    {
        return DB::table('aurum_commission_ledger')
            ->leftJoin('aurum_users', 'aurum_commission_ledger.referred_user_id', '=', 'aurum_users.id')
            ->select(
                'aurum_commission_ledger.*',
                'aurum_users.name as referred_user_name'
            )
            ->where('aurum_commission_ledger.agent_user_id', $agentId)
            ->orderBy('aurum_commission_ledger.id', 'desc')
            ->limit($limit)
            ->get()
            ->toArray();
    }
    
    /**
     * Request payout
     */
    public function requestPayout(int $agentId, string $method = 'wallet_credit', ?int $bankAccountId = null): array
    {
        // Get all credited commissions
        $credited = DB::table('aurum_commission_ledger')
            ->where('agent_user_id', $agentId)
            ->where('status', 'credited')
            ->get();
        
        if ($credited->isEmpty()) return ['error' => 'No commission available for payout'];
        
        $totalUsc = $credited->sum('commission_usc');
        $count = $credited->count();
        
        if ($totalUsc < 1000) return ['error' => 'Minimum payout: 1000 USC ($10)'];
        
        DB::beginTransaction();
        try {
            $reference = 'PAY' . strtoupper(Str::random(10));
            
            $payoutId = DB::table('aurum_agent_payouts')->insertGetId([
                'reference' => $reference,
                'agent_user_id' => $agentId,
                'total_commission_usc' => $totalUsc,
                'payout_amount_usc' => $totalUsc,
                'commission_count' => $count,
                'status' => 'pending',
                'payout_method' => $method,
                'bank_account_id' => $bankAccountId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            
            // Link commissions to this payout
            DB::table('aurum_commission_ledger')
                ->whereIn('id', $credited->pluck('id'))
                ->update([
                    'payout_id' => $payoutId,
                    'updated_at' => now(),
                ]);
            
            DB::commit();
            return [
                'success' => true,
                'payout_id' => $payoutId,
                'reference' => $reference,
                'amount_usc' => $totalUsc,
            ];
        } catch (Exception $e) {
            DB::rollBack();
            return ['error' => $e->getMessage()];
        }
    }
    
    /**
     * Admin approves payout
     */
    public function approvePayout(int $payoutId, int $adminId): array
    {
        $payout = DB::table('aurum_agent_payouts')->find($payoutId);
        if (!$payout) return ['error' => 'Payout not found'];
        if ($payout->status !== 'pending') return ['error' => 'Already processed'];
        
        DB::beginTransaction();
        try {
            // Credit agent wallet
            if ($payout->payout_method === 'wallet_credit') {
                DB::table('aurum_wallets')
                    ->where('aurum_user_id', $payout->agent_user_id)
                    ->update([
                        'balance_usc' => DB::raw('balance_usc + ' . $payout->payout_amount_usc),
                        'updated_at' => now(),
                    ]);
                
                // Record transaction
                DB::table('aurum_wallet_transactions')->insert([
                    'reference' => 'WTX' . strtoupper(Str::random(10)),
                    'aurum_user_id' => $payout->agent_user_id,
                    'type' => 'credit',
                    'source' => 'commission_payout',
                    'amount_usc' => $payout->payout_amount_usc,
                    'description' => 'Commission payout · ' . $payout->reference,
                    'metadata' => json_encode(['payout_id' => $payoutId]),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
            
            // Mark payout paid
            DB::table('aurum_agent_payouts')->where('id', $payoutId)->update([
                'status' => 'paid',
                'processed_by' => $adminId,
                'approved_at' => now(),
                'paid_at' => now(),
                'updated_at' => now(),
            ]);
            
            // Mark linked commissions paid
            DB::table('aurum_commission_ledger')
                ->where('payout_id', $payoutId)
                ->update([
                    'status' => 'paid',
                    'paid_at' => now(),
                    'updated_at' => now(),
                ]);
            
            AuditLogService::log('commission.payout_approved', [
                'category' => 'wallet',
                'target_type' => 'agent_payout',
                'target_id' => $payoutId,
                'description' => 'Payout approved: ' . number_format($payout->payout_amount_usc) . ' USC',
                'severity' => 'critical',
            ]);
            
            DB::commit();
            return ['success' => true];
        } catch (Exception $e) {
            DB::rollBack();
            return ['error' => $e->getMessage()];
        }
    }
}
