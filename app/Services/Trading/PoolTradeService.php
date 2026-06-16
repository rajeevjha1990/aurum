<?php

namespace App\Services\Trading;

use App\Services\AuditLogService;
use App\Services\NotificationService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Exception;

class PoolTradeService
{
    // Constants
    const MIN_USER_BALANCE_USC = 10000; // 10,000 USC = $100 minimum to participate
    const CAPITAL_PER_LOT_USC = 100000; // 1,00,000 USC = $1000 buys 0.01 lot
    const MAX_POOL_LOT = 1.00;
    const MIN_POOL_LOT = 0.01;
    
    const WIN_FEE_PERCENT = 10;
    const LOSS_FEE_PERCENT = 2;
    
    /**
     * Detect all eligible users for pool trade
     */
    public function detectEligibleUsers(?float $signalConfidence = null): array
    {
        $query = DB::table('aurum_user_trade_settings')
            ->join('aurum_users', 'aurum_user_trade_settings.aurum_user_id', '=', 'aurum_users.id')
            ->join('aurum_wallets', 'aurum_wallets.aurum_user_id', '=', 'aurum_users.id')
            ->where('aurum_user_trade_settings.auto_trade_enabled', 1)
            ->where('aurum_user_trade_settings.trading_blocked', 0)
            ->where('aurum_users.is_kyc_verified', 1)
            ->where('aurum_users.status', 'active')
            ->where('aurum_users.role', 'user')
            ->whereRaw('(aurum_wallets.balance_usc - aurum_wallets.locked_usc) >= ?', [self::MIN_USER_BALANCE_USC])
            ->select(
                'aurum_users.id as user_id',
                'aurum_users.name as user_name',
                'aurum_user_trade_settings.auto_trade_lot_size',
                'aurum_user_trade_settings.min_signal_confidence',
                'aurum_user_trade_settings.max_single_trade_usc',
                'aurum_user_trade_settings.max_daily_loss_usc',
                'aurum_wallets.balance_usc',
                'aurum_wallets.locked_usc'
            );
        
        $users = $query->get();
        
        // Filter by signal confidence if provided
        if ($signalConfidence !== null) {
            $users = $users->filter(function ($u) use ($signalConfidence) {
                return $signalConfidence >= ($u->min_signal_confidence ?? 70);
            });
        }
        
        return $users->values()->toArray();
    }
    
    /**
     * Calculate pool composition · who gets what share
     */
    public function calculatePoolComposition(array $eligibleUsers): array
    {
        if (empty($eligibleUsers)) {
            return [
                'eligible_count' => 0,
                'total_capital_usc' => 0,
                'pool_lot_size' => 0,
                'members' => [],
                'error' => 'No eligible users',
            ];
        }
        
        // Sum available capital
        $totalCapital = 0;
        foreach ($eligibleUsers as $user) {
            $available = $user->balance_usc - $user->locked_usc;
            $totalCapital += $available;
        }
        
        if ($totalCapital === 0) {
            return ['error' => 'Total capital zero'];
        }
        
        // Calculate pool lot based on total capital
        $poolLot = round($totalCapital / self::CAPITAL_PER_LOT_USC * 0.01, 2);
        $poolLot = max(self::MIN_POOL_LOT, min(self::MAX_POOL_LOT, $poolLot));
        
        // Calculate each user's share
        $members = [];
        foreach ($eligibleUsers as $user) {
            $available = $user->balance_usc - $user->locked_usc;
            $sharePercent = round(($available / $totalCapital) * 100, 4);
            $virtualLot = round(($sharePercent / 100) * $poolLot, 4);
            
            // Margin lock based on share
            $marginPerLot = 230000; // ~$2300 per 0.01 lot (1:100 leverage @ price 3000)
            $marginLocked = (int)round(($virtualLot / 0.01) * $marginPerLot);
            
            $members[] = [
                'user_id' => $user->user_id,
                'user_name' => $user->user_name,
                'balance_at_time_usc' => $user->balance_usc,
                'available_at_time_usc' => $available,
                'share_percent' => $sharePercent,
                'virtual_lot' => $virtualLot,
                'margin_locked_usc' => $marginLocked,
            ];
        }
        
        return [
            'eligible_count' => count($eligibleUsers),
            'total_capital_usc' => $totalCapital,
            'pool_lot_size' => $poolLot,
            'members' => $members,
        ];
    }
    
