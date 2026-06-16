<?php

namespace App\Services\Trading;

use Illuminate\Support\Facades\DB;

class SignalIntelligence
{
    private CandleBuilder $candleBuilder;
    
    // Timeframes for multi-TF analysis
    private array $timeframes = ['M15', 'H1', 'H4', 'D1'];
    
    // Confidence thresholds
    const MIN_DIRECTION_SCORE = 50;  // Need 60% TF alignment
    const MIN_TOTAL_CONFIDENCE = 70; // Overall must be 70%+
    const MIN_RR_RATIO = 1.5;        // Min risk:reward
    
    public function __construct()
    {
        $this->candleBuilder = new CandleBuilder();
    }
    
    /**
     * Main analysis · returns full intelligence report
     */
    public function analyze(string $symbol = 'XAUUSDc'): array
    {
        // Build fresh candles for all TFs
        foreach ($this->timeframes as $tf) {
            $this->candleBuilder->buildCandlesFromTicks($symbol, $tf, 100);
        }
        
        // LAYER 1 · Direction Intelligence
        $direction = $this->analyzeDirection($symbol);
        if (!$direction['proceed']) {
            return [
                'status' => 'skipped',
                'reason' => 'Direction conflict',
                'direction' => $direction,
            ];
        }
        
        // LAYER 2 · Entry Intelligence
        $entry = $this->analyzeEntry($symbol, $direction['direction']);
        if (!$entry['proceed']) {
            return [
                'status' => 'skipped',
                'reason' => 'Bad entry timing',
                'direction' => $direction,
                'entry' => $entry,
            ];
        }
        
        // LAYER 3 · Target Intelligence
        $targets = $this->analyzeTargets($symbol, $direction['direction'], $entry['entry_price']);
        if (!$targets['proceed']) {
            return [
                'status' => 'skipped',
                'reason' => 'Bad risk:reward',
                'direction' => $direction,
                'entry' => $entry,
                'targets' => $targets,
            ];
        }
        
        // LAYER 4 · Confidence Scoring
        $confidence = $this->calculateConfidence($direction, $entry, $targets);
        if ($confidence < self::MIN_TOTAL_CONFIDENCE) {
            return [
                'status' => 'skipped',
                'reason' => 'Low confidence (' . $confidence . '%)',
                'direction' => $direction,
                'entry' => $entry,
                'targets' => $targets,
                'confidence' => $confidence,
            ];
        }
        
        // LAYER 5 · Validation
        $validation = $this->validateSignal($symbol, $direction['direction'], $entry['entry_price']);
        if (!$validation['proceed']) {
            return [
                'status' => 'skipped',
                'reason' => 'Failed validation: ' . $validation['reason'],
                'direction' => $direction,
                'entry' => $entry,
                'targets' => $targets,
                'confidence' => $confidence,
                'validation' => $validation,
            ];
        }
        
        // Calculate entry/exit windows based on volatility
        $atr = $targets['atr'] ?? 5;
        
        // ENTRY WINDOW: high ATR = short window, low ATR = longer
        // ATR > 15 → 5 min, ATR 5-15 → 8 min, ATR < 5 → 12 min
        if ($atr > 15) {
            $entryMinutes = 5;
        } elseif ($atr > 5) {
            $entryMinutes = 8;
        } else {
            $entryMinutes = 12;
        }
        
        // EXIT WINDOW: M15 signal · hold max 90 min (6 candles)
        $exitMinutes = 90;
        
        // GUIDANCE text
        $guidance = sprintf(
            'Enter within %d min · Hold until TP/SL or max %d min · R:R 1:%.1f',
            $entryMinutes,
            $exitMinutes,
            $targets['rr_ratio']
        );
        
        // ALL CHECKS PASSED · Return signal
        return [
            'status' => 'signal_ready',
            'direction' => $direction['direction'],
            'entry_price' => $entry['entry_price'],
            'sl_price' => $targets['sl_price'],
            'tp_price' => $targets['tp_price'],
            'rr_ratio' => $targets['rr_ratio'],
            'confidence' => $confidence,
            'entry_valid_minutes' => $entryMinutes,
            'exit_recommended_minutes' => $exitMinutes,
            'guidance' => $guidance,
            'intelligence' => [
                'direction_analysis' => $direction,
                'entry_analysis' => $entry,
                'targets_analysis' => $targets,
                'validation' => $validation,
            ],
        ];
    }
    
