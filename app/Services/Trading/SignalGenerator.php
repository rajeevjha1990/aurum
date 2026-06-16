<?php

namespace App\Services\Trading;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use App\Services\Trading\SignalPatternTracker;

class SignalGenerator
{
    private CandleBuilder $candleBuilder;
    
    public function __construct(CandleBuilder $candleBuilder = null)
    {
        $this->candleBuilder = $candleBuilder ?? new CandleBuilder();
    }
    
    /**
     * Generate signal based on current market conditions
     * Strategy: EMA crossover + RSI filter
     */
    public function generate(string $symbol = 'XAUUSDc', string $timeframe = 'M15'): array
    {
        // FORCE M15 · multi-timeframe analysis with H1 context
        $timeframe = 'M15';
        
        // Build fresh M15 candles
        $this->candleBuilder->buildCandlesFromTicks($symbol, 'M15', 100);
        // Also build H1 for context
        $this->candleBuilder->buildCandlesFromTicks($symbol, 'H1', 100);
        
        // Get M15 candles for analysis
        $candles = $this->candleBuilder->getCandles($symbol, 'M15', 60);
        if (count($candles) < 50) {
            return [
                'status' => 'insufficient_data',
                'candles' => count($candles),
                'message' => 'Need at least 50 M15 candles · have ' . count($candles),
            ];
        }
        
        // Get H1 context
        $h1Candles = $this->candleBuilder->getCandles($symbol, 'H1', 30);
        $h1Context = null;
        if (count($h1Candles) >= 20) {
            $h1Ind = Indicators::computeAll($h1Candles);
            $h1Context = [
                'rsi_14' => round($h1Ind['rsi_14'] ?? 0, 2),
                'ema_20' => round($h1Ind['ema_20'] ?? 0, 2),
                'ema_50' => round($h1Ind['ema_50'] ?? 0, 2),
                'atr_14' => round($h1Ind['atr_14'] ?? 0, 2),
                'trend' => ($h1Ind['ema_20'] ?? 0) > ($h1Ind['ema_50'] ?? 0) ? 'BULLISH' : 'BEARISH',
            ];
        }
        
        // Compute M15 indicators
        $indicators = Indicators::computeAll($candles);
        
        // Get latest tick for entry price
        $latestTick = DB::table('aurum_mt5_ticks')
            ->where('symbol', $symbol)
            ->latest('id')
            ->first();
        
        if (!$latestTick) {
            return ['status' => 'no_price', 'message' => 'No live price available'];
        }
        
        // Strategy: EMA crossover with RSI filter + ATR-based SL/TP
        $signal = $this->analyzeStrategy($indicators, $latestTick);
        
        if ($signal['action'] === 'HOLD') {
            return [
                'status' => 'no_signal',
                'reason' => $signal['reason'],
                'indicators' => $indicators,
            ];
        }
        
        // Calculate SL/TP based on ATR
        $atr = $indicators['atr_14'];
        $atrSlMult = 1.5;  // 1.5 ATR for SL
        $atrTpMult = 2.0;  // 2 ATR for TP (1:1.33 R:R)
        
        $entryPrice = $signal['action'] === 'BUY' ? (float)$latestTick->ask : (float)$latestTick->bid;
        
        if ($signal['action'] === 'BUY') {
            $slPrice = round($entryPrice - ($atr * $atrSlMult), 2);
            $tpPrice = round($entryPrice + ($atr * $atrTpMult), 2);
        } else {
            $slPrice = round($entryPrice + ($atr * $atrSlMult), 2);
            $tpPrice = round($entryPrice - ($atr * $atrTpMult), 2);
        }
        
        $slPips = abs($entryPrice - $slPrice) * 100;
        $tpPips = abs($tpPrice - $entryPrice) * 100;
        $rrRatio = $slPips > 0 ? round($tpPips / $slPips, 2) : 0;
        
        // Store signal in database
        $signalId = 'SIG' . strtoupper(Str::random(10));
        
        $dbId = DB::table('aurum_signals')->insertGetId([
            'signal_id' => $signalId,
            'symbol' => $symbol,
            'timeframe' => $timeframe,
            'direction' => $signal['action'],
            'entry_price' => $entryPrice,
            'sl_price' => $slPrice,
            'tp_price' => $tpPrice,
            'confidence' => $signal['confidence'],
            'brain_agreement' => $signal['agreement'],
            'atr_value' => $atr,
            'rr_ratio' => $rrRatio,
            'status' => 'pending',
            'market_context' => json_encode([
                'm15' => [
                    'ema_20' => round($indicators['ema_20'], 2),
                    'ema_50' => round($indicators['ema_50'], 2),
                    'rsi_14' => round($indicators['rsi_14'], 2),
                    'atr_14' => round($atr, 2),
                ],
                'h1' => $h1Context,
                'reason' => $signal['reason'],
            ]),
            'signal_time' => now(),
            'expires_at' => now()->addMinutes(15),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        
        // Auto-trade: setting ON ho aur khule signal-trade limit ke andar hon to apne-aap execute
        $autoExecuted = false;
        try {
            $autoOn = (int) DB::table('aurum_settings')->where('key', 'signal_auto_trade')->value('value');
            if ($autoOn === 1) {
                $maxOpen = (int) DB::table('aurum_settings')->where('key', 'signal_max_open')->value('value');
                // Khule trade = asli MT5 position jo abhi open hai (signal ka outcome se nahi).
                // Signal ka outcome 90-min window se aata hai — trade pehle band ho sakta hai.
                $openCount = DB::table('aurum_mt5_positions')
                    ->where('status', 'open')
                    ->count();
                // Gate guard — auto-trade tabhi jab PatternFilter "TRADE-LAYAK" de.
                // (Wahi gates jo Trade Manager / Pattern Strategy page dikhate hain — koi mismatch nahi.)
                $sigRow = DB::table('aurum_signals')->where('id', $dbId)->first();
                $mode = (string) (DB::table('aurum_settings')->where('key', 'pattern_filter_mode')->value('value') ?? 'banned_only');
                $v = (new \App\Services\Trading\PatternFilter())->evaluate($sigRow->pattern_signature ?? null, $mode);
                $gateOk = $v['allow'] && !in_array($v['reason'], ['building_sample', 'unregistered_pattern', 'no_pattern'], true);
                if ($gateOk && ($maxOpen <= 0 || $openCount < $maxOpen)) {
                    $res = $this->approveAndExecute($dbId);
                    $autoExecuted = empty($res['error']);
                }
            }
        } catch (\Throwable $e) {
            // Auto-trade fail ho to bhi signal bana rehta hai — pending, manually bheja ja sakta hai
            \Log::warning('Auto-trade fail: ' . $e->getMessage());
        }

        return [
            'status' => 'signal_generated',
            'signal_id' => $signalId,
            'db_id' => $dbId,
            'auto_executed' => $autoExecuted,
            'direction' => $signal['action'],
            'entry_price' => $entryPrice,
            'sl_price' => $slPrice,
            'tp_price' => $tpPrice,
            'sl_pips' => round($slPips, 1),
            'tp_pips' => round($tpPips, 1),
            'rr_ratio' => $rrRatio,
            'confidence' => $signal['confidence'],
            'reason' => $signal['reason'],
            'indicators' => $indicators,
        ];
    }
    
    /**
     * Analyze indicators · decide BUY/SELL/HOLD
     */
    private function analyzeStrategy(array $ind, $tick): array
    {
        $signals = [
            'ema_cross' => 'HOLD',
            'rsi' => 'HOLD',
            'price_position' => 'HOLD',
        ];
        
        $reasons = [];
        
        // 1. EMA Crossover
        if ($ind['ema_20'] && $ind['ema_50']) {
            if ($ind['ema_20'] > $ind['ema_50']) {
                $signals['ema_cross'] = 'BUY';
                $reasons[] = 'EMA20 above EMA50 (bullish trend)';
            } else {
                $signals['ema_cross'] = 'SELL';
                $reasons[] = 'EMA20 below EMA50 (bearish trend)';
            }
        }
        
        // 2. RSI Filter (avoid overbought/oversold)
        if ($ind['rsi_14']) {
            $rsi = $ind['rsi_14'];
            if ($rsi > 70) {
                $signals['rsi'] = 'SELL';  // Overbought
                $reasons[] = 'RSI ' . round($rsi, 1) . ' overbought';
            } elseif ($rsi < 30) {
                $signals['rsi'] = 'BUY';  // Oversold
                $reasons[] = 'RSI ' . round($rsi, 1) . ' oversold';
            } elseif ($rsi > 50) {
                $signals['rsi'] = 'BUY';
                $reasons[] = 'RSI ' . round($rsi, 1) . ' bullish';
            } else {
                $signals['rsi'] = 'SELL';
                $reasons[] = 'RSI ' . round($rsi, 1) . ' bearish';
            }
        }
        
        // 3. Price position vs EMA
        $midPrice = ((float)$tick->bid + (float)$tick->ask) / 2;
        if ($ind['ema_20']) {
            if ($midPrice > $ind['ema_20']) {
                $signals['price_position'] = 'BUY';
                $reasons[] = 'Price above EMA20';
            } else {
                $signals['price_position'] = 'SELL';
                $reasons[] = 'Price below EMA20';
            }
        }
        
        // Count agreements
        $buyCount = count(array_filter($signals, fn($s) => $s === 'BUY'));
        $sellCount = count(array_filter($signals, fn($s) => $s === 'SELL'));
        
        // Need at least 2/3 agreement
        $action = 'HOLD';
        $confidence = 0;
        $agreement = max($buyCount, $sellCount);
        
        if ($buyCount >= 2 && $buyCount > $sellCount) {
            $action = 'BUY';
            $confidence = round($buyCount / 3, 2);
        } elseif ($sellCount >= 2 && $sellCount > $buyCount) {
            $action = 'SELL';
            $confidence = round($sellCount / 3, 2);
        }
        
        return [
            'action' => $action,
            'confidence' => $confidence,
            'agreement' => $agreement,
            'reason' => implode(' · ', $reasons),
            'sub_signals' => $signals,
        ];
    }
    
    /**
     * Get recent signals
     */
    public function getRecentSignals(int $limit = 20): array
    {
        return DB::table('aurum_signals')
            ->orderBy('id', 'desc')
            ->limit($limit)
            ->get()
            ->toArray();
    }
    
    /**
     * Approve signal and convert to order
     */
    /**
     * Naya signal ko watching mein dale (Wait-for-Confirm flow).
     * Trade nahi lagta — sirf confirm_price, exit_price, trade_sl_price calculate hokar
     * aurum_signal_watch mein row insert hoti hai. aurum_signals.status untouched —
     * signal apna 90-min data-collection lifecycle khud chalega.
     */
    public function approveAndWatch(int $signalDbId): array
    {
        $signal = DB::table('aurum_signals')->find($signalDbId);
        if (!$signal) {
            return ['error' => 'Signal not found'];
        }
        if ($signal->status !== 'pending') {
            return ['error' => 'Signal already ' . $signal->status];
        }

        // Settings se group mode (pattern ya zone) — Trade Manager page se aata hai
        $modeRaw = DB::table('aurum_settings')->where('key', 'signal_group_mode')->value('value');
        $mode = $modeRaw === 'pattern' ? 'pattern' : 'zone';

        // Primary lookup
        if ($mode === 'pattern') {
            $primaryKey  = $signal->pattern_signature;
            $primaryType = 'pattern';
            $fallbackKey = $signal->sub_category;
            $fallbackType = 'zone';
        } else {
            $primaryKey  = $signal->sub_category;
            $primaryType = 'zone';
            $fallbackKey = $signal->pattern_signature;
            $fallbackType = 'pattern';
        }

        $profile = $primaryKey ? DB::table('aurum_group_profile')
            ->where('group_key', $primaryKey)
            ->where('group_type', $primaryType)
            ->first() : null;
        $usedType = $primaryType;
        $usedKey  = $primaryKey;

        // Fallback agar primary mein confirm_zone NULL
        if (!$profile || $profile->confirm_zone === null) {
            if ($fallbackKey) {
                $profile = DB::table('aurum_group_profile')
                    ->where('group_key', $fallbackKey)
                    ->where('group_type', $fallbackType)
                    ->first();
                $usedType = $fallbackType;
                $usedKey  = $fallbackKey;
            }
        }

        if (!$profile || $profile->confirm_zone === null || $profile->exit_zone === null) {
            return ['error' => 'no_zone_data — signal pending raha'];
        }

        $confirmZone = (float) $profile->confirm_zone;
        $exitZone    = (float) $profile->exit_zone;
        $slDist      = round($confirmZone * 0.5, 5);
        $entry       = (float) $signal->entry_price;

        if ($signal->direction === 'BUY') {
            $confirmPrice = $entry + $confirmZone;
            $exitPrice    = $entry + $exitZone;
            $tradeSlPrice = $confirmPrice - $slDist;
        } else {
            $confirmPrice = $entry - $confirmZone;
            $exitPrice    = $entry - $exitZone;
            $tradeSlPrice = $confirmPrice + $slDist;
        }

        DB::table('aurum_signal_watch')->insert([
            'signal_id'      => $signalDbId,
            'group_used'     => $usedType . ':' . $usedKey,
            'confirm_price'  => round($confirmPrice, 5),
            'exit_price'     => round($exitPrice, 5),
            'trade_sl_price' => round($tradeSlPrice, 5),
            'watch_status'   => 'watching',
            'watching_at'    => now(),
            'created_at'     => now(),
            'updated_at'     => now(),
        ]);

        return [
            'status'         => 'watching',
            'signal_id'      => $signal->signal_id,
            'group_used'     => $usedType . ':' . $usedKey,
            'confirm_price'  => round($confirmPrice, 5),
            'exit_price'     => round($exitPrice, 5),
            'trade_sl_price' => round($tradeSlPrice, 5),
            'direction'      => $signal->direction,
        ];
    }

    public function approveAndExecute(int $signalDbId): array
    {
        $signal = DB::table('aurum_signals')->find($signalDbId);
        if (!$signal) {
            return ['error' => 'Signal not found'];
        }
        
        if ($signal->status !== 'pending') {
            return ['error' => 'Signal already ' . $signal->status];
        }
        
        // Queue order in MT5 orders queue
        $orderUuid = 'SIG' . strtoupper(Str::random(10));
        // Lot size settings se — ek jagah set, har signal-trade pe wahi
        $lotRow = DB::table('aurum_settings')->where('key', 'signal_lot_size')->first();
        $lotSize = $lotRow ? (float) $lotRow->value : 0.01;
        
        $queueId = DB::table('aurum_mt5_orders_queue')->insertGetId([
            'order_uuid' => $orderUuid,
            'action' => $signal->direction === 'BUY' ? 'OPEN_BUY' : 'OPEN_SELL',
            'symbol' => $signal->symbol,
            'lot_size' => $lotSize, // signal_lot_size setting se
            'sl_price' => $signal->sl_price,
            'tp_price' => $signal->tp_price,
            'magic_number' => 20260515,
            'comment' => 'Signal-' . $signal->signal_id,
            'status' => 'pending',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        
        // Mark signal as executed
        DB::table('aurum_signals')
            ->where('id', $signalDbId)
            ->update([
                'status' => 'executed',
                'linked_trade_id' => $queueId,
                'updated_at' => now(),
            ]);
        
        return [
            'status' => 'executed',
            'signal_id' => $signal->signal_id,
            'order_uuid' => $orderUuid,
            'direction' => $signal->direction,
        ];
    }
    
    /**
     * Reject signal
     */
    public function reject(int $signalDbId, string $reason = ''): array
    {
        DB::table('aurum_signals')
            ->where('id', $signalDbId)
            ->update([
                'status' => 'rejected',
                'rejection_reason' => $reason,
                'updated_at' => now(),
            ]);
        
        return ['status' => 'rejected'];
    }
}
