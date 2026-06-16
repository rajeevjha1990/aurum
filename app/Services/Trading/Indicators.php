<?php

namespace App\Services\Trading;

class Indicators
{
    /**
     * Simple Moving Average
     */
    public static function sma(array $prices, int $period): ?float
    {
        if (count($prices) < $period) return null;
        $slice = array_slice($prices, -$period);
        return array_sum($slice) / $period;
    }
    
    /**
     * Exponential Moving Average
     */
    public static function ema(array $prices, int $period): ?float
    {
        if (count($prices) < $period) return null;
        
        $multiplier = 2 / ($period + 1);
        $ema = array_sum(array_slice($prices, 0, $period)) / $period;
        
        for ($i = $period; $i < count($prices); $i++) {
            $ema = ($prices[$i] - $ema) * $multiplier + $ema;
        }
        
        return $ema;
    }
    
    /**
     * RSI (Relative Strength Index)
     */
    public static function rsi(array $prices, int $period = 14): ?float
    {
        if (count($prices) < $period + 1) return null;
        
        $gains = [];
        $losses = [];
        
        for ($i = 1; $i < count($prices); $i++) {
            $change = $prices[$i] - $prices[$i - 1];
            $gains[] = $change > 0 ? $change : 0;
            $losses[] = $change < 0 ? abs($change) : 0;
        }
        
        $avgGain = array_sum(array_slice($gains, 0, $period)) / $period;
        $avgLoss = array_sum(array_slice($losses, 0, $period)) / $period;
        
        for ($i = $period; $i < count($gains); $i++) {
            $avgGain = ($avgGain * ($period - 1) + $gains[$i]) / $period;
            $avgLoss = ($avgLoss * ($period - 1) + $losses[$i]) / $period;
        }
        
        if ($avgLoss == 0) return 100;
        
        $rs = $avgGain / $avgLoss;
        return 100 - (100 / (1 + $rs));
    }
    
    /**
     * ATR (Average True Range)
     */
    public static function atr(array $candles, int $period = 14): ?float
    {
        if (count($candles) < $period + 1) return null;
        
        $trs = [];
        for ($i = 1; $i < count($candles); $i++) {
            $high = (float)$candles[$i]->high;
            $low = (float)$candles[$i]->low;
            $prevClose = (float)$candles[$i - 1]->close;
            
            $tr = max(
                $high - $low,
                abs($high - $prevClose),
                abs($low - $prevClose)
            );
            $trs[] = $tr;
        }
        
        if (count($trs) < $period) return null;
        
        // Initial ATR · simple average
        $atr = array_sum(array_slice($trs, 0, $period)) / $period;
        
        // Smoothed
        for ($i = $period; $i < count($trs); $i++) {
            $atr = ($atr * ($period - 1) + $trs[$i]) / $period;
        }
        
        return $atr;
    }
    
    /**
     * MACD (Moving Average Convergence Divergence)
     */
    public static function macd(array $prices, int $fast = 12, int $slow = 26, int $signal = 9): ?array
    {
        if (count($prices) < $slow + $signal) return null;
        
        $emaFast = self::ema($prices, $fast);
        $emaSlow = self::ema($prices, $slow);
        
        if ($emaFast === null || $emaSlow === null) return null;
        
        $macdLine = $emaFast - $emaSlow;
        
        // Simplified signal · would need full MACD line history
        return [
            'macd' => $macdLine,
            'fast_ema' => $emaFast,
            'slow_ema' => $emaSlow,
        ];
    }
    
    /**
     * Bollinger Bands
     */
    public static function bollinger(array $prices, int $period = 20, float $stdMultiplier = 2.0): ?array
    {
        if (count($prices) < $period) return null;
        
        $slice = array_slice($prices, -$period);
        $sma = array_sum($slice) / $period;
        
        $variance = 0;
        foreach ($slice as $price) {
            $variance += pow($price - $sma, 2);
        }
        $std = sqrt($variance / $period);
        
        return [
            'middle' => $sma,
            'upper' => $sma + ($stdMultiplier * $std),
            'lower' => $sma - ($stdMultiplier * $std),
            'std' => $std,
        ];
    }
    
    /**
     * Extract closes from candle array
     */
    public static function extractCloses(array $candles): array
    {
        return array_map(fn($c) => (float)$c->close, $candles);
    }
    
    /**
     * Compute all indicators at once
     */
    public static function computeAll(array $candles): array
    {
        $closes = self::extractCloses($candles);
        
        return [
            'ema_20' => self::ema($closes, 20),
            'ema_50' => self::ema($closes, 50),
            'sma_20' => self::sma($closes, 20),
            'rsi_14' => self::rsi($closes, 14),
            'atr_14' => self::atr($candles, 14),
            'macd' => self::macd($closes),
            'bollinger' => self::bollinger($closes),
            'current_price' => end($closes),
            'candles_count' => count($candles),
        ];
    }
}
