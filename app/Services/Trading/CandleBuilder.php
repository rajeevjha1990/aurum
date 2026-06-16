<?php

namespace App\Services\Trading;

use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class CandleBuilder
{
    /**
     * Build candles from ticks for a given timeframe
     * Timeframes: 'M1', 'M5', 'M15', 'H1'
     */
    public function buildCandlesFromTicks(string $symbol = 'XAUUSDc', string $timeframe = 'M15', int $limit = 100): int
    {
        $minutes = $this->timeframeToMinutes($timeframe);
        
        // Get latest tick time
        $latestTick = DB::table('aurum_mt5_ticks')
            ->where('symbol', $symbol)
            ->latest('tick_time')
            ->first();
        
        if (!$latestTick) return 0;
        
        $endTime = Carbon::parse($latestTick->tick_time);
        // Cap lookback: tick-window ko 3 din pe cap karo — D1/H4 pe 100+ din ke
        // lakhon ticks load hone se OOM (512MB) hota tha.
        $windowMinutes = min($minutes * $limit, 3 * 24 * 60);
        $startTime = $endTime->copy()->subMinutes($windowMinutes);
        
        // Get all ticks in range
        $ticks = DB::table('aurum_mt5_ticks')
            ->where('symbol', $symbol)
            ->whereBetween('tick_time', [$startTime, $endTime])
            ->orderBy('tick_time')
            ->get();
        
        if ($ticks->isEmpty()) return 0;
        
        // Group ticks by candle period
        $candles = [];
        foreach ($ticks as $tick) {
            $tickTime = Carbon::parse($tick->tick_time);
            // Round down to candle period
            $candleTime = $this->roundDownToTimeframe($tickTime, $minutes);
            $candleKey = $candleTime->format('Y-m-d H:i:s');
            
            $midPrice = ((float)$tick->bid + (float)$tick->ask) / 2;
            
            if (!isset($candles[$candleKey])) {
                $candles[$candleKey] = [
                    'symbol' => $symbol,
                    'timeframe' => $timeframe,
                    'candle_time' => $candleKey,
                    'open' => $midPrice,
                    'high' => $midPrice,
                    'low' => $midPrice,
                    'close' => $midPrice,
                    'tick_volume' => 0,
                ];
            }
            
            $candles[$candleKey]['high'] = max($candles[$candleKey]['high'], $midPrice);
            $candles[$candleKey]['low'] = min($candles[$candleKey]['low'], $midPrice);
            $candles[$candleKey]['close'] = $midPrice;
            $candles[$candleKey]['tick_volume']++;
        }
        
        // Insert/update candles
        $count = 0;
        foreach ($candles as $candle) {
            DB::table('aurum_mt5_candles')->updateOrInsert(
                [
                    'symbol' => $candle['symbol'],
                    'timeframe' => $candle['timeframe'],
                    'candle_time' => $candle['candle_time'],
                ],
                array_merge($candle, [
                    'updated_at' => now(),
                    'created_at' => now(),
                ])
            );
            $count++;
        }
        
        return $count;
    }
    
    /**
     * Get last N candles
     */
    public function getCandles(string $symbol, string $timeframe, int $count = 50): array
    {
        return DB::table('aurum_mt5_candles')
            ->where('symbol', $symbol)
            ->where('timeframe', $timeframe)
            ->orderBy('candle_time', 'desc')
            ->limit($count)
            ->get()
            ->reverse()
            ->values()
            ->toArray();
    }
    
    private function timeframeToMinutes(string $tf): int
    {
        $map = [
            'M1' => 1, 'M5' => 5, 'M15' => 15, 'M30' => 30,
            'H1' => 60, 'H4' => 240, 'D1' => 1440,
        ];
        return $map[$tf] ?? 15;
    }
    
    private function roundDownToTimeframe(Carbon $time, int $minutes): Carbon
    {
        $seconds = $time->timestamp;
        $bucketSize = $minutes * 60;
        $rounded = floor($seconds / $bucketSize) * $bucketSize;
        return Carbon::createFromTimestamp($rounded);
    }
}