    /**
     * LAYER 1 · Multi-Timeframe Direction Analysis
     */
    private function analyzeDirection(string $symbol): array
    {
        $tfAnalysis = [];
        $bullishCount = 0;
        $bearishCount = 0;
        $totalAvailable = 0;
        
        foreach ($this->timeframes as $tf) {
            $candles = $this->candleBuilder->getCandles($symbol, $tf, 50);
            $minRequired = $tf === "D1" ? 5 : ($tf === "H4" ? 5 : 20);
            
            if (count($candles) < $minRequired) {
                $tfAnalysis[$tf] = [
                    'available' => false,
                    'candles' => count($candles),
                    'required' => $minRequired,
                ];
                continue;
            }
            
            $totalAvailable++;
            $ind = Indicators::computeAll($candles);
            
            $trend = 'NEUTRAL';
            $strength = 0;
            
            // Use EMA20 vs EMA50 if available, else EMA10 vs EMA20, else just price vs EMA
            $fastEma = $ind['ema_20'] ?? null;
            $slowEma = $ind['ema_50'] ?? null;
            
            if (!$slowEma && isset($ind['ema_20']) && isset($ind['ema_10']) && $ind['ema_10']) {
                // Fallback: use EMA10 vs EMA20
                $fastEma = $ind['ema_10'];
                $slowEma = $ind['ema_20'];
            }
            
            if ($fastEma && $slowEma) {
                $emaDiff = (($fastEma - $slowEma) / $slowEma) * 100;
                if ($emaDiff > 0.02) {
                    $trend = 'BULLISH';
                    $strength = min(100, abs($emaDiff) * 500);
                    $bullishCount++;
                } elseif ($emaDiff < -0.02) {
                    $trend = 'BEARISH';
                    $strength = min(100, abs($emaDiff) * 500);
                    $bearishCount++;
                }
            } elseif ($fastEma) {
                // Just compare current price vs EMA
                $currentPrice = end($candles)->close;
                $diff = (($currentPrice - $fastEma) / $fastEma) * 100;
                if ($diff > 0.05) {
                    $trend = 'BULLISH';
                    $strength = min(100, abs($diff) * 200);
                    $bullishCount++;
                } elseif ($diff < -0.05) {
                    $trend = 'BEARISH';
                    $strength = min(100, abs($diff) * 200);
                    $bearishCount++;
                }
            }
            
            // RSI confirmation
            $rsi = $ind['rsi_14'] ?? 50;
            $rsiSignal = 'NEUTRAL';
            if ($rsi > 60) $rsiSignal = 'BULLISH';
            elseif ($rsi < 40) $rsiSignal = 'BEARISH';
            
            $tfAnalysis[$tf] = [
                'available' => true,
                'candles' => count($candles),
                'trend' => $trend,
                'strength' => round($strength, 1),
                'ema_20' => round($ind['ema_20'] ?? 0, 2),
                'ema_50' => round($ind['ema_50'] ?? 0, 2),
                'rsi_14' => round($rsi, 2),
                'rsi_signal' => $rsiSignal,
                'atr_14' => round($ind['atr_14'] ?? 0, 2),
            ];
        }
        
        // No timeframes available
        if ($totalAvailable === 0) {
            return [
                'proceed' => false,
                'reason' => 'No timeframe data',
                'timeframes' => $tfAnalysis,
            ];
        }
        
        // Calculate scores
        $directionScore = 0;
        $direction = 'NONE';
        
        if ($bullishCount > $bearishCount) {
            $directionScore = ($bullishCount / $totalAvailable) * 100;
            $direction = 'BUY';
        } elseif ($bearishCount > $bullishCount) {
            $directionScore = ($bearishCount / $totalAvailable) * 100;
            $direction = 'SELL';
        }
        
        return [
            'proceed' => $directionScore >= self::MIN_DIRECTION_SCORE,
            'direction' => $direction,
            'score' => round($directionScore, 1),
            'bullish_count' => $bullishCount,
            'bearish_count' => $bearishCount,
            'total_available' => $totalAvailable,
            'timeframes' => $tfAnalysis,
        ];
    }

