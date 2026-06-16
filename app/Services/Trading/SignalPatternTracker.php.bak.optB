<?php

namespace App\Services\Trading;

use Illuminate\Support\Facades\DB;

class SignalPatternTracker
{
    /**
     * Generate pattern signature for a signal
     * Format: DIRECTION_RSI-bucket_ATR-bucket_TF-trend
     */
    public function generateSignature(string $direction, array $context): string
    {
        // RSI bucket: 0-30, 30-50, 50-70, 70-100
        $rsi = $context['direction_analysis']['timeframes']['M15']['rsi_14'] ?? 50;
        $rsiBucket = 'mid';
        if ($rsi < 30) $rsiBucket = 'oversold';
        elseif ($rsi < 50) $rsiBucket = 'low-mid';
        elseif ($rsi < 70) $rsiBucket = 'high-mid';
        else $rsiBucket = 'overbought';
        
        // ATR bucket: low (<5), medium (5-15), high (>15)
        $atr = $context['direction_analysis']['timeframes']['M15']['atr_14'] ?? 5;
        $atrBucket = $atr < 5 ? 'low-vol' : ($atr < 15 ? 'med-vol' : 'high-vol');
        
        // TF trend (M15 trend)
        $trend = $context['direction_analysis']['timeframes']['M15']['trend'] ?? 'NEUTRAL';
        
        // Direction score bucket
        $score = $context['direction_analysis']['score'] ?? 0;
        $scoreBucket = $score >= 80 ? 'strong' : ($score >= 60 ? 'moderate' : 'weak');
        
        return strtolower($direction . '_' . $rsiBucket . '_' . $atrBucket . '_' . $trend . '_' . $scoreBucket);
    }
    
    /**
     * Get pattern stats for a signature
     */
    public function getPatternStats(string $signature): ?object
    {
        return DB::table('aurum_signal_patterns')
            ->where('pattern_signature', $signature)
            ->first();
    }
    
