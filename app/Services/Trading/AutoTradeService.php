<?php

namespace App\Services\Trading;

use App\Services\Trading\UserTradeService;
use App\Services\AuditLogService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Exception;

class AutoTradeService
{
    private UserTradeService $userTradeService;
    
    public function __construct(UserTradeService $userTradeService)
    {
        $this->userTradeService = $userTradeService;
    }
    
    /**
     * Distribute signal to all users with auto-trade enabled
     */
    public function distributeSignal(int $signalId): array
    {
        $signal = DB::table('aurum_signals')->find($signalId);
        if (!$signal) return ['error' => 'Signal not found'];
        
        if ($signal->status !== 'active') {
            return ['error' => 'Signal not active', 'status' => $signal->status];
        }
        
        // Get all users with auto-trade enabled + KYC verified
        $eligibleUsers = DB::table('aurum_user_trade_settings')
            ->join('aurum_users', 'aurum_user_trade_settings.aurum_user_id', '=', 'aurum_users.id')
            ->where('aurum_user_trade_settings.auto_trade_enabled', 1)
            ->where('aurum_users.is_kyc_verified', 1)
            ->where('aurum_users.status', 'active')
            ->where('aurum_users.role', 'user')
            ->select(
                'aurum_users.id as user_id',
                'aurum_users.name as user_name',
                'aurum_user_trade_settings.auto_trade_lot_size',
                'aurum_user_trade_settings.min_signal_confidence',
                'aurum_user_trade_settings.max_single_trade_usc',
                'aurum_user_trade_settings.trading_blocked'
            )
            ->get();
        
        $results = [
            'signal_id' => $signalId,
            'eligible_users' => $eligibleUsers->count(),
            'orders_created' => 0,
            'orders_failed' => 0,
            'failures' => [],
        ];
        
        foreach ($eligibleUsers as $user) {
            // Skip if blocked
            if ($user->trading_blocked) {
                $results['failures'][] = [
                    'user' => $user->user_name,
                    'reason' => 'Trading blocked',
                ];
                $results['orders_failed']++;
                continue;
            }
            
            // Check confidence threshold
            $minConfidence = $user->min_signal_confidence ?? 70;
            if ($signal->confidence < $minConfidence) {
                $results['failures'][] = [
                    'user' => $user->user_name,
                    'reason' => 'Confidence below threshold (' . $signal->confidence . '% < ' . $minConfidence . '%)',
                ];
                $results['orders_failed']++;
                continue;
            }
            
            // Place order via UserTradeService
            $orderData = [
                'order_type' => $signal->direction, // buy/sell
                'lot_size' => $user->auto_trade_lot_size,
                'sl_price' => $signal->sl_price,
                'tp_price' => $signal->tp_price,
            ];
            
            $result = $this->userTradeService->placeOrder($user->user_id, $orderData);
            
            if (isset($result['error'])) {
                $results['failures'][] = [
                    'user' => $user->user_name,
                    'reason' => $result['error'],
                ];
                $results['orders_failed']++;
                continue;
            }
            
            // Mark order as auto-trade source + link to signal
            DB::table('aurum_user_trade_orders')
                ->where('id', $result['order_id'])
                ->update([
                    'source_type' => 'auto_signal',
                    'metadata' => json_encode([
                        'signal_id' => $signalId,
                        'signal_confidence' => $signal->confidence,
                        'auto_trade' => true,
                    ]),
                    'updated_at' => now(),
                ]);
            
            $results['orders_created']++;
        }
        
        // Mark signal as distributed
        DB::table('aurum_signals')
            ->where('id', $signalId)
            ->update([
                'status' => 'distributed',
                'updated_at' => now(),
            ]);
        
        AuditLogService::log('signal.auto_distributed', [
            'category' => 'trade',
            'target_type' => 'signal',
            'target_id' => $signalId,
            'description' => sprintf('Signal distributed · %d orders created · %d failed', 
                $results['orders_created'], $results['orders_failed']),
            'new_values' => $results,
            'severity' => 'warning',
        ]);
        
        return $results;
    }
    
    /**
     * Get auto-trade stats for admin dashboard
     */
    public function getStats(): array
    {
        return [
            'enabled_users' => DB::table('aurum_user_trade_settings')->where('auto_trade_enabled', 1)->count(),
            'today_auto_orders' => DB::table('aurum_user_trade_orders')
                ->where('source_type', 'auto_signal')
                ->whereDate('created_at', today())
                ->count(),
            'today_auto_executed' => DB::table('aurum_user_trade_orders')
                ->where('source_type', 'auto_signal')
                ->where('status', 'executed')
                ->whereDate('executed_at', today())
                ->count(),
            'pending_auto_approval' => DB::table('aurum_user_trade_orders')
                ->where('source_type', 'auto_signal')
                ->where('approval_status', 'pending')
                ->count(),
        ];
    }
    
    /**
     * Get auto-trade activity for a user
     */
    public function getUserAutoTrades(int $userId, int $limit = 50): array
    {
        return DB::table('aurum_user_trade_orders')
            ->where('aurum_user_id', $userId)
            ->where('source_type', 'auto_signal')
            ->orderBy('id', 'desc')
            ->limit($limit)
            ->get()
            ->toArray();
    }
}