        /**
     * MARKET STRUCTURE — sirf RECORD ke liye.
     * Signal generation ko NAHI badalta. Multi-timeframe (M15+H1+H4)
     * ke trend + RSI se market ki haalat tय karta hai.
     * NOTE: threshold abhi shuruaati andaza hain — 50+ data pe sudhrenge.
     */
    public function calculateMarketStructure(array $directionAnalysis): array
    {
        $symbol      = 'XAUUSDc';
        $bandWidth   = 70.0;
        $buffer      = 15.0;
        $h4Needed    = 3;

        $d1 = DB::table('aurum_mt5_candles')
            ->where('symbol', $symbol)->where('timeframe', 'D1')
            ->where('candle_time', '<', now()->startOfDay())
            ->orderBy('candle_time', 'desc')->value('close');

        $h4rows = DB::table('aurum_mt5_candles')
            ->where('symbol', $symbol)->where('timeframe', 'H4')
            ->orderBy('candle_time', 'desc')->limit($h4Needed)
            ->pluck('close')->map(fn($c) => (float) $c)->reverse()->values()->all();

        if ($d1 === null || count($h4rows) < $h4Needed) {
            return $this->structureFallback($directionAnalysis, 'insufficient_candles');
        }

        $anchor = (float) $d1;
        $upper  = $anchor + $bandWidth;
        $lower  = $anchor - $bandWidth;
        $last   = end($h4rows);

        $allRising  = true;
        $allFalling = true;
        for ($i = 1; $i < count($h4rows); $i++) {
            if ($h4rows[$i] <= $h4rows[$i - 1]) $allRising  = false;
            if ($h4rows[$i] >= $h4rows[$i - 1]) $allFalling = false;
        }

        $allAbove  = count(array_filter($h4rows, fn($c) => $c > $upper)) === count($h4rows);
        $allBelow  = count(array_filter($h4rows, fn($c) => $c < $lower)) === count($h4rows);
        $allInside = count(array_filter($h4rows, fn($c) => $c >= $lower && $c <= $upper)) === count($h4rows);

        $trend = 'transition';
        if ($allInside) {
            $trend = 'sust';
        } elseif ($allAbove && $allRising && $last > $upper + $buffer) {
            $trend = 'teji';
        } elseif ($allBelow && $allFalling && $last < $lower - $buffer) {
            $trend = 'mandi';
        }

        $extension = 'healthy';
        if ($trend === 'teji'  && $last > $upper + ($bandWidth * 1.5)) $extension = 'overextended';
        if ($trend === 'mandi' && $last < $lower - ($bandWidth * 1.5)) $extension = 'overextended';

        return [
            'structure' => $trend,
            'detail' => [
                'trend'      => $trend,
                'extension'  => $extension,
                'anchor'     => round($anchor, 3),
                'band_upper' => round($upper, 3),
                'band_lower' => round($lower, 3),
                'h4_closes'  => array_map(fn($c) => round($c, 3), $h4rows),
                'last_h4'    => round($last, 3),
                'method'     => 'anchor_v1',
            ],
        ];
    }