    /**
     * Record signal outcome to pattern stats
     */
    public function recordOutcome(int $signalId, string $outcome, int $pnlUsc, float $exitPrice = null): void
    {
        $signal = DB::table('aurum_signals')->find($signalId);
        if (!$signal || !$signal->pattern_signature) return;
        
        // Update signal record
        DB::table('aurum_signals')->where('id', $signalId)->update([
            'outcome' => $outcome,
            'actual_pnl_usc' => $pnlUsc,
            'actual_exit_price' => $exitPrice,
            'outcome_at' => now(),
            'updated_at' => now(),
        ]);
        
        // Update pattern stats
        $pattern = $this->getPatternStats($signal->pattern_signature);
        $isWin = $pnlUsc > 5;
        $isLoss = $pnlUsc < -5;
        $isBreakeven = !$isWin && !$isLoss;
        
        if (!$pattern) {
            // Create new pattern record
            DB::table('aurum_signal_patterns')->insert([
                'pattern_signature' => $signal->pattern_signature,
                'direction' => $signal->direction,
                'total_occurrences' => 1,
                'wins' => $isWin ? 1 : 0,
                'losses' => $isLoss ? 1 : 0,
                'breakeven' => $isBreakeven ? 1 : 0,
                'best_pnl_usc' => $pnlUsc,
                'worst_pnl_usc' => $pnlUsc,
                'total_pnl_usc' => $pnlUsc,
                'avg_pnl_usc' => $pnlUsc,
                'win_rate' => $isWin ? 100 : 0,
                'sample_context' => $signal->market_context,
                'last_seen_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } else {
            // Update existing
            $newTotal = $pattern->total_occurrences + 1;
            $newWins = $pattern->wins + ($isWin ? 1 : 0);
            $newLosses = $pattern->losses + ($isLoss ? 1 : 0);
            $newBreakeven = $pattern->breakeven + ($isBreakeven ? 1 : 0);
            $newTotalPnl = $pattern->total_pnl_usc + $pnlUsc;
            $newAvg = $newTotal > 0 ? $newTotalPnl / $newTotal : 0;
            $newWinRate = $newTotal > 0 ? ($newWins / $newTotal) * 100 : 0;
            
            DB::table('aurum_signal_patterns')->where('id', $pattern->id)->update([
                'total_occurrences' => $newTotal,
                'wins' => $newWins,
                'losses' => $newLosses,
                'breakeven' => $newBreakeven,
                'best_pnl_usc' => max($pattern->best_pnl_usc, $pnlUsc),
                'worst_pnl_usc' => min($pattern->worst_pnl_usc, $pnlUsc),
                'total_pnl_usc' => $newTotalPnl,
                'avg_pnl_usc' => round($newAvg, 2),
                'win_rate' => round($newWinRate, 2),
                'last_seen_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
    
    /**
     * Check expired signals and determine outcome.
     * Journey-based: signal_time ke baad ke ticks se TP/SL ka first-touch.
     * Called via scheduler periodically.
     */
    public function processExpiredSignals(): int
    {
       $expired = DB::table('aurum_signals')
            ->where('outcome', 'pending')
            ->get();

        $journeyService = new SignalJourneyService();
        $processed = 0;

        foreach ($expired as $sig) {
            // Linked trade abhi khula hai -> price abhi chal raha hai, abhi resolve mat karo.
            // Signal ka outcome HAMESHA price-journey (90-min tick window) se aata hai,
            // real-trade ke PnL se nahi.
            if (!empty($sig->linked_trade_id)) {
                $order = DB::table('aurum_mt5_orders_queue')
                    ->where('id', $sig->linked_trade_id)
                    ->first();
                if ($order && $order->result_ticket) {
                    $pos = DB::table('aurum_mt5_positions')
                        ->where('mt5_ticket', $order->result_ticket)
                        ->first();
                    if ($pos && $pos->status === 'open') {
                        continue;
                    }
                }
            }
            $journey = $journeyService->analyze($sig);

            // Koi tick data hi nahi -> resolve nahi kar sakte, chhod do
            if (empty($journey['available'])) {
                continue;
            }

            $isBuy   = $sig->direction === 'BUY';
            $entry   = (float) $sig->entry_price;
            $tpHitAt = $journey['tp_hit_at'] ?? null;
            $slHitAt = $journey['sl_hit_at'] ?? null;

            // Outcome decide karo — TP/SL mein jo pehle hua
            if ($tpHitAt && $slHitAt) {
                // Dono touch hue -> pehle waala jeeta
                if (strtotime($tpHitAt) <= strtotime($slHitAt)) {
                    $outcome = 'tp_hit';
                    $exitPrice = (float) $sig->tp_price;
                } else {
                    $outcome = 'sl_hit';
                    $exitPrice = (float) $sig->sl_price;
                }
            } elseif ($tpHitAt) {
                $outcome = 'tp_hit';
                $exitPrice = (float) $sig->tp_price;
            } elseif ($slHitAt) {
                $outcome = 'sl_hit';
                $exitPrice = (float) $sig->sl_price;
            } else {
                // Na TP na SL hit hua.
                // Agar window abhi baki hai -> signal abhi LIVE hai, resolve mat karo.
                if (strtotime($sig->expires_at) > time()) {
                    continue;
                }
                // Window khatm + koi hit nahi -> aakhri price se profit/loss
                $lastTick = DB::table('aurum_mt5_ticks')
                    ->where('symbol', $sig->symbol)
                    ->where('tick_time', '<=', now())
                    ->orderBy('tick_time', 'desc')
                    ->first();
                $exitPrice = $lastTick
                    ? (float) (($lastTick->bid + $lastTick->ask) / 2)
                    : $entry;
                $diff = $isBuy ? ($exitPrice - $entry) : ($entry - $exitPrice);
                $outcome = $diff > 0 ? 'expired_in_profit' : 'expired_in_loss';
            }

            // PnL price diff
            $priceDiff = $isBuy ? ($exitPrice - $entry) : ($entry - $exitPrice);
            $pnlUsc = (int) round($priceDiff * 0.01 * 100);

            // MFE/MAE + first-move store + outcome record
            DB::table('aurum_signals')->where('id', $sig->id)->update([
                'mfe_dollars' => $journey['mfe_dollars'] ?? null,
                'mae_dollars' => $journey['mae_dollars'] ?? null,
                'tp_hit_at'   => $tpHitAt,
                'sl_hit_at'   => $slHitAt,
                'mfe_at'          => $journey['mfe_at'] ?? null,
                'mae_at'          => $journey['mae_at'] ?? null,
                'first_move'         => $journey['first_move'] ?? null,
                // Phase 4: journey_direction — first_move se derive (tp->A, sl->B, flat->flat)
                'journey_direction'  => match ($journey['first_move'] ?? null) {
                    'tp' => 'A', 'sl' => 'B', 'flat' => 'flat', default => null,
                },
                'recovered_to_tp'    => $journey['recovered_to_tp'] ?? null,
                'recovered_to_entry' => $journey['recovered_to_entry'] ?? null,
                'entry_recovery_at'  => $journey['entry_recovery_at'] ?? null,
            ]);

            $this->recordOutcome($sig->id, $outcome, $pnlUsc, $exitPrice);
            $this->updateGroupMemory($sig->id);
            // Har resolve ke baad us group ka deep-profile taaza karo (zone + pattern dono)
            if (!empty($sig->sub_category)) {
                self::rebuildGroupProfile($sig->sub_category, 'zone');
            }
            if (!empty($sig->pattern_signature)) {
                self::rebuildGroupProfile($sig->pattern_signature, 'pattern');
            }
            $processed++;
        }

        return $processed;
    }

    private function updateGroupMemory(int $signalId): void
    {
        // Raasta 2: aurum_group_memory table hata diya gaya.
        // Brain ab seedha aurum_signals se group (sub_category) ka anubhav padhta hai.
        // Yeh function ab kuch nahi karta — call-sites surakshit rehne ke liye chhoda gaya.
    }

    /**
     * Group (sub_category) ka anubhav — aurum_signals ke purane resolved signal se.
     * Outlier-filter: avg se 2x se zyaada MFE/MAE chhod diya jaata hai.
     * Laautata hai $mem-shape object, ya null agar koi resolved signal nahi.
     */
    public static function groupMemory($signal): ?object
    {
        if (!$signal) return null;

        // Group-source: setting se — 'zone' -> sub_category, 'pattern' -> pattern_signature
        $mode = DB::table('aurum_settings')->where('key', 'signal_group_mode')->value('value');
        $col  = $mode === 'pattern' ? 'pattern_signature' : 'sub_category';
        $groupValue = $signal->{$col} ?? null;
        if (!$groupValue) return null;

        $rows = DB::table('aurum_signals')
            ->where($col, $groupValue)
            ->whereNotIn('outcome', ['pending', 'cancelled'])
            ->whereNotNull('mfe_dollars')
            ->get();

        if ($rows->isEmpty()) return null;

        $mfeAll = $rows->pluck('mfe_dollars')->map(fn($v) => (float) $v);
        $maeAll = $rows->pluck('mae_dollars')->map(fn($v) => (float) $v);
        $mfeAvg = $mfeAll->avg();
        $maeAvg = $maeAll->avg();
        $mfeClean = $mfeAll->filter(fn($v) => $mfeAvg <= 0 || $v <= $mfeAvg * 2)->values();
        $maeClean = $maeAll->filter(fn($v) => $maeAvg <= 0 || $v <= $maeAvg * 2)->values();
        $excluded = ($mfeAll->count() - $mfeClean->count()) + ($maeAll->count() - $maeClean->count());

        $wins = ['win', 'tp_hit', 'expired_in_profit'];

        return (object) [
            'trades_count'   => $rows->count(),
            'win_count'      => $rows->whereIn('outcome', $wins)->count(),
            'excluded_count' => $excluded,
            'mfe_low'        => $mfeClean->isEmpty() ? null : round($mfeClean->min(), 2),
            'mfe_high'       => $mfeClean->isEmpty() ? null : round($mfeClean->max(), 2),
            'mae_low'        => $maeClean->isEmpty() ? null : round($maeClean->min(), 2),
            'mae_high'       => $maeClean->isEmpty() ? null : round($maeClean->max(), 2),
        ];
    }

    /**
     * Group ka DEEP profile nikaal kar aurum_group_profile mein save karta hai.
     * groupType: 'zone' (sub_category) ya 'pattern' (pattern_signature).
     * Diagnosis se: jeet/haar ka MFE-MAE alag, exit-MAE-line, decision-min, first_move winrate.
     */
    public static function rebuildGroupProfile(string $groupKey, string $groupType = 'zone'): void
    {
        $col = $groupType === 'pattern' ? 'pattern_signature' : 'sub_category';
        $winOutcomes = ['win', 'tp_hit', 'expired_in_profit'];

        $rows = DB::table('aurum_signals')
            ->where($col, $groupKey)
            ->whereNotIn('outcome', ['pending', 'cancelled'])
            ->whereNotNull('mfe_dollars')
            ->get();

        $total = $rows->count();
        if ($total === 0) {
            return;
        }

        $jeet = $rows->filter(fn($r) => in_array($r->outcome, $winOutcomes));
        $haar = $rows->reject(fn($r) => in_array($r->outcome, $winOutcomes));
        $winCount = $jeet->count();
        $lossCount = $haar->count();

        $avg = fn($coll, $field) => $coll->isEmpty() ? null : round($coll->avg($field), 2);

        // exit-MAE-line: haar wale signal ka sabse chhota MAE jahan se aage lगभग saare haare.
        // Saral: haar ka MAE avg (woh seema jis paar group dard mein jaata hai).
        $exitMaeLine = $haar->isEmpty() ? null : round($haar->avg('mae_dollars'), 2);

        // avg decision min — sirf 0-90 ke andar wale (galat-time chhod kar)
        $mins = $rows->map(function ($r) {
            $end = $r->tp_hit_at ?? $r->sl_hit_at ?? $r->outcome_at ?? null;
            if (!$end) return null;
            $d = (strtotime($end) - strtotime($r->signal_time)) / 60;
            return ($d >= 0 && $d <= 90) ? $d : null;
        })->filter(fn($v) => $v !== null);
        $avgMin = $mins->isEmpty() ? null : (int) round($mins->avg());

        // first_move winrate
        $fmSl = $rows->where('first_move', 'sl');
        $fmTp = $rows->where('first_move', 'tp');
        $fmSlWin = $fmSl->isEmpty() ? null : round($fmSl->filter(fn($r) => in_array($r->outcome, $winOutcomes))->count() / $fmSl->count() * 100, 1);
        $fmTpWin = $fmTp->isEmpty() ? null : round($fmTp->filter(fn($r) => in_array($r->outcome, $winOutcomes))->count() / $fmTp->count() * 100, 1);

        DB::table('aurum_group_profile')->updateOrInsert(
            ['group_key' => $groupKey, 'group_type' => $groupType],
            [
                'total'            => $total,
                'wins'             => $winCount,
                'losses'           => $lossCount,
                'win_rate'         => round($winCount / $total * 100, 2),
                'jeet_mfe_avg'     => $avg($jeet, 'mfe_dollars'),
                'jeet_mfe_min'     => $jeet->isEmpty() ? null : round($jeet->min('mfe_dollars'), 2),
                'confirm_zone'     => $jeet->count() < 5 ? null : round($jeet->min('mfe_dollars') * 0.6, 2),
                'exit_zone'        => $jeet->count() < 5 ? null : round($jeet->min('mfe_dollars') + 1, 2),
                'jeet_mfe_max'     => $jeet->isEmpty() ? null : round($jeet->max('mfe_dollars'), 2),
                'jeet_mae_avg'     => $avg($jeet, 'mae_dollars'),
                'haar_mfe_avg'     => $avg($haar, 'mfe_dollars'),
                'haar_mae_avg'     => $avg($haar, 'mae_dollars'),
                'exit_mae_line'    => $exitMaeLine,
                'avg_decision_min' => $avgMin,
                'fm_sl_winrate'    => $fmSlWin,
                'fm_tp_winrate'    => $fmTpWin,
                'updated_at'       => now(),
            ]
        );

        // ----- SESSION-WISE (group ka har session ka apna win%) -----
        // UTC ghante: Asia 0-5, London 6-12, NY 13-20, Late 21-23
        $sessionOf = function ($signalTime) {
            $h = (int) date('G', strtotime($signalTime));
            if ($h <= 5)  return 'asia';
            if ($h <= 12) return 'london';
            if ($h <= 20) return 'ny';
            return 'late';
        };
        $bySession = $rows->groupBy(fn($r) => $sessionOf($r->signal_time));
        foreach ($bySession as $sess => $srows) {
            $sTotal = $srows->count();
            $sWins  = $srows->filter(fn($r) => in_array($r->outcome, $winOutcomes))->count();
            DB::table('aurum_group_session')->updateOrInsert(
                ['group_key' => $groupKey, 'group_type' => $groupType, 'session' => $sess],
                [
                    'total'      => $sTotal,
                    'wins'       => $sWins,
                    'win_rate'   => $sTotal > 0 ? round($sWins / $sTotal * 100, 2) : 0,
                    'mae_avg'    => round($srows->avg('mae_dollars'), 2),
                    'updated_at' => now(),
                ]
            );
        }
    }
}