    /**
     * Create pool trade proposal (pending admin approval)
     */
    public function createPoolTradeProposal(array $data, ?int $signalId = null): array
    {
        DB::beginTransaction();
        try {
            $confidence = null;
            if ($signalId) {
                $sig = DB::table('aurum_signals')->find($signalId);
                $confidence = $sig ? $sig->confidence : null;
            }
            
            $eligibleUsers = $this->detectEligibleUsers($confidence);
            
            if (empty($eligibleUsers)) {
                DB::rollBack();
                return ['error' => 'No eligible users for pool trade'];
            }
            
            $composition = $this->calculatePoolComposition($eligibleUsers);
            
            if (isset($composition['error'])) {
                DB::rollBack();
                return ['error' => $composition['error']];
            }
            
            $reference = 'PT' . date('YmdHis') . strtoupper(Str::random(4));
            
            $poolTradeId = DB::table('aurum_pool_trades')->insertGetId([
                'reference' => $reference,
                'source_type' => $signalId ? 'signal_auto' : 'admin_manual',
                'signal_id' => $signalId,
                'symbol' => $data['symbol'] ?? 'XAUUSDc',
                'direction' => $data['direction'],
                'lot_size' => $composition['pool_lot_size'],
                'entry_price' => $data['entry_price'],
                'sl_price' => $data['sl_price'] ?? null,
                'tp_price' => $data['tp_price'] ?? null,
                'total_pool_capital_usc' => $composition['total_capital_usc'],
                'member_count' => $composition['eligible_count'],
                'member_snapshot' => json_encode($composition['members']),
                'status' => 'pending_approval',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            
            AuditLogService::log('pool_trade.proposal_created', [
                'category' => 'trade',
                'target_type' => 'pool_trade',
                'target_id' => $poolTradeId,
                'target_name' => $reference,
                'description' => sprintf('Pool trade proposal · %s %s lot · %d members · %s capital',
                    strtoupper($data['direction']),
                    $composition['pool_lot_size'],
                    $composition['eligible_count'],
                    number_format($composition['total_capital_usc'])
                ),
                'new_values' => $composition,
                'severity' => 'info',
            ]);
            
            DB::commit();
            
            return [
                'success' => true,
                'pool_trade_id' => $poolTradeId,
                'reference' => $reference,
                'composition' => $composition,
            ];
        } catch (Exception $e) {
            DB::rollBack();
            return ['error' => $e->getMessage()];
        }
    }
    
    /**
     * Approve pool trade · lock margins + create virtual trades + execute
     */
    public function approvePoolTrade(int $poolTradeId, int $adminId): array
    {
        $poolTrade = DB::table('aurum_pool_trades')->find($poolTradeId);
        if (!$poolTrade) return ['error' => 'Pool trade not found'];
        if ($poolTrade->status !== 'pending_approval') return ['error' => 'Already processed · status: ' . $poolTrade->status];
        
        DB::beginTransaction();
        try {
            $members = json_decode($poolTrade->member_snapshot, true);
            
            // Lock margin from each member's wallet
            foreach ($members as $member) {
                $wallet = DB::table('aurum_wallets')
                    ->where('aurum_user_id', $member['user_id'])
                    ->lockForUpdate()
                    ->first();
                
                if (!$wallet) {
                    throw new Exception('Wallet not found for user ' . $member['user_id']);
                }
                
                $available = $wallet->balance_usc - $wallet->locked_usc;
                if ($available < $member['margin_locked_usc']) {
                    throw new Exception('Insufficient balance for user ' . $member['user_name']);
                }
                
                DB::table('aurum_wallets')
                    ->where('id', $wallet->id)
                    ->update([
                        'locked_usc' => DB::raw('locked_usc + ' . $member['margin_locked_usc']),
                        'updated_at' => now(),
                    ]);
            }
            
            // Generate magic number for this pool trade
            $magicNumber = (int)('99' . str_pad($poolTradeId, 7, '0', STR_PAD_LEFT));
            
            // Update pool trade · approved + ready to execute
            DB::table('aurum_pool_trades')->where('id', $poolTradeId)->update([
                'status' => 'approved',
                'approved_by' => $adminId,
                'approved_at' => now(),
                'magic_number' => $magicNumber,
                'updated_at' => now(),
            ]);
            
            AuditLogService::log('pool_trade.approved', [
                'category' => 'trade',
                'target_type' => 'pool_trade',
                'target_id' => $poolTradeId,
                'target_name' => $poolTrade->reference,
                'description' => 'Pool trade approved · margins locked',
                'severity' => 'warning',
            ]);
            
            DB::commit();
            
            return [
                'success' => true,
                'pool_trade_id' => $poolTradeId,
                'magic_number' => $magicNumber,
                'lot_size' => $poolTrade->lot_size,
                'message' => 'Margins locked · place on MT5 with magic ' . $magicNumber,
            ];
        } catch (Exception $e) {
            DB::rollBack();
            return ['error' => $e->getMessage()];
        }
    }
    
    /**
     * Mark pool trade as executed (after MT5 ticket received)
     */
    public function markExecuted(int $poolTradeId, int $mt5Ticket, float $executionPrice): array
    {
        $poolTrade = DB::table('aurum_pool_trades')->find($poolTradeId);
        if (!$poolTrade) return ['error' => 'Pool trade not found'];
        if ($poolTrade->status !== 'approved') return ['error' => 'Status invalid · ' . $poolTrade->status];
        
        DB::beginTransaction();
        try {
            $members = json_decode($poolTrade->member_snapshot, true);
            
            // Create virtual trade for each member
            foreach ($members as $member) {
                DB::table('aurum_virtual_trades')->insert([
                    'reference' => 'VT' . date('YmdHis') . str_pad($member['user_id'], 3, '0', STR_PAD_LEFT) . strtoupper(Str::random(3)),
                    'aurum_user_id' => $member['user_id'],
                    'pool_trade_id' => $poolTradeId,
                    'symbol' => $poolTrade->symbol,
                    'trade_type' => $poolTrade->direction,
                    'lot_size' => $member['virtual_lot'],
                    'entry_price' => $executionPrice,
                    'current_price' => $executionPrice,
                    'sl_price' => $poolTrade->sl_price,
                    'tp_price' => $poolTrade->tp_price,
                    'mt5_ticket' => $mt5Ticket,
                    'magic_number' => $poolTrade->magic_number,
                    'margin_locked_usc' => $member['margin_locked_usc'],
                    'floating_pnl_usc' => 0,
                    'fee_usc' => 0,
                    'net_pnl_usc' => 0,
                    'status' => 'open',
                    'source_type' => $poolTrade->source_type === 'signal_auto' ? 'auto_signal' : 'admin_pool',
                    'opened_at' => now(),
                    'last_price_update_at' => now(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                
                // Notify user
                NotificationService::notify(
                    $member['user_id'],
                    'trade',
                    'Auto-Trade Executed',
                    sprintf('%s %s lot %s @ $%.2f',
                        strtoupper($poolTrade->direction),
                        $member['virtual_lot'],
                        $poolTrade->symbol,
                        $executionPrice
                    ),
                    [
                        'severity' => 'success',
                        'icon' => '🎯',
                        'action_url' => '/app/user/trade/dashboard',
                        'action_label' => 'View Trade',
                    ]
                );
            }
            
            // Update pool trade
            DB::table('aurum_pool_trades')->where('id', $poolTradeId)->update([
                'mt5_ticket' => $mt5Ticket,
                'entry_price' => $executionPrice,
                'status' => 'open',
                'opened_at' => now(),
                'updated_at' => now(),
            ]);
            
            DB::commit();
            
            return ['success' => true, 'message' => count($members) . ' virtual trades created'];
        } catch (Exception $e) {
            DB::rollBack();
            return ['error' => $e->getMessage()];
        }
    }
    
    /**
     * Close pool trade · distribute P&L
     */
    public function closePoolTrade(int $poolTradeId, float $exitPrice, ?int $totalPnlUsc = null): array
    {
        $poolTrade = DB::table('aurum_pool_trades')->find($poolTradeId);
        if (!$poolTrade) return ['error' => 'Pool trade not found'];
        if (!in_array($poolTrade->status, ['open', 'closing'])) {
            return ['error' => 'Pool trade not open · status: ' . $poolTrade->status];
        }
        
        DB::beginTransaction();
        try {
            // Get all virtual trades for this pool
            $virtualTrades = DB::table('aurum_virtual_trades')
                ->where('pool_trade_id', $poolTradeId)
                ->where('status', 'open')
                ->get();
            
            if ($virtualTrades->count() === 0) {
                throw new Exception('No open virtual trades found');
            }
            
            $totalFees = 0;
            $totalNetPnl = 0;
            
            foreach ($virtualTrades as $vt) {
                // Calculate this user's P&L
                $priceDiff = $vt->trade_type === 'buy'
                    ? ($exitPrice - (float)$vt->entry_price)
                    : ((float)$vt->entry_price - $exitPrice);
                // USC pip-based: $1 price × 0.01 lot = 1 USC
                $pnlUsc = (int)round($priceDiff * (float)$vt->lot_size * 100);
                
                // Apply platform fee
                $feeUsc = 0;
                if ($pnlUsc > 0) {
                    $feeUsc = (int)round($pnlUsc * self::WIN_FEE_PERCENT / 100);
                } elseif ($pnlUsc < 0) {
                    $feeUsc = (int)round(abs($pnlUsc) * self::LOSS_FEE_PERCENT / 100);
                }
                
                $netPnlUsc = $pnlUsc - $feeUsc;
                
                // Update virtual trade
                DB::table('aurum_virtual_trades')->where('id', $vt->id)->update([
                    'exit_price' => $exitPrice,
                    'current_price' => $exitPrice,
                    'floating_pnl_usc' => $pnlUsc,
                    'fee_usc' => $feeUsc,
                    'net_pnl_usc' => $netPnlUsc,
                    'status' => $pnlUsc >= 0 ? 'closed_tp' : 'closed_sl',
                    'closed_at' => now(),
                    'updated_at' => now(),
                ]);
                
                // Release margin + credit P&L
                DB::table('aurum_wallets')
                    ->where('aurum_user_id', $vt->aurum_user_id)
                    ->update([
                        'locked_usc' => DB::raw('locked_usc - ' . $vt->margin_locked_usc),
                        'balance_usc' => DB::raw('balance_usc + ' . $netPnlUsc),
                        'total_fees_usc' => DB::raw('total_fees_usc + ' . $feeUsc),
                        'updated_at' => now(),
                    ]);
                
                $totalFees += $feeUsc;
                $totalNetPnl += $netPnlUsc;
                
                // Notify user
                NotificationService::notify(
                    $vt->aurum_user_id,
                    'trade',
                    $pnlUsc >= 0 ? 'Trade Won' : 'Trade Closed',
                    sprintf('%s %s @ $%.2f → $%.2f · Net: %s%d USC',
                        strtoupper($vt->trade_type),
                        $vt->lot_size,
                        $vt->entry_price,
                        $exitPrice,
                        $netPnlUsc >= 0 ? '+' : '',
                        $netPnlUsc
                    ),
                    [
                        'severity' => $pnlUsc >= 0 ? 'success' : 'warning',
                        'icon' => $pnlUsc >= 0 ? '🎉' : '⚠️',
                        'action_url' => '/app/user/trade-history',
                    ]
                );
            }
            
            // Update pool trade
            DB::table('aurum_pool_trades')->where('id', $poolTradeId)->update([
                'exit_price' => $exitPrice,
                'total_pnl_usc' => $totalNetPnl,
                'total_fees_usc' => $totalFees,
                'status' => 'closed',
                'closed_at' => now(),
                'updated_at' => now(),
            ]);
            
            AuditLogService::log('pool_trade.closed', [
                'category' => 'trade',
                'target_type' => 'pool_trade',
                'target_id' => $poolTradeId,
                'target_name' => $poolTrade->reference,
                'description' => sprintf('Pool trade closed · %d members · Net %s%d USC · Fees %d USC',
                    $virtualTrades->count(),
                    $totalNetPnl >= 0 ? '+' : '',
                    $totalNetPnl,
                    $totalFees
                ),
                'severity' => 'info',
            ]);
            
            DB::commit();
            
            return [
                'success' => true,
                'distributed_to' => $virtualTrades->count(),
                'total_net_pnl' => $totalNetPnl,
                'total_fees' => $totalFees,
            ];
        } catch (Exception $e) {
            DB::rollBack();
            return ['error' => $e->getMessage()];
        }
    }
    
    /**
     * User requests exit from pool trade
     */
    public function requestExit(int $virtualTradeId, int $userId, string $reason = ''): array
    {
        $vt = DB::table('aurum_virtual_trades')->find($virtualTradeId);
        if (!$vt) return ['error' => 'Trade not found'];
        if ($vt->aurum_user_id !== $userId) return ['error' => 'Not your trade'];
        if ($vt->status !== 'open') return ['error' => 'Trade not open'];
        if (!$vt->pool_trade_id) return ['error' => 'Not a pool trade'];
        if ($vt->exit_requested) return ['error' => 'Exit already requested'];
        
        DB::beginTransaction();
        try {
            $reference = 'EXR' . strtoupper(Str::random(10));
            
            // Current share value = margin + floating P&L
            $shareValue = $vt->margin_locked_usc + $vt->floating_pnl_usc;
            
            $exitId = DB::table('aurum_pool_exit_requests')->insertGetId([
                'reference' => $reference,
                'virtual_trade_id' => $virtualTradeId,
                'pool_trade_id' => $vt->pool_trade_id,
                'aurum_user_id' => $userId,
                'reason' => $reason,
                'share_value_at_request_usc' => $shareValue,
                'floating_pnl_at_request_usc' => $vt->floating_pnl_usc,
                'status' => 'pending',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            
            // Mark virtual trade
            DB::table('aurum_virtual_trades')->where('id', $virtualTradeId)->update([
                'exit_requested' => true,
                'exit_requested_at' => now(),
                'updated_at' => now(),
            ]);
            
            // Increment pool exit count
            DB::table('aurum_pool_trades')->where('id', $vt->pool_trade_id)->update([
                'exit_requests_count' => DB::raw('exit_requests_count + 1'),
                'updated_at' => now(),
            ]);
            
            // Notify all admins
            $user = DB::table('aurum_users')->find($userId);
            $admins = DB::table('aurum_users')->where('role', 'admin')->get();
            foreach ($admins as $admin) {
                NotificationService::notify(
                    $admin->id,
                    'trade',
                    '⚡ URGENT: Pool Exit Request',
                    sprintf('%s wants to exit pool trade · Share: %d USC · Floating P&L: %s%d USC',
                        $user->name,
                        $shareValue,
                        $vt->floating_pnl_usc >= 0 ? '+' : '',
                        $vt->floating_pnl_usc
                    ),
                    [
                        'severity' => 'warning',
                        'icon' => '⚡',
                        'action_url' => '/app/admin/pool-trades/exit-requests',
                        'action_label' => 'Review',
                    ]
                );
            }
            
            AuditLogService::log('pool_exit.requested', [
                'category' => 'trade',
                'target_type' => 'pool_exit_request',
                'target_id' => $exitId,
                'target_name' => $reference,
                'description' => 'Pool exit requested by ' . $user->name,
                'severity' => 'warning',
            ]);
            
            DB::commit();
            
            return [
                'success' => true,
                'exit_request_id' => $exitId,
                'reference' => $reference,
            ];
        } catch (Exception $e) {
            DB::rollBack();
            return ['error' => $e->getMessage()];
        }
    }
    
    /**
     * Admin buys out single user from pool
     */
    public function buyOutUser(int $exitRequestId, int $adminId, string $adminResponse = ''): array
    {
        $exitReq = DB::table('aurum_pool_exit_requests')->find($exitRequestId);
        if (!$exitReq) return ['error' => 'Exit request not found'];
        if ($exitReq->status !== 'pending') return ['error' => 'Already processed'];
        
        $vt = DB::table('aurum_virtual_trades')->find($exitReq->virtual_trade_id);
        if (!$vt) return ['error' => 'Virtual trade missing'];
        
        DB::beginTransaction();
        try {
            // Current value = margin + floating P&L (no fee on buyout · admin discretion)
            $payoutUsc = $vt->margin_locked_usc + $vt->floating_pnl_usc;
            
            // Apply fee
            $feeUsc = 0;
            if ($vt->floating_pnl_usc > 0) {
                $feeUsc = (int)round($vt->floating_pnl_usc * self::WIN_FEE_PERCENT / 100);
            } elseif ($vt->floating_pnl_usc < 0) {
                $feeUsc = (int)round(abs($vt->floating_pnl_usc) * self::LOSS_FEE_PERCENT / 100);
            }
            $netPayout = $payoutUsc - $feeUsc;
            $netPnl = $vt->floating_pnl_usc - $feeUsc;
            
            // Update virtual trade
            DB::table('aurum_virtual_trades')->where('id', $vt->id)->update([
                'fee_usc' => $feeUsc,
                'net_pnl_usc' => $netPnl,
                'status' => 'closed_manual',
                'closed_at' => now(),
                'updated_at' => now(),
            ]);
            
            // Wallet · release margin + credit P&L
            DB::table('aurum_wallets')
                ->where('aurum_user_id', $vt->aurum_user_id)
                ->update([
                    'locked_usc' => DB::raw('locked_usc - ' . $vt->margin_locked_usc),
                    'balance_usc' => DB::raw('balance_usc + ' . $netPnl),
                    'total_fees_usc' => DB::raw('total_fees_usc + ' . $feeUsc),
                    'updated_at' => now(),
                ]);
            
            // Update exit request
            DB::table('aurum_pool_exit_requests')->where('id', $exitRequestId)->update([
                'status' => 'approved_buyout',
                'reviewed_by' => $adminId,
                'reviewed_at' => now(),
                'admin_response' => $adminResponse,
                'final_payout_usc' => $netPayout,
                'updated_at' => now(),
            ]);
            
            // Notify user
            NotificationService::notify(
                $vt->aurum_user_id,
                'trade',
                'Exit Approved · Bought Out',
                sprintf('Pool exit approved · Net P&L: %s%d USC · Released %d USC margin',
                    $netPnl >= 0 ? '+' : '',
                    $netPnl,
                    $vt->margin_locked_usc
                ),
                ['severity' => 'success', 'icon' => '✅']
            );
            
            DB::commit();
            
            return [
                'success' => true,
                'net_pnl_usc' => $netPnl,
                'net_payout_usc' => $netPayout,
                'fee_usc' => $feeUsc,
            ];
        } catch (Exception $e) {
            DB::rollBack();
            return ['error' => $e->getMessage()];
        }
    }
    
    /**
     * Admin denies exit request
     */
    public function denyExit(int $exitRequestId, int $adminId, string $adminResponse): array
    {
        $exitReq = DB::table('aurum_pool_exit_requests')->find($exitRequestId);
        if (!$exitReq) return ['error' => 'Not found'];
        if ($exitReq->status !== 'pending') return ['error' => 'Already processed'];
        
        DB::table('aurum_pool_exit_requests')->where('id', $exitRequestId)->update([
            'status' => 'denied',
            'reviewed_by' => $adminId,
            'reviewed_at' => now(),
            'admin_response' => $adminResponse,
            'updated_at' => now(),
        ]);
        
        DB::table('aurum_virtual_trades')->where('id', $exitReq->virtual_trade_id)->update([
            'exit_requested' => false,
            'updated_at' => now(),
        ]);
        
        NotificationService::notify(
            $exitReq->aurum_user_id,
            'trade',
            'Exit Request Denied',
            'Admin response: ' . $adminResponse,
            ['severity' => 'warning', 'icon' => '❌']
        );
        
        return ['success' => true];
    }
    
    /**
     * Reject pool trade (before approval)
     */
    public function rejectPoolTrade(int $poolTradeId, int $adminId, string $reason): array
    {
        $poolTrade = DB::table('aurum_pool_trades')->find($poolTradeId);
        if (!$poolTrade) return ['error' => 'Not found'];
        if ($poolTrade->status !== 'pending_approval') return ['error' => 'Not in pending state'];
        
        DB::table('aurum_pool_trades')->where('id', $poolTradeId)->update([
            'status' => 'rejected',
            'rejection_reason' => $reason,
            'approved_by' => $adminId,
            'updated_at' => now(),
        ]);
        
        return ['success' => true];
    }
}