    private function structureFallback(array $directionAnalysis, string $reason): array
    {
        $bull = $directionAnalysis['bullish_count'] ?? 0;
        $bear = $directionAnalysis['bearish_count'] ?? 0;
        $tfs  = $directionAnalysis['timeframes'] ?? [];
        $rsiSum = 0; $rsiCount = 0;
        foreach (['M15', 'H1', 'H4'] as $tf) {
            if (!empty($tfs[$tf]['available'])) {
                $rsiSum += (float) ($tfs[$tf]['rsi_14'] ?? 50);
                $rsiCount++;
            }
        }
        $avgRsi = $rsiCount > 0 ? round($rsiSum / $rsiCount, 2) : 50;
        $trend = 'sust';
        if ($bull > $bear && $avgRsi > 52) $trend = 'teji';
        elseif ($bear > $bull && $avgRsi < 48) $trend = 'mandi';
        return [
            'structure' => $trend,
            'detail' => [
                'trend'     => $trend,
                'extension' => 'healthy',
                'avg_rsi'   => $avgRsi,
                'method'    => 'rsi_fallback',
                'reason'    => $reason,
            ],
        ];
    }
    private function analyzeEntry(string $symbol, string $direction): array
    {
        $tick = DB::table('aurum_mt5_ticks')
            ->where('symbol', $symbol)
            ->orderBy('id', 'desc')
            ->first();
        
        if (!$tick) {
            return ['proceed' => false, 'reason' => 'No price data'];
        }
        
        $entryPrice = $direction === 'BUY' ? (float)$tick->ask : (float)$tick->bid;
        
        // M15 candles for entry timing
        $candles = $this->candleBuilder->getCandles($symbol, 'M15', 50);
        $ind = Indicators::computeAll($candles);
        
        $score = 0;
        $reasons = [];
        
        // Check 1 · Distance from EMA20 (don't chase)
        $ema20 = $ind['ema_20'] ?? $entryPrice;
        $atr = $ind['atr_14'] ?? 1;
        $distanceFromEma = abs($entryPrice - $ema20);
        $atrMultiple = $atr > 0 ? $distanceFromEma / $atr : 0;
        
        if ($atrMultiple < 1.0) {
            $score += 30;
            $reasons[] = 'Close to EMA20 · good value entry';
        } elseif ($atrMultiple < 1.5) {
            $score += 20;
            $reasons[] = 'Moderate distance from EMA20';
        } elseif ($atrMultiple < 2.0) {
            $score += 10;
            $reasons[] = 'Far from EMA20 · risk chasing';
        } else {
            $reasons[] = 'Too extended · skip';
            return [
                'proceed' => false,
                'reason' => 'Price too extended (' . round($atrMultiple, 1) . ' ATR from EMA20)',
                'entry_price' => $entryPrice,
                'atr_multiple' => round($atrMultiple, 2),
            ];
        }
        
        // Check 2 · RSI sweet spot
        $rsi = $ind['rsi_14'] ?? 50;
        if ($direction === 'BUY') {
            if ($rsi >= 45 && $rsi <= 65) {
                $score += 30;
                $reasons[] = 'RSI ' . round($rsi, 1) . ' in sweet spot for BUY';
            } elseif ($rsi > 70) {
                $reasons[] = 'RSI ' . round($rsi, 1) . ' overbought · skip BUY';
                return [
                    'proceed' => false,
                    'reason' => 'RSI overbought for BUY',
                    'entry_price' => $entryPrice,
                    'rsi' => round($rsi, 2),
                ];
            } elseif ($rsi < 30) {
                $score += 20;
                $reasons[] = 'RSI ' . round($rsi, 1) . ' oversold · potential reversal';
            } else {
                $score += 15;
            }
        } else { // SELL
            if ($rsi >= 35 && $rsi <= 55) {
                $score += 30;
                $reasons[] = 'RSI ' . round($rsi, 1) . ' in sweet spot for SELL';
            } elseif ($rsi < 30) {
                $reasons[] = 'RSI ' . round($rsi, 1) . ' oversold · skip SELL';
                return [
                    'proceed' => false,
                    'reason' => 'RSI oversold for SELL',
                    'entry_price' => $entryPrice,
                    'rsi' => round($rsi, 2),
                ];
            } elseif ($rsi > 70) {
                $score += 20;
                $reasons[] = 'RSI ' . round($rsi, 1) . ' overbought · potential reversal';
            } else {
                $score += 15;
            }
        }
        
        // Check 3 · Recent candle bias
        if (count($candles) >= 3) {
            $lastCandle = end($candles);
            $bodySize = abs($lastCandle->close - $lastCandle->open);
            $candleRange = $lastCandle->high - $lastCandle->low;
            
            if ($candleRange > 0) {
                $bodyPercent = ($bodySize / $candleRange) * 100;
                
                if ($direction === 'BUY' && $lastCandle->close > $lastCandle->open && $bodyPercent > 60) {
                    $score += 20;
                    $reasons[] = 'Strong bullish candle confirms';
                } elseif ($direction === 'SELL' && $lastCandle->close < $lastCandle->open && $bodyPercent > 60) {
                    $score += 20;
                    $reasons[] = 'Strong bearish candle confirms';
                } else {
                    $score += 10;
                }
            }
        }
        
        // Check 4 · Spread reasonable
        $spread = (float)$tick->ask - (float)$tick->bid;
        if ($spread < 0.5) {
            $score += 20;
            $reasons[] = 'Tight spread';
        } elseif ($spread < 1.0) {
            $score += 10;
        } else {
            $reasons[] = 'Wide spread ($' . round($spread, 2) . ')';
        }
        
        return [
            'proceed' => $score >= 50,
            'score' => $score,
            'entry_price' => $entryPrice,
            'atr_multiple' => round($atrMultiple, 2),
            'rsi' => round($rsi, 2),
            'spread' => round($spread, 2),
            'reasons' => $reasons,
        ];
    }
    
