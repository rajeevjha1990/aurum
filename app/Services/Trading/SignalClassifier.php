<?php

namespace App\Services\Trading;

class SignalClassifier
{
    /**
     * market_context JSON se signal ka setup type nikalo.
     * Returns: 'reversal' | 'breakout' | 'trend' | 'range' | 'unclassified'
     *
     * @param array|string|null $context  market_context (array ya JSON string)
     * @param string $direction  'BUY' | 'SELL'
     */
    public function classify($context, string $direction): string
    {
        if (is_string($context)) {
            $context = json_decode($context, true);
        }
        if (!is_array($context)) {
            return 'unclassified';
        }

        // Purana market_context format (5-layer se pehle) -> classify nahi kar sakte
        if (!isset($context['direction_analysis'])) {
            return 'unclassified';
        }

        $da = $context['direction_analysis'] ?? [];
        $ea = $context['entry_analysis'] ?? [];
        $ta = $context['targets_analysis'] ?? [];
        $tf = $da['timeframes'] ?? [];

        $m15   = $tf['M15'] ?? [];
        $rsi   = (float) ($ea['rsi'] ?? ($m15['rsi_14'] ?? 50));
        $atrMx = (float) ($ea['atr_multiple'] ?? 0);

        $bullish = (int) ($da['bullish_count'] ?? 0);
        $bearish = (int) ($da['bearish_count'] ?? 0);
        $total   = (int) ($da['total_available'] ?? 0);

        $entry     = (float) ($ea['entry_price'] ?? 0);
        $swingHigh = (float) ($ta['swing_high'] ?? 0);
        $swingLow  = (float) ($ta['swing_low'] ?? 0);
        $atr       = (float) ($ta['atr'] ?? ($m15['atr_14'] ?? 0));

        // ---- Priority order: Reversal -> Breakout -> Trend -> Range ----

        // REVERSAL · RSI extreme se palta
        if ($direction === 'BUY' && $rsi <= 32) {
            return 'reversal';
        }
        if ($direction === 'SELL' && $rsi >= 68) {
            return 'reversal';
        }

        // BREAKOUT · price swing range tod raha + EMA se door (momentum)
        if ($atr > 0 && $entry > 0 && $swingHigh > 0 && $swingLow > 0) {
            $nearHigh = $direction === 'BUY'  && $entry >= ($swingHigh - 0.5 * $atr);
            $nearLow  = $direction === 'SELL' && $entry <= ($swingLow  + 0.5 * $atr);
            if (($nearHigh || $nearLow) && $atrMx >= 1.5) {
                return 'breakout';
            }
        }

        // TREND · multiple timeframes ek hi direction agree karte hain
        if ($total > 0) {
            if ($direction === 'BUY' && $bullish >= 2 && $bearish === 0) {
                return 'trend';
            }
            if ($direction === 'SELL' && $bearish >= 2 && $bullish === 0) {
                return 'trend';
            }
        }

        // RANGE · koi clear structure nahi (default fallback)
        return 'range';
    }

    /** Display label */
    public function label(string $type): string
    {
        return [
            'trend'        => 'Trend',
            'reversal'     => 'Reversal',
            'breakout'     => 'Breakout',
            'range'        => 'Range',
            'unclassified' => 'Unclassified',
        ][$type] ?? 'Unclassified';
    }
}