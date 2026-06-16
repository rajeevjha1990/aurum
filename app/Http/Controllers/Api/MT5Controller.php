<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MT5Controller extends Controller
{
    /**
     * Simple secret check
     */
    private function verifySecret(Request $request): bool
    {
        $providedSecret = $request->input('secret') ?? $request->header('X-Aurum-Secret');
        return $providedSecret === env('AURUM_MT5_HMAC_SECRET');
    }

    /**
     * POST /api/mt5/tick · Receive bid/ask
     */
    public function receiveTick(Request $request)
    {
        if (!$this->verifySecret($request)) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        $validated = $request->validate([
            'symbol' => 'required|string|max:20',
            'bid' => 'required|numeric',
            'ask' => 'required|numeric',
            'timestamp' => 'required',
        ]);

        $spreadPips = round(($validated['ask'] - $validated['bid']) * 100, 2);

        DB::table('aurum_mt5_ticks')->insert([
            'symbol' => $validated['symbol'],
            'bid' => $validated['bid'],
            'ask' => $validated['ask'],
            'spread_pips' => $spreadPips,
            'tick_time' => is_numeric($validated['timestamp']) 
                ? date('Y-m-d H:i:s', (int)$validated['timestamp']) 
                : $validated['timestamp'],
            'received_at' => now(),
        ]);


        // PHASE 17: Update floating P&L for all open virtual trades
        try {
            $bid = (float)$validated['bid'];
            $ask = (float)$validated['ask'];
            $contractSize = 100; // XAUUSDc contract size
            
            $openTrades = DB::table('aurum_virtual_trades')->where('status', 'open')->get();
            $affectedUsers = [];
            
            foreach ($openTrades as $vt) {
                $currentPrice = $vt->trade_type === 'buy' ? $bid : $ask;
                $priceDiff = $vt->trade_type === 'buy' 
                    ? ($currentPrice - (float)$vt->entry_price) 
                    : ((float)$vt->entry_price - $currentPrice);
                // USC pip-based: $1 price × 0.01 lot = 1 USC
                // Formula: pnl_usc = price_diff × lot_size × 100
                $pnlUsc = (int)round($priceDiff * (float)$vt->lot_size * 100);
                
                DB::table('aurum_virtual_trades')
                    ->where('id', $vt->id)
                    ->update([
                        'current_price' => $currentPrice,
                        'floating_pnl_usc' => $pnlUsc,
                        'last_price_update_at' => now(),
                    ]);
                
                $affectedUsers[$vt->aurum_user_id] = true;
            }
            
            // PHASE 17: Margin watcher · check each affected user
            if (count($affectedUsers) > 0) {
                $service = new \App\Services\Trading\UserTradeService();
                foreach (array_keys($affectedUsers) as $userId) {
                    $service->checkUserMargin($userId);
                }
            }
        } catch (\Exception $e) {
            \Log::error('Tick P&L update failed: ' . $e->getMessage());
        }
        // Cleanup old ticks (keep last 1000)
        // AUTO-BUILD CANDLES · run on every tick · all timeframes
        try {
            $tickId = DB::table('aurum_mt5_ticks')->latest('id')->value('id') ?? 0;
            $candleBuilder = new \App\Services\Trading\CandleBuilder();
            
            // M1 every tick
            $candleBuilder->buildCandlesFromTicks($validated['symbol'], 'M1', 200);
            
            // M5 every 5th tick
            if ($tickId % 5 === 0) {
                $candleBuilder->buildCandlesFromTicks($validated['symbol'], 'M5', 200);
            }
            
            // M15 every 15th tick
            if ($tickId % 15 === 0) {
                $candleBuilder->buildCandlesFromTicks($validated['symbol'], 'M15', 200);
            }
            
            // H1 every 60th tick
            if ($tickId % 60 === 0) {
                $candleBuilder->buildCandlesFromTicks($validated['symbol'], 'H1', 200);
            }
            
            // H4 every 240th tick (~4 hours of ticks)
            if ($tickId % 240 === 0) {
                $candleBuilder->buildCandlesFromTicks($validated['symbol'], 'H4', 100);
            }
            
            // D1 every 1440th tick (~daily)
            if ($tickId % 1440 === 0) {
                $candleBuilder->buildCandlesFromTicks($validated['symbol'], 'D1', 50);
            }
        } catch (\Exception $e) {
            \Log::error('Candle build failed: ' . $e->getMessage());
        }

        return response()->json([
            'status' => 'received',
            'symbol' => $validated['symbol'],
            'bid' => $validated['bid'],
            'ask' => $validated['ask'],
        ]);
    }

    /**
     * GET /api/mt5/orders/pending · EA polls
     */
    public function getPendingOrders(Request $request)
    {
        if (!$this->verifySecret($request)) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        $pendingOrders = DB::table('aurum_mt5_orders_queue')
            ->where('status', 'pending')
            ->orderBy('id', 'asc')
            ->limit(10)
            ->get();

        if ($pendingOrders->count() > 0) {
            DB::table('aurum_mt5_orders_queue')
                ->whereIn('id', $pendingOrders->pluck('id'))
                ->update([
                    'status' => 'sent',
                    'sent_at' => now(),
                ]);
        }

        return response()->json([
            'count' => $pendingOrders->count(),
            'orders' => $pendingOrders->map(function ($order) {
                return [
                    'uuid' => $order->order_uuid,
                    'action' => $order->action,
                    'symbol' => $order->symbol,
                    'lot' => $order->lot_size,
                    'sl' => $order->sl_price,
                    'tp' => $order->tp_price,
                    'ticket' => $order->mt5_ticket,
                    'magic' => $order->magic_number,
                    'comment' => $order->comment,
                ];
            }),
        ]);
    }

    /**
     * POST /api/mt5/order-result · EA reports execution
     */
    public function orderResult(Request $request)
    {
        if (!$this->verifySecret($request)) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        $validated = $request->validate([
            'uuid' => 'required|string',
            'status' => 'required|in:success,failed',
            'ticket' => 'nullable|integer',
            'price' => 'nullable|numeric',
            'error' => 'nullable|string',
        ]);

        DB::table('aurum_mt5_orders_queue')
            ->where('order_uuid', $validated['uuid'])
            ->update([
                'status' => $validated['status'],
                'result_ticket' => $validated['ticket'] ?? null,
                'result_price' => $validated['price'] ?? null,
                'error_message' => $validated['error'] ?? null,
                'executed_at' => now(),
            ]);

        // If successful BUY/SELL · create position record
        if ($validated['status'] === 'success' && $validated['ticket']) {
            $order = DB::table('aurum_mt5_orders_queue')
                ->where('order_uuid', $validated['uuid'])
                ->first();
            
            if ($order && in_array($order->action, ['OPEN_BUY', 'OPEN_SELL'])) {
                DB::table('aurum_mt5_positions')->updateOrInsert(
                    ['mt5_ticket' => $validated['ticket']],
                    [
                        'symbol' => $order->symbol,
                        'direction' => $order->action === 'OPEN_BUY' ? 'BUY' : 'SELL',
                        'lot_size' => $order->lot_size,
                        'open_price' => $validated['price'],
                        'current_price' => $validated['price'],
                        'sl_price' => $order->sl_price,
                        'tp_price' => $order->tp_price,
                        'magic_number' => $order->magic_number,
                        'comment' => $order->comment,
                        'status' => 'open',
                        'opened_at' => now(),
                        'last_updated_at' => now(),
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]
                );
            }
            
            // If CLOSE · mark position closed
            if ($order && $order->action === 'CLOSE' && $order->mt5_ticket) {
                DB::table('aurum_mt5_positions')
                    ->where('mt5_ticket', $order->mt5_ticket)
                    ->update(['status' => 'closed', 'last_updated_at' => now()]);
            }
        }

        return response()->json(['status' => 'recorded']);
    }

    /**
     * POST /api/mt5/account-info · EA reports balance
     */
    public function accountInfo(Request $request)
    {
        if (!$this->verifySecret($request)) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        $validated = $request->validate([
            'login' => 'required|integer',
            'balance' => 'required|numeric',
            'equity' => 'required|numeric',
            'margin' => 'required|numeric',
            'free_margin' => 'required|numeric',
            'floating_pnl' => 'nullable|numeric',
            'open_positions' => 'nullable|integer',
            'broker' => 'nullable|string',
            'server' => 'nullable|string',
            'currency' => 'nullable|string',
        ]);

        DB::table('aurum_mt5_account_state')->insert([
            'account_login' => $validated['login'],
            'broker' => $validated['broker'] ?? 'Exness',
            'server' => $validated['server'] ?? null,
            'currency' => $validated['currency'] ?? 'USD',
            'balance' => $validated['balance'],
            'equity' => $validated['equity'],
            'margin' => $validated['margin'],
            'free_margin' => $validated['free_margin'],
            'floating_pnl' => $validated['floating_pnl'] ?? 0,
            'open_positions_count' => $validated['open_positions'] ?? 0,
            'reported_at' => now(),
        ]);

        return response()->json(['status' => 'recorded']);
    }

    /**
     * POST /api/mt5/heartbeat
     */
    public function heartbeat(Request $request)
    {
        if (!$this->verifySecret($request)) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        DB::table('aurum_mt5_heartbeats')->insert([
            'ea_version' => $request->input('version', '1.0'),
            'symbol' => $request->input('symbol', 'XAUUSDc'),
            'ping_ms' => $request->input('ping_ms'),
            'heartbeat_at' => now(),
        ]);

        $count = DB::table('aurum_mt5_heartbeats')->count();
        if ($count > 100) {
            $cutoff = DB::table('aurum_mt5_heartbeats')
                ->orderBy('id', 'desc')
                ->skip(100)
                ->take(1)
                ->value('id');
            if ($cutoff) {
                DB::table('aurum_mt5_heartbeats')->where('id', '<', $cutoff)->delete();
            }
        }

        return response()->json([
            'status' => 'alive',
            'server_time' => now()->toIso8601String(),
        ]);
    }

    /**
     * POST /api/mt5/positions/update
     * EA reports active position P&L (every 30 sec)
     */
    public function positionsUpdate(Request $request)
    {
        if (!$this->verifySecret($request)) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        $validated = $request->validate([
            'positions' => 'required|array',
            'positions.*.ticket' => 'required|integer',
            'positions.*.direction' => 'required|in:BUY,SELL',
            'positions.*.symbol' => 'required|string',
            'positions.*.lot' => 'required|numeric',
            'positions.*.open_price' => 'required|numeric',
            'positions.*.current_price' => 'required|numeric',
            'positions.*.sl' => 'nullable|numeric',
            'positions.*.tp' => 'nullable|numeric',
            'positions.*.pnl' => 'required|numeric',
            'positions.*.pnl_pips' => 'required|numeric',
            'positions.*.swap' => 'nullable|numeric',
            'positions.*.commission' => 'nullable|numeric',
            'positions.*.magic' => 'required|integer',
            'positions.*.comment' => 'nullable|string',
            'positions.*.opened_at' => 'required',
        ]);

        $aurumMagic = (int)env('AURUM_MT5_MAGIC_NUMBER', 20260515);
        $reportedTickets = [];

        foreach ($validated['positions'] as $pos) {
            // Only track Aurum magic positions
            if ((int)$pos['magic'] !== $aurumMagic) {
                continue;
            }

            $reportedTickets[] = $pos['ticket'];

            DB::table('aurum_mt5_positions')->updateOrInsert(
                ['mt5_ticket' => $pos['ticket']],
                [
                    'symbol' => $pos['symbol'],
                    'direction' => $pos['direction'],
                    'lot_size' => $pos['lot'],
                    'open_price' => $pos['open_price'],
                    'current_price' => $pos['current_price'],
                    'sl_price' => $pos['sl'] ?? null,
                    'tp_price' => $pos['tp'] ?? null,
                    'floating_pnl' => $pos['pnl'],
                    'floating_pnl_pips' => $pos['pnl_pips'],
                    'swap' => $pos['swap'] ?? 0,
                    'commission' => $pos['commission'] ?? 0,
                    'magic_number' => $pos['magic'],
                    'comment' => $pos['comment'] ?? null,
                    'status' => 'open',
                    'opened_at' => is_numeric($pos['opened_at']) 
                        ? date('Y-m-d H:i:s', (int)$pos['opened_at']) 
                        : $pos['opened_at'],
                    'last_updated_at' => now(),
                    'updated_at' => now(),
                ]
            );
        }

        // Detect closed positions (in DB but not reported by EA)
        $openInDb = DB::table('aurum_mt5_positions')
            ->where('status', 'open')
            
            ->pluck('mt5_ticket')
            ->toArray();
        
        $closedTickets = array_diff($openInDb, $reportedTickets);

        if (count($closedTickets) > 0) {
            foreach ($closedTickets as $ticket) {
                $this->detectClosure($ticket);
            }
        }

        return response()->json([
            'status' => 'recorded',
            'reported' => count($reportedTickets),
            'closed_detected' => count($closedTickets),
        ]);
    }

    /**
     * POST /api/mt5/position/closed
     * EA reports specific position closure with details
     */
    public function positionClosed(Request $request)
    {
        if (!$this->verifySecret($request)) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        $validated = $request->validate([
            'ticket' => 'required|integer',
            'close_price' => 'required|numeric',
            'gross_pnl' => 'required|numeric',
            'swap' => 'nullable|numeric',
            'commission' => 'nullable|numeric',
            'close_reason' => 'nullable|string',
            'closed_at' => 'required',
        ]);

        $position = DB::table('aurum_mt5_positions')
            ->where('mt5_ticket', $validated['ticket'])
            ->first();

        if (!$position) {
            return response()->json(['error' => 'Position not found'], 404);
        }

        $netPnl = $validated['gross_pnl'] + ($validated['swap'] ?? 0) - ($validated['commission'] ?? 0);
        $outcome = $netPnl > 0.01 ? 'win' : ($netPnl < -0.01 ? 'loss' : 'breakeven');
        
        // Determine close reason
        $closeReason = $validated['close_reason'] ?? 'other';
        if (!in_array($closeReason, ['tp_hit', 'sl_hit', 'manual', 'admin_close', 'other'])) {
            // Auto-detect based on close price
            if ($position->tp_price && abs($validated['close_price'] - $position->tp_price) < 0.10) {
                $closeReason = 'tp_hit';
            } elseif ($position->sl_price && abs($validated['close_price'] - $position->sl_price) < 0.10) {
                $closeReason = 'sl_hit';
            } else {
                $closeReason = 'manual';
            }
        }

        // Calculate pips
        $pnlPips = $position->direction === 'BUY' 
            ? round(($validated['close_price'] - $position->open_price) * 100, 2)
            : round(($position->open_price - $validated['close_price']) * 100, 2);

        $closedAt = is_numeric($validated['closed_at']) 
            ? date('Y-m-d H:i:s', (int)$validated['closed_at']) 
            : $validated['closed_at'];
        
        $durationSec = strtotime($closedAt) - strtotime($position->opened_at);

        // Insert to closed trades
        DB::table('aurum_mt5_closed_trades')->insert([
            'mt5_ticket' => $validated['ticket'],
            'order_uuid' => null,
            'symbol' => $position->symbol,
            'direction' => $position->direction,
            'lot_size' => $position->lot_size,
            'open_price' => $position->open_price,
            'close_price' => $validated['close_price'],
            'sl_price' => $position->sl_price,
            'tp_price' => $position->tp_price,
            'magic_number' => $position->magic_number,
            'comment' => $position->comment,
            'gross_pnl' => $validated['gross_pnl'],
            'pnl_pips' => $pnlPips,
            'swap' => $validated['swap'] ?? 0,
            'commission' => $validated['commission'] ?? 0,
            'net_pnl' => $netPnl,
            'outcome' => $outcome,
            'close_reason' => $closeReason,
            'duration_seconds' => max(0, $durationSec),
            'opened_at' => $position->opened_at,
            'closed_at' => $closedAt,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Mark as closed in active positions
        DB::table('aurum_mt5_positions')
            ->where('mt5_ticket', $validated['ticket'])
            ->update([
                'status' => 'closed',
                'current_price' => $validated['close_price'],
                'last_updated_at' => now(),
            ]);

        // PHASE 8: Auto-calculate fee on close
        $closedTradeId = DB::table('aurum_mt5_closed_trades')
            ->where('mt5_ticket', $validated['ticket'])
            ->latest('id')
            ->value('id');
        
        $feeResult = null;
        if ($closedTradeId) {
            try {
                $feeCalculator = new \App\Services\Trading\FeeCalculator();
                $feeResult = $feeCalculator->processFeeForTrade($closedTradeId);
            } catch (\Exception $e) {
                \Log::error('Fee calc error: ' . $e->getMessage());
            }
        }

        // POOL TRADE DETECTION · Magic numbers starting with '99' are pool trades
        $poolHookResult = null;
        if ($position->magic_number && substr((string)$position->magic_number, 0, 2) === '99') {
            $poolTradeId = (int)substr((string)$position->magic_number, 2);
            try {
                $poolService = new \App\Services\Trading\PoolTradeService();
                $poolHookResult = $poolService->closePoolTrade($poolTradeId, $validated['close_price']);
            } catch (\Exception $e) {
                \Log::error('Pool close hook error: ' . $e->getMessage());
            }
        }

        return response()->json([
            'status' => 'closed_recorded',
            'outcome' => $outcome,
            'net_pnl' => $netPnl,
            'fee' => $feeResult,
        ]);
    }

    /**
     * Helper: Detect closure when position disappears from EA reports
     */
    private function detectClosure(int $ticket): void
    {
        $position = DB::table('aurum_mt5_positions')->where('mt5_ticket', $ticket)->first();
        if (!$position) return;

        // SYNC FIX (2026-06-01): Insert into closed_trades for manual closes
        // Bug fix: detectClosure was not recording history when EA detected gap (manual close).
        $existsInClosed = DB::table('aurum_mt5_closed_trades')
            ->where('mt5_ticket', $ticket)
            ->exists();

        if (!$existsInClosed) {
            $grossPnl = (float) $position->floating_pnl;
            $swap = (float) ($position->swap ?? 0);
            $commission = (float) ($position->commission ?? 0);
            $netPnl = $grossPnl + $swap - $commission;
            $openPrice = (float) $position->open_price;
            $currentPrice = (float) $position->current_price;

            $outcome = $netPnl > 0.01 ? 'win' : ($netPnl < -0.01 ? 'loss' : 'breakeven');

            $pnlPips = $position->direction === 'BUY'
                ? round(($currentPrice - $openPrice) * 100, 2)
                : round(($openPrice - $currentPrice) * 100, 2);

            // Detect close reason from price proximity to SL/TP
            $closeReason = 'manual';
            if ($position->tp_price && abs($currentPrice - (float)$position->tp_price) < 0.50) {
                $closeReason = 'tp_hit';
            } elseif ($position->sl_price && abs($currentPrice - (float)$position->sl_price) < 0.50) {
                $closeReason = 'sl_hit';
            }

            DB::table('aurum_mt5_closed_trades')->insert([
                'mt5_ticket' => $position->mt5_ticket,
                'order_uuid' => null,
                'symbol' => $position->symbol,
                'direction' => $position->direction,
                'lot_size' => $position->lot_size,
                'open_price' => $openPrice,
                'close_price' => $currentPrice,
                'sl_price' => $position->sl_price,
                'tp_price' => $position->tp_price,
                'magic_number' => $position->magic_number,
                'comment' => $position->comment,
                'gross_pnl' => $grossPnl,
                'pnl_pips' => $pnlPips,
                'swap' => $swap,
                'commission' => $commission,
                'net_pnl' => $netPnl,
                'outcome' => $outcome,
                'close_reason' => $closeReason,
                'duration_seconds' => max(0, strtotime('now') - strtotime($position->opened_at)),
                'opened_at' => $position->opened_at,
                'closed_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // Mark MT5 position closed
        DB::table('aurum_mt5_positions')
            ->where('mt5_ticket', $ticket)
            ->update(['status' => 'closed', 'last_updated_at' => now()]);
        
        // SYNC: Close virtual trades linked to this ticket
        $vts = DB::table('aurum_virtual_trades')
            ->where('mt5_ticket', $ticket)
            ->where('status', 'open')
            ->get();
        
        foreach ($vts as $vt) {
            $exitPrice = $position->current_price;
            
            // Calculate P&L · USC pip-based
            $priceDiff = $vt->trade_type === 'buy'
                ? ($exitPrice - (float)$vt->entry_price)
                : ((float)$vt->entry_price - $exitPrice);
            $pnlUsc = (int)round($priceDiff * (float)$vt->lot_size * 100);
            
            // Platform fee: 10% on win, 2% on loss
            $feeUsc = 0;
            if ($pnlUsc > 0) {
                $feeUsc = (int)round($pnlUsc * 10 / 100);
            } elseif ($pnlUsc < 0) {
                $feeUsc = (int)round(abs($pnlUsc) * 2 / 100);
            }
            $netPnlUsc = $pnlUsc - $feeUsc;
            
            // Determine close reason
            $closeStatus = 'closed_manual';
            if ($vt->tp_price && abs($exitPrice - (float)$vt->tp_price) < 0.5) {
                $closeStatus = 'closed_tp';
            } elseif ($vt->sl_price && abs($exitPrice - (float)$vt->sl_price) < 0.5) {
                $closeStatus = 'closed_sl';
            }
            
            // Update virtual trade
            DB::table('aurum_virtual_trades')->where('id', $vt->id)->update([
                'exit_price' => $exitPrice,
                'current_price' => $exitPrice,
                'floating_pnl_usc' => $pnlUsc,
                'fee_usc' => $feeUsc,
                'net_pnl_usc' => $netPnlUsc,
                'status' => $closeStatus,
                'closed_at' => now(),
                'updated_at' => now(),
            ]);
            
            // Wallet · release margin + credit net P&L
            DB::table('aurum_wallets')
                ->where('aurum_user_id', $vt->aurum_user_id)
                ->update([
                    'locked_usc' => DB::raw('GREATEST(0, locked_usc - ' . $vt->margin_locked_usc . ')'),
                    'balance_usc' => DB::raw('balance_usc + ' . $netPnlUsc),
                    'total_pnl_usc' => DB::raw('total_pnl_usc + ' . $netPnlUsc),
                    'total_fees_paid_usc' => DB::raw('total_fees_paid_usc + ' . $feeUsc),
                    'updated_at' => now(),
                ]);
            
            // Notify user
            try {
                \App\Services\NotificationService::notify(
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
            } catch (\Exception $e) {}
        }
        
        // POOL TRADE CHECK · if magic starts with '99', distribute pool
        if ($position->magic_number && substr((string)$position->magic_number, 0, 2) === '99') {
            $poolTradeId = (int)substr((string)$position->magic_number, 2);
            try {
                $poolService = new \App\Services\Trading\PoolTradeService();
                $poolService->closePoolTrade($poolTradeId, $position->current_price);
            } catch (\Exception $e) {
                \Log::error('Pool close in detectClosure: ' . $e->getMessage());
            }
        }
    }

    /**
     * GET /api/mt5/status · Admin check
     */
    public function status(Request $request)
    {
        $lastTick = DB::table('aurum_mt5_ticks')->latest('id')->first();
        $lastHeartbeat = DB::table('aurum_mt5_heartbeats')->latest('id')->first();
        $lastAccount = DB::table('aurum_mt5_account_state')->latest('id')->first();
        $pendingOrders = DB::table('aurum_mt5_orders_queue')->where('status', 'pending')->count();
        $activePositions = DB::table('aurum_mt5_positions')->where('status', 'open')->count();

        return response()->json([
            'last_tick' => $lastTick,
            'last_heartbeat' => $lastHeartbeat,
            'last_account' => $lastAccount,
            'pending_orders' => $pendingOrders,
            'active_aurum_positions' => $activePositions,
            'server_time' => now()->toIso8601String(),
        ]);
    }
}