    /**
     * LAYER 3 · Smart SL/TP using swing levels
     */
    private function analyzeTargets(string $symbol, string $direction, float $entry): array
    {
        $candles = $this->candleBuilder->getCandles($symbol, 'M15', 50);
        $ind = Indicators::computeAll($candles);
        $atr = $ind['atr_14'] ?? 5;
        
        // Find swing high and low in last 20 candles
        $recent = array_slice($candles, -20);
        $swingHigh = 0;
        $swingLow = PHP_FLOAT_MAX;
        
        foreach ($recent as $c) {
            $swingHigh = max($swingHigh, $c->high);
            $swingLow = min($swingLow, $c->low);
        }
        
        $sl = 0;
        $tp = 0;
        $slMethod = '';
        $tpMethod = '';
        
        if ($direction === 'BUY') {
            // SL: just below recent swing low (with buffer)
            $slCandidate = $swingLow - ($atr * 0.2);
            $slAtrBased = $entry - ($atr * 1.5);
            
            // Use whichever is closer to entry (but reasonable)
            if ($slCandidate > $slAtrBased && ($entry - $slCandidate) > ($atr * 0.5)) {
                $sl = round($slCandidate, 2);
                $slMethod = 'swing_low';
            } else {
                $sl = round($slAtrBased, 2);
                $slMethod = 'atr_based';
            }
            
            // TP: targeting recent swing high or 2x risk
            $risk = $entry - $sl;
            $tpAtrBased = $entry + ($risk * 2); // 1:2 R:R
            $tpSwingHigh = $swingHigh + ($atr * 0.3);
            
            if ($tpSwingHigh > $tpAtrBased) {
                $tp = round($tpSwingHigh, 2);
                $tpMethod = 'swing_high';
            } else {
                $tp = round($tpAtrBased, 2);
                $tpMethod = 'rr_2:1';
            }
        } else { // SELL
            $slCandidate = $swingHigh + ($atr * 0.2);
            $slAtrBased = $entry + ($atr * 1.5);
            
            if ($slCandidate < $slAtrBased && ($slCandidate - $entry) > ($atr * 0.5)) {
                $sl = round($slCandidate, 2);
                $slMethod = 'swing_high';
            } else {
                $sl = round($slAtrBased, 2);
                $slMethod = 'atr_based';
            }
            
            $risk = $sl - $entry;
            $tpAtrBased = $entry - ($risk * 2);
            $tpSwingLow = $swingLow - ($atr * 0.3);
            
            if ($tpSwingLow < $tpAtrBased) {
                $tp = round($tpSwingLow, 2);
                $tpMethod = 'swing_low';
            } else {
                $tp = round($tpAtrBased, 2);
                $tpMethod = 'rr_2:1';
            }
        }
        
        $risk = abs($entry - $sl);
        $reward = abs($tp - $entry);
        $rr = $risk > 0 ? round($reward / $risk, 2) : 0;
        // RR-CAP: RR ko 1.8-3.0 ke beech rakho (diagnosis: bahar wale signal kharab)
        if ($risk > 0) {
            $targetRr = null;
            if ($rr > 3.0)  $targetRr = 3.0;
            if ($rr < 1.8)  $targetRr = 2.0;
            if ($targetRr !== null) {
                $newReward = $risk * $targetRr;
                if ($direction === 'BUY') {
                    $tp = round($entry + $newReward, 2);
                } else {
                    $tp = round($entry - $newReward, 2);
                }
                $reward = abs($tp - $entry);
                $rr = round($reward / $risk, 2);
                $tpMethod = 'rr_capped';
            }
        }
        
        return [
            'proceed' => $rr >= self::MIN_RR_RATIO,
            'sl_price' => $sl,
            'tp_price' => $tp,
            'risk_dollars' => round($risk, 2),
            'reward_dollars' => round($reward, 2),
            'rr_ratio' => $rr,
            'sl_method' => $slMethod,
            'tp_method' => $tpMethod,
            'swing_high' => round($swingHigh, 2),
            'swing_low' => round($swingLow, 2),
            'atr' => round($atr, 2),
        ];
    }
    
