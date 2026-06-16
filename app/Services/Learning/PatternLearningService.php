<?php

namespace App\Services\Learning;

use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class PatternLearningService
{
    public function captureMarketSnapshot(string $symbol = 'XAUUSDc'): int
    {
        $tick = DB::table('aurum_mt5_ticks')
            ->where('symbol', $symbol)
            ->orderBy('id', 'desc')
            ->first();
        
        if (!$tick) return 0;
        
        $recentTicks = DB::table('aurum_mt5_ticks')
            ->where('symbol', $symbol)
            ->orderBy('id', 'desc')
            ->limit(50)
            ->pluck('bid')
            ->toArray();
        
        $indicators = $this->calculateIndicators($recentTicks);
        $trend = $this->detectTrend($recentTicks);
        
        return DB::table('aurum_market_snapshots')->insertGetId([
            'symbol' => $symbol,
            'price' => $tick->bid,
            'indicators' => json_encode($indicators),
            'trend_direction' => $trend,
            'volatility' => $indicators['atr'] ?? 0,
            'captured_at' => now(),
        ]);
    }
    
    private function calculateIndicators(array $prices): array
    {
        if (count($prices) < 14) return [];
        
        $prices = array_reverse($prices);
        $current = end($prices);
        
        $rsi = $this->calculateRSI($prices, 14);
        $ma9 = array_sum(array_slice($prices, -9)) / 9;
        $ma21 = array_sum(array_slice($prices, -21)) / min(21, count($prices));
        
        $maCross = null;
        if (count($prices) >= 22) {
            $prevMa9 = array_sum(array_slice($prices, -10, 9)) / 9;
            $prevMa21 = array_sum(array_slice($prices, -22, 21)) / 21;
            
            if ($prevMa9 < $prevMa21 && $ma9 > $ma21) $maCross = 'bullish';
            elseif ($prevMa9 > $prevMa21 && $ma9 < $ma21) $maCross = 'bearish';
        }
        
        $atr = $this->calculateATR($prices, 14);
        
        return [
            'price' => round($current, 2),
            'rsi' => round($rsi, 2),
            'ma9' => round($ma9, 2),
            'ma21' => round($ma21, 2),
            'ma_cross' => $maCross,
            'atr' => round($atr, 2),
            'price_above_ma9' => $current > $ma9,
            'price_above_ma21' => $current > $ma21,
        ];
    }
    
    private function calculateRSI(array $prices, int $period = 14): float
    {
        if (count($prices) < $period + 1) return 50;
        
        $gains = $losses = 0;
        $recent = array_slice($prices, -$period - 1);
        
        for ($i = 1; $i < count($recent); $i++) {
            $diff = $recent[$i] - $recent[$i - 1];
            if ($diff > 0) $gains += $diff;
            else $losses += abs($diff);
        }
        
        if ($losses == 0) return 100;
        
        $avgGain = $gains / $period;
        $avgLoss = $losses / $period;
        $rs = $avgGain / $avgLoss;
        
        return 100 - (100 / (1 + $rs));
    }
    
    private function calculateATR(array $prices, int $period = 14): float
    {
        if (count($prices) < 2) return 0;
        
        $ranges = [];
        for ($i = 1; $i < count($prices); $i++) {
            $ranges[] = abs($prices[$i] - $prices[$i - 1]);
        }
        
        $recent = array_slice($ranges, -$period);
        return count($recent) > 0 ? array_sum($recent) / count($recent) : 0;
    }
    
    private function detectTrend(array $prices): string
    {
        if (count($prices) < 20) return 'sideways';
        
        $prices = array_reverse($prices);
        $first = array_slice($prices, 0, 10);
        $last = array_slice($prices, -10);
        
        $avgFirst = array_sum($first) / count($first);
        $avgLast = array_sum($last) / count($last);
        
        $diff = (($avgLast - $avgFirst) / $avgFirst) * 100;
        
        if ($diff > 0.3) return 'bullish';
        if ($diff < -0.3) return 'bearish';
        return 'sideways';
    }
    
    public function detectPatterns(array $indicators, string $direction): array
    {
        $matched = [];
        $patterns = DB::table('aurum_trade_patterns')->where('is_active', 1)->get();
        
        foreach ($patterns as $pattern) {
            $conditions = json_decode($pattern->conditions, true);
            if (($conditions['direction'] ?? null) !== $direction) continue;
            
            $match = true;
            
            if (isset($conditions['rsi'])) {
                [$op, $val] = $conditions['rsi'];
                $currentRsi = $indicators['rsi'] ?? 50;
                if ($op === '<' && $currentRsi >= $val) $match = false;
                if ($op === '>' && $currentRsi <= $val) $match = false;
            }
            
            if (isset($conditions['ma_cross'])) {
                if (($indicators['ma_cross'] ?? null) !== $conditions['ma_cross']) $match = false;
            }
            
            if (isset($conditions['trend'])) {
                if (($indicators['trend'] ?? null) !== $conditions['trend']) $match = false;
            }
            
            if ($match) $matched[] = $pattern->pattern_key;
        }
        
        return $matched;
    }
    
    public function captureUserTradeContext(int $virtualTradeId): ?int
    {
        $vt = DB::table('aurum_virtual_trades')->find($virtualTradeId);
        if (!$vt) return null;
        
        $recentTicks = DB::table('aurum_mt5_ticks')
            ->where('symbol', $vt->symbol)
            ->where('received_at', '<=', $vt->opened_at)
            ->orderBy('id', 'desc')
            ->limit(50)
            ->pluck('bid')
            ->toArray();
        
        $indicators = $this->calculateIndicators($recentTicks);
        $trend = $this->detectTrend($recentTicks);
        $indicators['trend'] = $trend;
        
        $detectedPatterns = $this->detectPatterns($indicators, $vt->trade_type);
        
        return DB::table('aurum_user_trade_contexts')->insertGetId([
            'virtual_trade_id' => $virtualTradeId,
            'aurum_user_id' => $vt->aurum_user_id,
            'indicator_snapshot' => json_encode($indicators),
            'market_context' => json_encode(['trend' => $trend, 'price' => $vt->entry_price]),
            'detected_patterns' => json_encode($detectedPatterns),
            'trade_outcome' => 'pending',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
    
    public function processTradeOutcome(int $virtualTradeId): array
    {
        $vt = DB::table('aurum_virtual_trades')->find($virtualTradeId);
        if (!$vt || $vt->status === 'open') return ['error' => 'Trade still open'];
        
        $context = DB::table('aurum_user_trade_contexts')
            ->where('virtual_trade_id', $virtualTradeId)
            ->first();
        
        if (!$context) return ['error' => 'No context found'];
        
        $outcome = $vt->net_pnl_usc > 0 ? 'win' : 'loss';
        
        DB::table('aurum_user_trade_contexts')
            ->where('id', $context->id)
            ->update([
                'trade_outcome' => $outcome,
                'trade_pnl_usc' => $vt->net_pnl_usc,
                'updated_at' => now(),
            ]);
        
        $patterns = json_decode($context->detected_patterns, true) ?? [];
        $isWin = $outcome === 'win';
        
        foreach ($patterns as $patternKey) {
            $this->updatePatternStats($patternKey, $vt->trade_type, 'M15', $isWin, $vt->net_pnl_usc);
        }
        
        return [
            'success' => true,
            'outcome' => $outcome,
            'patterns_updated' => count($patterns),
        ];
    }
    
    private function updatePatternStats(string $patternKey, string $direction, string $timeframe, bool $isWin, int $pnlUsc): void
    {
        $stat = DB::table('aurum_pattern_performance')
            ->where('pattern_key', $patternKey)
            ->where('direction', $direction)
            ->where('timeframe', $timeframe)
            ->first();
        
        if (!$stat) {
            DB::table('aurum_pattern_performance')->insert([
                'pattern_key' => $patternKey,
                'direction' => $direction,
                'timeframe' => $timeframe,
                'total_signals' => 1,
                'total_wins' => $isWin ? 1 : 0,
                'total_losses' => $isWin ? 0 : 1,
                'win_rate' => $isWin ? 100 : 0,
                'total_pnl_usc' => $pnlUsc,
                'avg_win_usc' => $isWin ? $pnlUsc : 0,
                'avg_loss_usc' => !$isWin ? $pnlUsc : 0,
                'last_updated_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } else {
            $totalSignals = $stat->total_signals + 1;
            $totalWins = $stat->total_wins + ($isWin ? 1 : 0);
            $totalLosses = $stat->total_losses + ($isWin ? 0 : 1);
            $totalPnl = $stat->total_pnl_usc + $pnlUsc;
            $winRate = round(($totalWins / $totalSignals) * 100, 2);
            
            DB::table('aurum_pattern_performance')
                ->where('id', $stat->id)
                ->update([
                    'total_signals' => $totalSignals,
                    'total_wins' => $totalWins,
                    'total_losses' => $totalLosses,
                    'win_rate' => $winRate,
                    'total_pnl_usc' => $totalPnl,
                    'last_updated_at' => now(),
                    'updated_at' => now(),
                ]);
        }
    }
    
    public function getWeightedConfidence(array $matchedPatterns, string $direction, float $baseConfidence): float
    {
        if (empty($matchedPatterns)) return $baseConfidence;
        
        $totalWeight = 0;
        $weightedSum = 0;
        
        foreach ($matchedPatterns as $patternKey) {
            $pattern = DB::table('aurum_trade_patterns')->where('pattern_key', $patternKey)->first();
            if (!$pattern || !$pattern->is_active) continue;
            
            $stat = DB::table('aurum_pattern_performance')
                ->where('pattern_key', $patternKey)
                ->where('direction', $direction)
                ->where('timeframe', 'M15')
                ->first();
            
            if (!$stat || $stat->total_signals < 10) {
                $patternConfidence = 50;
            } else {
                $patternConfidence = (float)$stat->win_rate;
            }
            
            $weight = (float)$pattern->weight;
            $totalWeight += $weight;
            $weightedSum += ($patternConfidence * $weight);
        }
        
        if ($totalWeight === 0) return $baseConfidence;
        
        $patternConfidence = $weightedSum / $totalWeight;
        return round(($baseConfidence * 0.6) + ($patternConfidence * 0.4), 2);
    }
    
    public function getPatternPerformance(): array
    {
        return DB::table('aurum_pattern_performance')
            ->leftJoin('aurum_trade_patterns', 'aurum_pattern_performance.pattern_key', '=', 'aurum_trade_patterns.pattern_key')
            ->select(
                'aurum_pattern_performance.*',
                'aurum_trade_patterns.pattern_name',
                'aurum_trade_patterns.weight',
                'aurum_trade_patterns.is_active'
            )
            ->orderBy('aurum_pattern_performance.win_rate', 'desc')
            ->get()
            ->toArray();
    }
}
