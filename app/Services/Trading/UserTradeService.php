<?php

namespace App\Services\Trading;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Exception;

class UserTradeService
{
    private WalletService $walletService;
    
    // Constants
    const XAUUSDc_CONTRACT_SIZE = 100; // 100 oz per 1.00 lot
    const MARGIN_REQUIREMENT_PERCENT = 0.5; // 0.5% (1:200 leverage)
    const PROFIT_FEE_PERCENT = 10; // 10% on profitable trades
    const LOSS_FEE_PERCENT = 2; // 2% on losing trades
    const DEFAULT_SPREAD = 0.30; // $0.30 spread on XAUUSD
    
    public function __construct()
    {
        $this->walletService = new WalletService();
    }
    
    /**
     * Calculate margin required for trade (in USC)
     */
    public function calculateMargin(float $lotSize, float $price): int
    {
        // Margin = lot × contract_size × price × margin_percent
        // For XAUUSD 0.01 lot at $4500: 0.01 × 100 × $4500 × 0.005 = $22.50
        $marginUsd = $lotSize * self::XAUUSDc_CONTRACT_SIZE * $price * (self::MARGIN_REQUIREMENT_PERCENT / 100);
        return (int)round($marginUsd * 100); // Convert to USC
    }
    
    /**
     * Get current market price from latest tick
     */
    public function getCurrentPrice(): ?array
    {
        $tick = DB::table('aurum_mt5_ticks')->orderBy('id', 'desc')->first();
        if (!$tick) return null;
        
        return [
            'bid' => (float)$tick->bid,
            'ask' => (float)$tick->ask,
            'spread' => (float)$tick->ask - (float)$tick->bid,
            'time' => $tick->received_at,
        ];
    }

    /**
     * Check if market is open · based on tick freshness
     * If no tick in last 5 minutes · market closed OR EA offline
     */
    public function isMarketOpen(): array
    {
        $lastTick = DB::table('aurum_mt5_ticks')->orderBy('id', 'desc')->first();
        if (!$lastTick) {
        
            return [
                'is_open' => false,
                'reason' => 'no_data',
                'message' => 'No market data · EA may be offline',
                'last_tick_at' => null,
                'seconds_since_tick' => null,
            ];
        }
        
        $lastTickTime = \Carbon\Carbon::parse($lastTick->received_at);
        $secondsSince = abs(now()->diffInSeconds($lastTickTime));
        $isOpen = $secondsSince <= 300; // 5 minutes
        
        return [
            'is_open' => $isOpen,
            'reason' => $isOpen ? 'live' : 'market_closed_or_ea_offline',
            'message' => $isOpen ? 'Market live' : 'Market closed or EA offline · last tick ' . $secondsSince . ' seconds ago',
            'last_tick_at' => $lastTick->received_at,
            'last_bid' => $lastTick->bid,
            'last_ask' => $lastTick->ask,
            'seconds_since_tick' => $secondsSince,
        ];
    }
    