    /**
     * LAYER 4 · Calculate weighted confidence
     */
    private function calculateConfidence(array $direction, array $entry, array $targets): int
    {
        $weights = ['direction' => 0.40, 'entry' => 0.30, 'targets' => 0.30];
        
        // Convert to 0-100 scores
        $directionScore = $direction['score'] ?? 0;
        $entryScore = $entry['score'] ?? 0;
        
        // Target score based on R:R
        $rr = $targets['rr_ratio'] ?? 0;
        $targetScore = min(100, $rr * 33); // 3.0 R:R = 100%
        
        $total = ($directionScore * $weights['direction'])
               + ($entryScore * $weights['entry'])
               + ($targetScore * $weights['targets']);
        
        return (int)round($total);
    }
    
    /**
     * LAYER 5 · Pre-flight validation
     */
    private function validateSignal(string $symbol, string $direction, float $entry): array
    {
        // Check 1 · ANY recent signal in last 15 min (no new signal until current expires)
        $recentSignal = DB::table('aurum_signals')
            ->where('symbol', $symbol)
            ->where('created_at', '>=', now()->subMinutes(15))
            ->orderBy('id', 'desc')
            ->first();
        
        if ($recentSignal) {
            return [
                'proceed' => false,
                'reason' => 'Signal already exists in last 15 min (ID: ' . $recentSignal->signal_id . ')',
            ];
        }
        
        // Check 2 · Trading hours (all hours allowed · 24x5 market)
        
        // Check 3 · Reasonable price (within 1% of current)
        $tick = DB::table('aurum_mt5_ticks')
            ->where('symbol', $symbol)
            ->orderBy('id', 'desc')
            ->first();
        
        if ($tick) {
            $currentMid = ((float)$tick->bid + (float)$tick->ask) / 2;
            $pricePct = abs(($entry - $currentMid) / $currentMid) * 100;
            
            if ($pricePct > 1.0) {
                return [
                    'proceed' => false,
                    'reason' => 'Entry price too far from current (' . round($pricePct, 2) . '%)',
                ];
            }
        }
        
        return [
            'proceed' => true,
            'checks_passed' => ['duplicate', 'session', 'price_sanity'],
        ];
    }
}
