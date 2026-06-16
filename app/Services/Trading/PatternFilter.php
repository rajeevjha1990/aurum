<?php

namespace App\Services\Trading;

use Illuminate\Support\Facades\DB;

/**
 * Phase 3: 2-Gate Pattern Filter — DECISION ENGINE only.
 * Yeh khud kuch block/execute NAHI karta. Sirf ek pattern_signature pe
 * "trade allow karein ya nahi" ka faisla lautata hai (+ kyun, + numbers).
 *
 * Stats source: aurum_signal_patterns (all-time) + aurum_signals (recent N).
 * Config source: aurum_pattern_strategy (tier/status/thresholds).
 */
class PatternFilter
{
    public function evaluate(?string $patternSig, string $mode = 'banned_only'): array
    {
        $out = [
            'allow'    => true,
            'reason'   => 'no_pattern',
            'gate1_wr' => null,
            'gate2_wr' => null,
            'sample'   => 0,
            'tier'     => null,
            'status'   => null,
        ];

        if (empty($patternSig)) {
            return $out;
        }

        $cfg = DB::table('aurum_pattern_strategy')
            ->where('pattern_signature', $patternSig)
            ->first();

        if (!$cfg) {
            $out['reason'] = 'unregistered_pattern';
            return $out;
        }

        $out['tier']   = $cfg->tier;
        $out['status'] = $cfg->status;

        if ($cfg->status === 'banned') {
            $out['allow']  = false;
            $out['reason'] = 'banned';
            return $out;
        }

        $stat = DB::table('aurum_signal_patterns')
            ->where('pattern_signature', $patternSig)
            ->first();

        $sample = (int) ($stat->total_occurrences ?? 0);
        $out['sample'] = $sample;

        if ($sample < (int) $cfg->min_sample_size) {
            $out['reason'] = 'building_sample';
            return $out;
        }

        // banned_only mode: gates skip — sirf banned block hota hai (upar ho chuka).
        // Numeric gates abhi corrupt-data pe chalenge, isliye default off.
        if ($mode !== 'full') {
            $out['reason'] = 'allowed_banned_only_mode';
            return $out;
        }

        // Gate 1 — all-time win rate
        $gate1Wr = (float) ($stat->win_rate ?? 0);
        $out['gate1_wr'] = $gate1Wr;
        if ($gate1Wr < (float) $cfg->gate_1_threshold) {
            $out['allow']  = false;
            $out['reason'] = 'gate1_fail';
            return $out;
        }

        // Gate 2 — recent N signals ka win rate
        $lookback = (int) $cfg->gate_2_lookback;
        $recent = DB::table('aurum_signals')
            ->where('pattern_signature', $patternSig)
            ->whereNotIn('outcome', ['pending', 'cancelled'])
            ->orderByDesc('id')
            ->limit($lookback)
            ->pluck('outcome');

        if ($recent->count() > 0) {
            $wins = ['win', 'tp_hit', 'expired_in_profit'];
            $winCount = $recent->filter(fn($o) => in_array($o, $wins))->count();
            $gate2Wr = round($winCount / $recent->count() * 100, 2);
            $out['gate2_wr'] = $gate2Wr;
            if ($gate2Wr < (float) $cfg->gate_2_threshold) {
                $out['allow']  = false;
                $out['reason'] = 'gate2_fail';
                return $out;
            }
        }

        $out['reason'] = 'pass';
        return $out;
    }
}