    /**
     * Get user trade settings (create defaults if missing)
     */
    public function getSettings(int $userId): object
    {
        $settings = DB::table('aurum_user_trade_settings')->where('aurum_user_id', $userId)->first();
        
        if (!$settings) {
            DB::table('aurum_user_trade_settings')->insert([
                'aurum_user_id' => $userId,
                'auto_trade_enabled' => false,
                'auto_trade_lot_size' => 0.01,
                'margin_call_threshold_usc' => 500, // 500 USC = $5
                'max_daily_loss_usc' => 500000, // 5000 USC = $50
                'max_single_trade_usc' => 100000, // 1000 USC = $10
                'max_trades_per_day' => 20,
                'include_in_pool' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $settings = DB::table('aurum_user_trade_settings')->where('aurum_user_id', $userId)->first();
        }
        
        return $settings;
    }
    
    /**
     * Update user trade settings
     */
    public function updateSettings(int $userId, array $data): bool
    {
        $this->getSettings($userId); // Ensure exists
        
        $allowedFields = ['auto_trade_enabled', 'auto_trade_lot_size', 'margin_call_threshold_usc', 
                          'max_daily_loss_usc', 'max_single_trade_usc', 'max_trades_per_day', 'include_in_pool'];
        $updates = array_intersect_key($data, array_flip($allowedFields));
        $updates['updated_at'] = now();
        
        if (isset($data['auto_trade_enabled']) && $data['auto_trade_enabled']) {
            $updates['auto_trade_started_at'] = now();
        }
        
        return DB::table('aurum_user_trade_settings')
            ->where('aurum_user_id', $userId)
            ->update($updates) > 0;
    }
    
    /**
     * Generate unique magic number for trade
     * Format: YYYYMMDD + user_id (3 digits) + sequence (3 digits)
     * Example: 20260516 + 004 + 001 = 20260516004001
     */
    public function generateMagicNumber(int $userId): int
    {
        $date = (int)date('Ymd');
        $userPart = str_pad((string)$userId, 3, '0', STR_PAD_LEFT);
        
        // Get today's trade count for this user
        $count = DB::table('aurum_user_trade_orders')
            ->where('aurum_user_id', $userId)
            ->whereDate('created_at', today())
            ->count() + 1;
        
        $seq = str_pad((string)$count, 3, '0', STR_PAD_LEFT);
        
        return (int)($date . $userPart . $seq);
    }
    
    /**
     * Place a manual trade order (user-initiated)
     */
    public function placeOrder(int $userId, array $data): array
    {
        // Validate user
        $user = DB::table('aurum_users')->find($userId);
        if (!$user) return ['error' => 'User not found'];
        if (!$user->is_kyc_verified) return ['error' => 'KYC required for trading'];
        
        // MARKET HOURS CHECK · based on tick freshness
        $marketStatus = $this->isMarketOpen();
        if (!$marketStatus['is_open']) {
            return ['error' => $marketStatus['message']];
        }
        
        // Get settings
        $settings = $this->getSettings($userId);
        if ($settings->trading_blocked) return ['error' => 'Trading temporarily blocked · check daily limits'];
        
        // Validate inputs
        $orderType = $data['order_type'] ?? null;
        if (!in_array($orderType, ['buy', 'sell'])) return ['error' => 'Invalid order type'];
        
        $lotSize = (float)($data['lot_size'] ?? 0);
        if ($lotSize <= 0 || $lotSize > 1.0) return ['error' => 'Lot size must be 0.01 to 1.00'];
        
        // Get current price
        $price = $this->getCurrentPrice();
        if (!$price) return ['error' => 'Market price unavailable · EA may be offline'];
        
        $executionPrice = $orderType === 'buy' ? $price['ask'] : $price['bid'];
        
        // Calculate margin needed
        $marginUsc = $this->calculateMargin($lotSize, $executionPrice);
        
        // Check max single trade limit
        if ($marginUsc > $settings->max_single_trade_usc) {
            return ['error' => 'Trade margin $' . ($marginUsc/100) . ' exceeds your max single trade $' . ($settings->max_single_trade_usc/100)];
        }
        
        // Check wallet balance
        $wallet = DB::table('aurum_wallets')->where('aurum_user_id', $userId)->first();
        if (!$wallet) return ['error' => 'Wallet not found'];
        
        $available = $wallet->balance_usc - $wallet->locked_usc;
        if ($available < $marginUsc) {
            return ['error' => 'Insufficient available balance · need ' . number_format($marginUsc) . ' USC · have ' . number_format($available) . ' USC'];
        }
        
        // Check daily limits
        $dailyCheck = $this->checkDailyLimits($userId, $settings);
        if (isset($dailyCheck['error'])) return $dailyCheck;
        
        // Check open trades count
        $openCount = DB::table('aurum_virtual_trades')
            ->where('aurum_user_id', $userId)
            ->where('status', 'open')
            ->count();
        if ($openCount >= $settings->max_trades_per_day) {
            return ['error' => 'Daily open trade limit reached: ' . $settings->max_trades_per_day];
        }
        
        DB::beginTransaction();
        try {
            $magic = $this->generateMagicNumber($userId);
            $reference = 'UTO' . strtoupper(Str::random(10));
            
            // 1. Create order in queue
            // Check if admin has auto-approve enabled
            $autoApproveOn = \App\Services\SettingsService::get('admin_auto_approve_user_trades', false);
            $approvalStatus = $autoApproveOn ? 'approved' : 'pending';
            $approvedAt = $autoApproveOn ? now() : null;

            $orderId = DB::table('aurum_user_trade_orders')->insertGetId([
                'reference' => $reference,
                'aurum_user_id' => $userId,
                'magic_number' => $magic,
                'order_type' => $orderType,
                'symbol' => 'XAUUSDc',
                'lot_size' => $lotSize,
                'price_request' => 0, // 0 = market order
                'sl_price' => $data['sl_price'] ?? null,
                'tp_price' => $data['tp_price'] ?? null,
                'margin_required_usc' => $marginUsc,
                'status' => 'pending',
                'approval_status' => $approvalStatus,
                'approved_at' => $approvedAt,
                'source_type' => 'user_manual',
                'queued_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            
            // 2. Lock margin in wallet
            DB::table('aurum_wallets')
                ->where('aurum_user_id', $userId)
                ->update([
                    'locked_usc' => DB::raw('locked_usc + ' . $marginUsc),
                    'updated_at' => now(),
                ]);
            

            // AUTO-APPROVE · Queue to MT5 immediately if approved
            if ($autoApproveOn) {
                $mt5Uuid = 'AUR' . strtoupper(Str::random(13));
                DB::table('aurum_mt5_orders_queue')->insert([
                    'order_uuid' => $mt5Uuid,
                    'action' => $orderType === 'buy' ? 'OPEN_BUY' : 'OPEN_SELL',
                    'symbol' => 'XAUUSDc',
                    'lot_size' => $lotSize,
                    'sl_price' => $data['sl_price'] ?? null,
                    'tp_price' => $data['tp_price'] ?? null,
                    'magic_number' => $magic,
                    'comment' => 'AurumUser-' . $userId,
                    'status' => 'pending',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                // MT5 queue insertion done · linked via magic_number
            }
            
            // PHASE: Trigger agent commission (after commit · fire async)
            // Will be processed after this transaction commits
            DB::commit();
            
            return [
                'success' => true,
                'order_id' => $orderId,
                'reference' => $reference,
                'magic_number' => $magic,
                'margin_locked_usc' => $marginUsc,
                'estimated_price' => $executionPrice,
                'status' => 'pending',
                'message' => 'Order queued · EA will execute shortly',
            ];
        } catch (Exception $e) {
            DB::rollBack();
            return ['error' => 'Order failed: ' . $e->getMessage()];
        }
    }
    
    /**
     * Check daily limits
     */
    private function checkDailyLimits(int $userId, object $settings): array
    {
        $stats = DB::table('aurum_user_daily_stats')
            ->where('aurum_user_id', $userId)
            ->where('trade_date', today())
            ->first();
        
        if ($stats) {
            if ($stats->loss_limit_reached) {
                return ['error' => 'Daily loss limit reached · trading paused until tomorrow'];
            }
            if ($stats->total_trades >= $settings->max_trades_per_day) {
                return ['error' => 'Daily trade limit reached: ' . $settings->max_trades_per_day];
            }
            if ($stats->total_loss_usc >= $settings->max_daily_loss_usc) {
                return ['error' => 'Daily loss limit reached: ' . number_format($settings->max_daily_loss_usc) . ' USC'];
            }
        }
        
        return ['ok' => true];
    }
    
    /**
     * EA confirms order executed · create virtual_trade
     */
    public function confirmOrderExecuted(int $orderId, int $mt5Ticket, float $executionPrice): array
    {
        $order = DB::table('aurum_user_trade_orders')->find($orderId);
        if (!$order) return ['error' => 'Order not found'];
        if ($order->status !== 'pending' && $order->status !== 'sent_to_ea') {
            return ['error' => 'Order status invalid: ' . $order->status];
        }
        
        DB::beginTransaction();
        try {
            $reference = 'VT' . strtoupper(Str::random(10));
            
            // Create virtual trade
            $vtId = DB::table('aurum_virtual_trades')->insertGetId([
                'reference' => $reference,
                'aurum_user_id' => $order->aurum_user_id,
                'order_id' => $orderId,
                'magic_number' => $order->magic_number,
                'mt5_ticket' => $mt5Ticket,
                'trade_type' => $order->order_type,
                'symbol' => $order->symbol,
                'lot_size' => $order->lot_size,
                'entry_price' => $executionPrice,
                'current_price' => $executionPrice,
                'sl_price' => $order->sl_price,
                'tp_price' => $order->tp_price,
                'margin_locked_usc' => $order->margin_required_usc,
                'status' => 'open',
                'source_type' => $order->source_type,
                'source_signal_id' => $order->source_signal_id,
                'opened_at' => now(),
                'last_price_update_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            
            // Update order
            DB::table('aurum_user_trade_orders')
                ->where('id', $orderId)
                ->update([
                    'status' => 'executed',
                    'mt5_ticket' => $mt5Ticket,
                    'execution_price' => $executionPrice,
                    'executed_at' => now(),
                    'updated_at' => now(),
                ]);
            
            // Update daily stats
            DB::table('aurum_user_daily_stats')->updateOrInsert(
                ['aurum_user_id' => $order->aurum_user_id, 'trade_date' => today()],
                [
                    'total_trades' => DB::raw('total_trades + 1'),
                    'open_trades' => DB::raw('open_trades + 1'),
                    'updated_at' => now(),
                ]
            );
            

            // PHASE LEARNING: Capture context at trade open
            try {
                (new \App\Services\Learning\PatternLearningService())->captureUserTradeContext($vtId);
            } catch (\Exception $le) {
                \Log::error('Context capture failed: ' . $le->getMessage());
            }
            DB::commit();
            return ['success' => true, 'virtual_trade_id' => $vtId];
        } catch (Exception $e) {
            DB::rollBack();
            return ['error' => $e->getMessage()];
        }
    }
    
    /**
     * Close a virtual trade (called when MT5 closes real position)
     */
    public function closeVirtualTrade(int $vtId, float $exitPrice, string $reason = 'manual'): array
    {
        $vt = DB::table('aurum_virtual_trades')->find($vtId);
        if (!$vt) return ['error' => 'Virtual trade not found'];
        if ($vt->status !== 'open') return ['error' => 'Trade already closed: ' . $vt->status];
        
        DB::beginTransaction();
        try {
            // Calculate P&L
            $pnlUsd = $this->calculatePnl($vt->trade_type, (float)$vt->entry_price, $exitPrice, (float)$vt->lot_size);
            $pnlUsc = (int)round($pnlUsd * 100);
            
            // Calculate fee (10% on profit, 2% on loss)
            $feeUsc = $pnlUsc > 0 
                ? (int)round($pnlUsc * self::PROFIT_FEE_PERCENT / 100) 
                : (int)round(abs($pnlUsc) * self::LOSS_FEE_PERCENT / 100);
            $netPnlUsc = $pnlUsc - $feeUsc;
            
            // Determine status
            $statusMap = [
                'tp_hit' => 'closed_tp',
                'sl_hit' => 'closed_sl',
                'manual' => 'closed_manual',
                'admin' => 'closed_admin',
                'margin_call' => 'closed_margin_call',
            ];
            $newStatus = $statusMap[$reason] ?? 'closed_manual';
            
            // Update virtual trade
            DB::table('aurum_virtual_trades')
                ->where('id', $vtId)
                ->update([
                    'exit_price' => $exitPrice,
                    'current_price' => $exitPrice,
                    'pnl_usc' => $pnlUsc,
                    'fee_usc' => $feeUsc,
                    'net_pnl_usc' => $netPnlUsc,
                    'status' => $newStatus,
                    'closed_at' => now(),
                    'close_reason' => $reason,
                    'updated_at' => now(),
                ]);
            
            // Unlock margin
            DB::table('aurum_wallets')
                ->where('aurum_user_id', $vt->aurum_user_id)
                ->update([
                    'locked_usc' => DB::raw('locked_usc - ' . $vt->margin_locked_usc),
                    'updated_at' => now(),
                ]);
            
            // Apply P&L to wallet (net of fee)
            if ($netPnlUsc > 0) {
                $this->walletService->credit(
                    $vt->aurum_user_id,
                    $netPnlUsc,
                    'profit',
                    "Trade {$vt->reference} closed · {$reason} · P&L $" . ($netPnlUsc/100),
                    ['vt_id' => $vtId, 'gross_pnl' => $pnlUsc, 'fee' => $feeUsc]
                );
            } elseif ($netPnlUsc < 0) {
                $this->walletService->debit(
                    $vt->aurum_user_id,
                    abs($netPnlUsc),
                    'loss',
                    "Trade {$vt->reference} closed · {$reason} · Loss $" . abs($netPnlUsc/100),
                    ['vt_id' => $vtId]
                );
            }
            
            // Update daily stats
            DB::table('aurum_user_daily_stats')->updateOrInsert(
                ['aurum_user_id' => $vt->aurum_user_id, 'trade_date' => today()],
                [
                    'open_trades' => DB::raw('GREATEST(open_trades - 1, 0)'),
                    'total_pnl_usc' => DB::raw('total_pnl_usc + ' . $netPnlUsc),
                    'total_profit_usc' => DB::raw('total_profit_usc + ' . max(0, $netPnlUsc)),
                    'total_loss_usc' => DB::raw('total_loss_usc + ' . abs(min(0, $netPnlUsc))),
                    'total_fees_usc' => DB::raw('total_fees_usc + ' . $feeUsc),
                    'updated_at' => now(),
                ]
            );
            
            DB::commit();
            
            // Process agent commission · safe after commit
            try {
                (new \App\Services\CommissionService())->processTradeCommission($vtId);
            } catch (\Exception $ce) {
                \Log::error('Commission processing failed: ' . $ce->getMessage());
            }
            // PHASE LEARNING: Capture trade outcome for pattern learning
            
            try {
                (new \App\Services\Learning\PatternLearningService())->processTradeOutcome($vtId);
            } catch (\Exception $le) {
                \Log::error('Learning service failed: ' . $le->getMessage());
            }
            
            return [
                'success' => true,
                'pnl_usc' => $pnlUsc,
                'fee_usc' => $feeUsc,
                'net_pnl_usc' => $netPnlUsc,
                'status' => $newStatus,
            ];
        } catch (Exception $e) {
            DB::rollBack();
            return ['error' => $e->getMessage()];
        }
    }
    
    /**
     * Calculate P&L for a trade
     * @return int P&L in USC (pip-based: $1 price * 0.01 lot = 1 USC)
     */
    public function calculatePnl(string $tradeType, float $entryPrice, float $exitPrice, float $lotSize): int
    {
        $priceDiff = $tradeType === 'buy'
            ? ($exitPrice - $entryPrice)
            : ($entryPrice - $exitPrice);
        // USC pip-based: $1 price * 0.01 lot = 1 USC
        return (int)round($priceDiff * $lotSize * 100);
    }
    
    /**
     * Update floating P&L for all open trades (called per-second/minute)
     */
    public function updateFloatingPnl(): array
    {
        $price = $this->getCurrentPrice();
        if (!$price) return ['error' => 'No price data'];
        
        $openTrades = DB::table('aurum_virtual_trades')->where('status', 'open')->get();
        $updated = 0;
        
        foreach ($openTrades as $vt) {
            $currentPrice = $vt->trade_type === 'buy' ? $price['bid'] : $price['ask'];
            // calculatePnl now returns USC directly
            $pnlUsc = $this->calculatePnl($vt->trade_type, (float)$vt->entry_price, $currentPrice, (float)$vt->lot_size);
            
            DB::table('aurum_virtual_trades')
                ->where('id', $vt->id)
                ->update([
                    'current_price' => $currentPrice,
                    'floating_pnl_usc' => $pnlUsc,
                    'last_price_update_at' => now(),
                ]);
            $updated++;
        }
        
        return ['success' => true, 'updated' => $updated, 'price' => $price];
    }
    
    /**
     * Run margin watcher · per-user check
     */
    public function runMarginWatcher(): array
    {
        $usersAtRisk = [];
        $totalClosed = 0;
        
        // Get all users with open trades
        $usersWithOpenTrades = DB::table('aurum_virtual_trades')
            ->where('status', 'open')
            ->select('aurum_user_id')
            ->distinct()
            ->pluck('aurum_user_id');
        
        foreach ($usersWithOpenTrades as $userId) {
            $result = $this->checkUserMargin($userId);
            if ($result['action_triggered']) {
                $usersAtRisk[] = $userId;
                $totalClosed += $result['trades_closed'];
            }
        }
        
        return [
            'success' => true,
            'users_checked' => count($usersWithOpenTrades),
            'users_at_risk' => count($usersAtRisk),
            'trades_closed' => $totalClosed,
        ];
    }
    
    /**
     * Check single user's margin (per-user isolation)
     */
    public function checkUserMargin(int $userId): array
    {
        $settings = $this->getSettings($userId);
        $threshold = $settings->margin_call_threshold_usc;
        
        $wallet = DB::table('aurum_wallets')->where('aurum_user_id', $userId)->first();
        if (!$wallet) return ['error' => 'No wallet', 'action_triggered' => false];
        
        // Sum floating P&L from open trades
        $openTrades = DB::table('aurum_virtual_trades')
            ->where('aurum_user_id', $userId)
            ->where('status', 'open')
            ->get();
        
        $floatingPnl = $openTrades->sum('floating_pnl_usc');
        $projectedBalance = $wallet->balance_usc + $floatingPnl;
        
        $logId = DB::table('aurum_margin_watcher_log')->insertGetId([
            'aurum_user_id' => $userId,
            'balance_usc' => $wallet->balance_usc,
            'floating_pnl_usc' => $floatingPnl,
            'projected_balance_usc' => $projectedBalance,
            'threshold_usc' => $threshold,
            'action_triggered' => false,
            'trades_closed' => 0,
            'checked_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        
        $actionTriggered = false;
        $tradesClosed = 0;
        $closedTickets = [];
        
        // If projected balance below threshold · close all open trades
        if ($projectedBalance < $threshold) {
            foreach ($openTrades as $vt) {
                // Queue MT5 close (EA will pick up)
                DB::table('aurum_user_trade_orders')->insert([
                    'reference' => 'CLO' . strtoupper(Str::random(10)),
                    'aurum_user_id' => $userId,
                    'magic_number' => $vt->magic_number,
                    'order_type' => $vt->trade_type === 'buy' ? 'sell' : 'buy', // Opposite to close
                    'symbol' => $vt->symbol,
                    'lot_size' => $vt->lot_size,
                    'margin_required_usc' => 0,
                    'status' => 'pending',
                    'source_type' => 'admin_copy',
                    'mt5_ticket' => $vt->mt5_ticket, // Indicates close existing
                    'metadata' => json_encode(['close_reason' => 'margin_call', 'vt_id' => $vt->id]) ?? null,
                    'queued_at' => now(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                
                $closedTickets[] = $vt->mt5_ticket;
                $tradesClosed++;
            }
            
            $actionTriggered = true;
            
            // Update log
            DB::table('aurum_margin_watcher_log')->where('id', $logId)->update([
                'action_triggered' => true,
                'trades_closed' => $tradesClosed,
                'closed_tickets' => json_encode($closedTickets),
                'updated_at' => now(),
            ]);
        }
        
        return [
            'user_id' => $userId,
            'balance_usc' => $wallet->balance_usc,
            'floating_pnl_usc' => $floatingPnl,
            'projected_balance_usc' => $projectedBalance,
            'threshold_usc' => $threshold,
            'action_triggered' => $actionTriggered,
            'trades_closed' => $tradesClosed,
        ];
    }

    /**
     * Auto-sync: Match approved orders with MT5 execution · create virtual trades
     */
    public function autoSyncExecutedOrders(int $userId = null): int
    {
        // Catch both: pending awaiting MT5 + executed but no VT
        $query = DB::table('aurum_user_trade_orders')
            ->where('approval_status', 'approved')
            ->where(function($q) {
                $q->where(function($q2) {
                    $q2->where('status', 'pending')->whereNull('mt5_ticket');
                })->orWhere(function($q2) {
                    $q2->where('status', 'executed')
                       ->whereNotNull('mt5_ticket')
                       ->whereNotIn('mt5_ticket', DB::table('aurum_virtual_trades')->pluck('mt5_ticket'));
                });
            });
        
        if ($userId) $query->where('aurum_user_id', $userId);
        
        $awaitingOrders = $query->get();
        $synced = 0;
        
        foreach ($awaitingOrders as $awaiting) {
            $mt5Result = DB::table('aurum_mt5_orders_queue')
                ->where('magic_number', $awaiting->magic_number)
                ->where('status', 'success')
                ->whereNotNull('result_ticket')
                ->orderBy('id', 'desc')
                ->first();
            
            if (!$mt5Result) continue;
            
            // Update order to executed
            DB::table('aurum_user_trade_orders')->where('id', $awaiting->id)->update([
                'status' => 'executed',
                'mt5_ticket' => $mt5Result->result_ticket,
                'executed_at' => $mt5Result->executed_at ?? now(),
                'updated_at' => now(),
            ]);
            
            // Create virtual trade if not exists
            $existingVT = DB::table('aurum_virtual_trades')
                ->where('mt5_ticket', $mt5Result->result_ticket)
                ->first();
            
            if (!$existingVT) {
                $pos = DB::table('aurum_mt5_positions')
                    ->where('mt5_ticket', $mt5Result->result_ticket)
                    ->first();
                
                if ($pos) {
                    DB::table('aurum_virtual_trades')->insert([
                        'reference' => 'VT' . date('YmdHis') . str_pad((string)$awaiting->aurum_user_id, 3, '0', STR_PAD_LEFT) . strtoupper(Str::random(3)),
                        'aurum_user_id' => $awaiting->aurum_user_id,
                        'order_id' => $awaiting->id,
                        'symbol' => $pos->symbol,
                        'trade_type' => strtolower($pos->direction),
                        'lot_size' => $pos->lot_size,
                        'entry_price' => $pos->open_price,
                        'current_price' => $pos->current_price,
                        'sl_price' => $pos->sl_price,
                        'tp_price' => $pos->tp_price,
                        'mt5_ticket' => $pos->mt5_ticket,
                        'magic_number' => $awaiting->magic_number,
                        'margin_locked_usc' => $awaiting->margin_required_usc,
                        'floating_pnl_usc' => 0,
                        'fee_usc' => 0,
                        'net_pnl_usc' => 0,
                        'status' => 'open',
                        'source_type' => 'user_manual',
                        'opened_at' => $pos->opened_at,
                        'last_price_update_at' => now(),
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                    $synced++;
                }
            }
        }
        
        // Also detect closures · VT open but MT5 position closed
        $stuckClosed = DB::table('aurum_virtual_trades as vt')
            ->join('aurum_mt5_positions as p', 'vt.mt5_ticket', '=', 'p.mt5_ticket')
            ->where('vt.status', 'open')
            ->where('p.status', 'closed')
            ->when($userId, function($q) use ($userId) { return $q->where('vt.aurum_user_id', $userId); })
            ->select('vt.*', 'p.current_price as exit_price')
            ->get();
        
        foreach ($stuckClosed as $vt) {
            $exitPrice = (float)$vt->exit_price;
            $priceDiff = $vt->trade_type === 'buy' ? ($exitPrice - (float)$vt->entry_price) : ((float)$vt->entry_price - $exitPrice);
            $pnlUsc = (int)round($priceDiff * (float)$vt->lot_size * 100);
            
            $feeUsc = 0;
            if ($pnlUsc > 0) $feeUsc = (int)round($pnlUsc * 10 / 100);
            elseif ($pnlUsc < 0) $feeUsc = (int)round(abs($pnlUsc) * 2 / 100);
            $netPnlUsc = $pnlUsc - $feeUsc;
            
            $closeStatus = 'closed_manual';
            if ($vt->tp_price && abs($exitPrice - (float)$vt->tp_price) < 0.5) $closeStatus = 'closed_tp';
            elseif ($vt->sl_price && abs($exitPrice - (float)$vt->sl_price) < 0.5) $closeStatus = 'closed_sl';
            
            DB::table('aurum_virtual_trades')->where('id', $vt->id)->update([
                'exit_price' => $exitPrice, 'current_price' => $exitPrice,
                'floating_pnl_usc' => $pnlUsc, 'fee_usc' => $feeUsc, 'net_pnl_usc' => $netPnlUsc,
                'status' => $closeStatus, 'closed_at' => now(), 'updated_at' => now(),
            ]);
            
            DB::table('aurum_wallets')->where('aurum_user_id', $vt->aurum_user_id)->update([
                'locked_usc' => DB::raw('GREATEST(0, locked_usc - ' . $vt->margin_locked_usc . ')'),
                'balance_usc' => DB::raw('balance_usc + ' . $netPnlUsc),
                'total_pnl_usc' => DB::raw('total_pnl_usc + ' . $netPnlUsc),
                'total_fees_paid_usc' => DB::raw('total_fees_paid_usc + ' . $feeUsc),
                'updated_at' => now(),
            ]);
        }
        
        return $synced;
    }
}

