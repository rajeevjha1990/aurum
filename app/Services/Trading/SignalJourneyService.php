<?php

namespace App\Services\Trading;

use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class SignalJourneyService
{
    // first_move tabhi gino jab move TP/SL distance ka itna % tak gaya ho
    private const MEANINGFUL_MOVE_PCT = 40;

    /**
     * Signal ke entry ke baad price journey compute karo (ticks se).
     * MFE = max favourable move, MAE = max adverse move.
     *
     * @param object $signal  aurum_signals ka row
     * @return array
     */
    public function analyze($signal): array
    {
        $start = $signal->signal_time;
        // FIX: Window HAMESHA 90-min signal window (expires_at) tak clamp.
        // Pehle yahan `outcome_at ?? now()` tha — isse jo signal 7+ din pending
        // raha uska MFE/MAE poore 7 din ke ticks se nikal jaata tha (corruption).
        // Ab: end = jo pehle aaye — early outcome ya expiry.
        $windowEnd = $signal->expires_at;
        $end = ($signal->outcome_at && strtotime($signal->outcome_at) < strtotime($windowEnd))
            ? $signal->outcome_at
            : $windowEnd;
        $symbol = $signal->symbol ?? 'XAUUSDc';

        // Window ke ticks ka aggregate — poora data load nahi, sirf min/max/count
        $agg = DB::table('aurum_mt5_ticks')
            ->where('symbol', $symbol)
            ->whereBetween('tick_time', [$start, $end])
            ->selectRaw('
                COUNT(*) as tick_count,
                MIN((bid + ask) / 2) as low_price,
                MAX((bid + ask) / 2) as high_price,
                AVG(spread_pips) as avg_spread
            ')
            ->first();

        $tickCount = (int) ($agg->tick_count ?? 0);

        if ($tickCount === 0) {
            return [
                'available'  => false,
                'reason'     => 'No tick data for this signal window',
                'tick_count' => 0,
            ];
        }

        $entry = (float) $signal->entry_price;
        $sl    = (float) $signal->sl_price;
        $tp    = (float) $signal->tp_price;
        $isBuy = $signal->direction === 'BUY';

        $high = (float) $agg->high_price;
        $low  = (float) $agg->low_price;

        // MFE / MAE — direction ke hisaab se
        if ($isBuy) {
            $mfePrice = $high;            // BUY: profit = price upar
            $maePrice = $low;             // BUY: drawdown = price neeche
        } else {
            $mfePrice = $low;             // SELL: profit = price neeche
            $maePrice = $high;            // SELL: drawdown = price upar
        }

        $mfeDollars = abs($mfePrice - $entry);   // max profit tak gaya
        $maeDollars = abs($maePrice - $entry);   // max drawdown

        // Risk/reward ke against — MFE/MAE kitne % SL/TP tak pohche
        $tpDist = abs($tp - $entry);
        $slDist = abs($sl - $entry);
        $mfePctOfTp = $tpDist > 0 ? round(($mfeDollars / $tpDist) * 100, 1) : 0;
        $maePctOfSl = $slDist > 0 ? round(($maeDollars / $slDist) * 100, 1) : 0;

        // TP / SL touch hua ya nahi (window high/low ke basis pe)
        $tpHit = $isBuy ? ($high >= $tp) : ($low <= $tp);
        $slHit = $isBuy ? ($low <= $sl) : ($high >= $sl);

        // TP / SL pehli baar kab touch hua — exact tick time
        $tpHitAt = $tpHit ? $this->firstTouch($symbol, $start, $end, $tp, $isBuy, 'tp') : null;
        $slHitAt = $slHit ? $this->firstTouch($symbol, $start, $end, $sl, $isBuy, 'sl') : null;

        // MFE / MAE pehli baar kab pohcha — exact tick time
        $mfeAt = $this->priceFirstReached($symbol, $start, $end, $mfePrice, $isBuy, 'mfe');
        $maeAt = $this->priceFirstReached($symbol, $start, $end, $maePrice, $isBuy, 'mae');

        // First move — market pehle MEANINGFUL taraf kahan gaya?
        $firstMove = $this->resolveFirstMove(
            $symbol, $start, $end, $entry, $tp, $sl, $isBuy, $tpDist, $slDist
        );

        // SL hit hone ke BAAD price wapas TP tak gaya kya? (what-if)
        $recoveredToTp = null;
        if ($slHit && $slHitAt) {
            $afterSlTpTouch = $this->firstTouch($symbol, $slHitAt, $end, $tp, $isBuy, 'tp');
            $recoveredToTp = $afterSlTpTouch ? true : false;
        }

        // SL hit hone ke BAAD price wapas ENTRY level tak aaya kya? (what-if)
        // entry tak aana TP tak jaane se aasaan — chhota recovery
        $recoveredToEntry = null;
        $entryRecoveryAt = null;
        if ($slHit && $slHitAt) {
            // BUY: SL ke baad price entry tak = price >= entry (upar)
            // SELL: SL ke baad price entry tak = price <= entry (neeche)
            $afterSlEntryTouch = $this->firstTouch($symbol, $slHitAt, $end, $entry, $isBuy, 'tp');
            $recoveredToEntry = $afterSlEntryTouch ? true : false;
            $entryRecoveryAt  = $afterSlEntryTouch;
        }

        $durationMin = round(Carbon::parse($start)->diffInMinutes(Carbon::parse($end)), 1);

        return [
            'available'          => true,
            'tick_count'         => $tickCount,
            'avg_spread'         => round((float) $agg->avg_spread, 1),
            'window_high'        => round($high, 2),
            'window_low'         => round($low, 2),
            'mfe_price'          => round($mfePrice, 2),
            'mae_price'          => round($maePrice, 2),
            'mfe_dollars'        => round($mfeDollars, 2),
            'mae_dollars'        => round($maeDollars, 2),
            'mfe_pct_of_tp'      => $mfePctOfTp,
            'mae_pct_of_sl'      => $maePctOfSl,
            'tp_hit'             => $tpHit,
            'sl_hit'             => $slHit,
            'tp_hit_at'          => $tpHitAt,
            'sl_hit_at'          => $slHitAt,
            'mfe_at'             => $mfeAt,
            'mae_at'             => $maeAt,
            'first_move'         => $firstMove,
            'recovered_to_tp'    => $recoveredToTp,
            'recovered_to_entry' => $recoveredToEntry,
            'entry_recovery_at'  => $entryRecoveryAt,
            'duration_min'       => $durationMin,
        ];
    }

    /**
     * First move resolve — TP-side aur SL-side ka pehla MEANINGFUL touch.
     */
    private function resolveFirstMove(string $symbol, $start, $end, float $entry, float $tp, float $sl, bool $isBuy, float $tpDist, float $slDist): string
    {
        $pct = self::MEANINGFUL_MOVE_PCT / 100;

        if ($isBuy) {
            $tpLevel = $entry + ($tpDist * $pct);   // BUY profit = upar
            $slLevel = $entry - ($slDist * $pct);   // BUY loss = neeche
        } else {
            $tpLevel = $entry - ($tpDist * $pct);   // SELL profit = neeche
            $slLevel = $entry + ($slDist * $pct);   // SELL loss = upar
        }

        $tpMeaningfulAt = $this->firstTouch($symbol, $start, $end, $tpLevel, $isBuy, 'tp');
        $slMeaningfulAt = $this->firstTouch($symbol, $start, $end, $slLevel, $isBuy, 'sl');

        if ($tpMeaningfulAt && $slMeaningfulAt) {
            return strtotime($tpMeaningfulAt) <= strtotime($slMeaningfulAt) ? 'tp' : 'sl';
        } elseif ($tpMeaningfulAt) {
            return 'tp';
        } elseif ($slMeaningfulAt) {
            return 'sl';
        }

        return 'flat';
    }

    /**
     * TP/SL (ya koi level) pehli baar kab touch hua — exact tick time.
     */
    private function firstTouch(string $symbol, $start, $end, float $level, bool $isBuy, string $type): ?string
    {
        $q = DB::table('aurum_mt5_ticks')
            ->where('symbol', $symbol)
            ->whereBetween('tick_time', [$start, $end]);

        // TP: BUY -> price >= tp ; SELL -> price <= tp
        // SL: BUY -> price <= sl ; SELL -> price >= sl
        if (($type === 'tp' && $isBuy) || ($type === 'sl' && !$isBuy)) {
            $q->whereRaw('(bid + ask) / 2 >= ?', [$level]);
        } else {
            $q->whereRaw('(bid + ask) / 2 <= ?', [$level]);
        }

        $row = $q->orderBy('tick_time')->first(['tick_time']);
        return $row->tick_time ?? null;
    }

    /**
     * MFE/MAE price pehli baar kab pohcha — exact tick time.
     */
    private function priceFirstReached(string $symbol, $start, $end, float $level, bool $isBuy, string $type): ?string
    {
        $q = DB::table('aurum_mt5_ticks')
            ->where('symbol', $symbol)
            ->whereBetween('tick_time', [$start, $end]);

        if (($type === 'mfe' && $isBuy) || ($type === 'mae' && !$isBuy)) {
            $q->whereRaw('(bid + ask) / 2 >= ?', [$level]);
        } else {
            $q->whereRaw('(bid + ask) / 2 <= ?', [$level]);
        }

        $row = $q->orderBy('tick_time')->first(['tick_time']);
        return $row->tick_time ?? null;
    }

    /**
     * Phase 4: Journey Direction (A/B) — tick-level.
     * Signal open hone ke baad pehla MEANINGFUL move (threshold $ se zyaada)
     * kis taraf gaya: A = signal-direction (prediction sahi), B = opposite.
     * Trade lagne ki zaroorat nahi — yeh har signal pe chalta hai (data engine).
     *
     * @return array{direction:string, at:?string, move_usd:?float, available:bool}
     */
    /**
     * Phase 4 (A1): Journey Direction (A/B) — first_move se derive.
     * first_move pehle se 40%-of-SL/TP-distance pe meaningful move detect karta hai.
     * Yahan use sirf A/B label mein convert karte hain — naya threshold/tick nahi.
     *   first_move = 'tp'   -> 'A'
     *   first_move = 'sl'   -> 'B'
     *   first_move = 'flat' -> 'flat'
     */
    public function detectJourneyDirection($signal): array
    {
        $fm = $signal->first_move ?? null;
        if ($fm === null) {
            $j = $this->analyze($signal);
            $fm = $j['first_move'] ?? null;
        }

        $dir = match ($fm) {
            'tp'   => 'A',
            'sl'   => 'B',
            'flat' => 'flat',
            default => null,
        };

        return ['direction' => $dir, 'source' => 'first_move:' . ($fm ?? 'null')];
    }
}