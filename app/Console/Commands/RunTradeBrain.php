<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use App\Services\Trading\SignalPatternTracker;

class RunTradeBrain extends Command
{
    protected $signature = 'aurum:trade-brain';
    protected $description = 'Trade-brain · khule signal-trades ko dekho aur manage karo';

    // Faisla bharosemand maanne ke liye minimum trades
    private const MIN_TRADES = 15;
    // Range ka kitna % paar hone par action
    private const NEAR_PCT = 0.80;

    public function handle()
    {
        // Ek minute mein 4 chakkar — har 15 second
        for ($i = 0; $i < 4; $i++) {
            $this->runOnce();
            if ($i < 3) {
                sleep(15);
            }
        }
        return 0;
    }

    private function runOnce()
    {
        $now = now();
        $this->info('=== Trade Brain · ' . $now->format('Y-m-d H:i:s') . ' ===');

        // Khule signal-trades — wo signal jinka linked_trade_id hai aur jinki position open hai
        $openSignals = DB::table('aurum_signals')
            ->whereNotNull('linked_trade_id')
            ->where('status', 'executed')
            ->get();

        $checked = 0;
        $closed  = 0;

        foreach ($openSignals as $sig) {
            // signal -> order -> ticket -> position
            $order = DB::table('aurum_mt5_orders_queue')->where('id', $sig->linked_trade_id)->first();
            if (!$order || !$order->result_ticket) {
                continue;
            }

            $pos = DB::table('aurum_mt5_positions')
                ->where('mt5_ticket', $order->result_ticket)
                ->first();

            // Position open nahi -> brain ka kaam nahi
            if (!$pos || $pos->status !== 'open') {
                continue;
            }

            $checked++;
            // Live peak PnL track — reversal pakadne ke liye (profit peak se gire to nikalna)
            $curPnl = (float) $pos->floating_pnl;
            $prevPeak = $sig->live_peak_pnl !== null ? (float) $sig->live_peak_pnl : null;
            if ($prevPeak === null || $curPnl > $prevPeak) {
                DB::table('aurum_signals')->where('id', $sig->id)->update(['live_peak_pnl' => $curPnl]);
                $sig->live_peak_pnl = $curPnl;
            }
            $decision = $this->decide($sig, $pos);

            // Faisla signal mein likho
            DB::table('aurum_signals')->where('id', $sig->id)->update([
                'brain_action'     => $decision['action'],
                'brain_note'       => $decision['note'],
                'brain_checked_at' => $now,
                'updated_at'       => $now,
            ]);

            // Agar CLOSE karna hai -> orders_queue mein CLOSE order
            if ($decision['close']) {
                DB::table('aurum_mt5_orders_queue')->insert([
                    'order_uuid'  => 'BRN' . strtoupper(Str::random(10)),
                    'action'      => 'CLOSE',
                    'symbol'      => $pos->symbol,
                    'lot_size'    => $pos->lot_size,
                    'mt5_ticket'  => $pos->mt5_ticket,
                    'magic_number'=> 20260515,
                    'comment'     => 'BrainClose-' . $sig->signal_id,
                    'status'      => 'pending',
                    'created_at'  => $now,
                    'updated_at'  => $now,
                ]);
                $closed++;
                $this->line("  CLOSE -> {$sig->signal_id} ({$decision['action']})");
            } else {
                $this->line("  {$decision['action']} -> {$sig->signal_id}");
            }
        }

        $this->info("Checked: {$checked} · Closed: {$closed}");
        return 0;
    }

    /**
     * Brain ka faisla — ek khule trade par.
     */
    private function decide($sig, $pos): array
    {
        $pnl = (float) $pos->floating_pnl;

        // Lot-aware conversion: USC -> price units (cent account: 100 USC = 1 price unit x 1 lot)
        // Profile thresholds (jeet_mfe_*, exit_mae_line) price units mein hain, isliye PnL ko convert karna padta hai before compare.
        $lotSize = (float) $pos->lot_size;
        $pnlPriceUnits = $lotSize > 0 ? $pnl / ($lotSize * 100.0) : 0;
        $peakPriceUnits = $sig->live_peak_pnl !== null
            ? ((float) $sig->live_peak_pnl) / ($lotSize * 100.0)
            : $pnlPriceUnits;

        // Group ka mode (zone/pattern) aur key
        $mode = DB::table('aurum_settings')->where('key', 'signal_group_mode')->value('value') === 'pattern' ? 'pattern' : 'zone';
        $groupKey = $mode === 'pattern' ? $sig->pattern_signature : $sig->sub_category;

        // Deep profile — har resolve ke baad bharta hai (aurum_group_profile)
        $prof = null;
        if ($groupKey) {
            $prof = DB::table('aurum_group_profile')
                ->where('group_key', $groupKey)->where('group_type', $mode)->first();
        }

        // ----- TEEN-KHANE: anubhav ke hisaab se dakhal -----
        // 0-4 trade: SILENT (kuch na karo). 5-14: SOFT (sirf pakka exit). 15+: FIRM (pura faisla).
        $n = $prof ? (int) $prof->total : 0;
        if ($n < 5) {
            return ['action' => 'ANUBHAV-KAM', 'note' => "Group sirf {$n} trade — brain chup, TP/SL chalne do", 'close' => false];
        }
        $firm = $n >= self::MIN_TRADES;
        $soft = !$firm; // 5-14

        // first_move abhi tak (live journey se signal pe set hota hai)
        $firstMove = $sig->first_move ?? null;

        // ----- TIME-EXIT: har group ka APNA decision-time. Itni der mein profit
        // jeet-floor tak na pohuncha aur loss/flat -> lagbhag pakka haar, nikal jao. -----
        $elapsedMin = (strtotime('now') - strtotime($sig->signal_time)) / 60;
        $decisionMin = ($prof->avg_decision_min !== null) ? (int) $prof->avg_decision_min : 45;
        $timeLimit = (int) round($decisionMin * 1.3); // group ka avg x 1.3 (der-wale jeet ko mauka)
        $jeetMinFloor = ($prof->jeet_mfe_min !== null) ? (float) $prof->jeet_mfe_min : null;
        $peakSoFar = $peakPriceUnits;
        if ($elapsedMin >= $timeLimit && $pnl <= 0
            && $jeetMinFloor !== null && $peakSoFar < $jeetMinFloor) {
            return ['action' => 'TIME-EXIT', 'note' => "{$timeLimit}min beet gaye (group time), profit jeet-floor (\${$jeetMinFloor}) tak nahi pohuncha, loss/flat — nikal jao", 'close' => true];
        }

        // ----- EXIT LOGIC (profile se) -----
        // Loss mein hai -> exit_mae_line aur first_move dekho
        if ($pnl < 0) {
            $lossSize = abs($pnlPriceUnits);
            $exitLine = $prof->exit_mae_line !== null ? (float) $prof->exit_mae_line : null;
            $fmSlWin  = $prof->fm_sl_winrate !== null ? (float) $prof->fm_sl_winrate : null;

            // Pehle SL-taraf gaya AUR is group mein SL-first ka winrate bahut kam -> pakka haar, nikal jao
            if ($firstMove === 'sl' && $fmSlWin !== null && $fmSlWin < 30) {
                if ($firm || $lossSize >= ($exitLine ?? 999) * 0.6) {
                    return ['action' => 'REVERSAL', 'note' => "Pehle SL-taraf, group SL-first win sirf {$fmSlWin}% — nikal jao", 'close' => true];
                }
            }
            // Loss exit_mae_line ke paas -> nikal jao (sirf firm, ya soft mein 90%+ paar)
            if ($exitLine !== null && $exitLine > 0) {
                $trigger = $firm ? ($exitLine * self::NEAR_PCT) : ($exitLine * 0.95);
                if ($lossSize >= $trigger) {
                    return ['action' => 'REVERSAL', 'note' => "Loss \${$lossSize} group exit-line (\${$exitLine}) ke paas — nikal jao", 'close' => true];
                }
            }
        }

        // ===== Phase 5: JOURNEY A — profit-protection (min-max range + per-pattern reversal%) =====
        // Sirf Direction A trades (price signal-direction mein gaya). B trades Phase 6 mein.
        if ($pnl > 0 && ($sig->journey_direction ?? null) === 'A') {
            $jeetMin = ($prof->jeet_mfe_min !== null) ? (float) $prof->jeet_mfe_min : null;
            $jeetMax = ($prof->jeet_mfe_max !== null) ? (float) $prof->jeet_mfe_max : null;
            $peak    = ($sig->live_peak_pnl !== null) ? (float) $sig->live_peak_pnl : $pnl;
            $peakUnits = $lotSize > 0 ? $peak / ($lotSize * 100.0) : 0;

            // Reversal% pattern_strategy (config) se — hardcoded nahi. Default 50 (peak se 50% drop).
            $revPct = 50.0;
            if (!empty($sig->pattern_signature)) {
                $cfg = DB::table('aurum_pattern_strategy')
                    ->where('pattern_signature', $sig->pattern_signature)
                    ->value('journey_a_reversal_pct');
                if ($cfg !== null) { $revPct = (float) $cfg; }
            }
            $retainFrac = max(0.0, min(1.0, 1.0 - ($revPct / 100.0))); // 50% drop -> 0.50 retain

            // 1) MAX-RANGE: peak best-case (jeet_mfe_max) paar -> aggressive immediate book
            if ($jeetMax !== null && $jeetMax > 0 && $peakUnits >= $jeetMax) {
                return ['action' => 'MAX-BOOK', 'note' => "Peak \${$peakUnits}u group best-case (\${$jeetMax}u) paar — turant book", 'close' => true];
            }

            // 2) MIN-RANGE REVERSAL: peak guaranteed-zone (jeet_mfe_min) paar AUR
            //    peak se revPct% gira (retainFrac tak aaya) -> munafa pakka
            if ($jeetMin !== null && $peakUnits >= $jeetMin && $peak > 0 && $pnl <= $peak * $retainFrac) {
                return ['action' => 'REVERSAL-EXIT', 'note' => "Dir-A: peak \${$peak} se {$revPct}% gira (ab \${$pnl}), guaranteed-zone (\${$jeetMin}u) ke upar — munafa pakka", 'close' => true];
            }
        }

        // Profit mein hai -> jeet ke MFE tak pohuncha to munafa lo / aage jane do
        if ($pnl > 0) {
            $jeetMfe = ($prof->jeet_mfe_avg !== null) ? (float) $prof->jeet_mfe_avg : null;
            if ($jeetMfe !== null && $jeetMfe > 0) {
                if ($pnlPriceUnits >= $jeetMfe) {
                    return ['action' => 'BREAKOUT', 'note' => "Profit \${$pnl} group jeet-MFE (\${$jeetMfe}) se aage — hold, TP tak", 'close' => false];
                }
                if ($firm && $pnlPriceUnits >= $jeetMfe * self::NEAR_PCT) {
                    return ['action' => 'CHHOTI-JEET', 'note' => "Profit \${$pnl} group jeet-MFE (\${$jeetMfe}) ke paas — munafa lo", 'close' => true];
                }
            }
        }

        $tag = $firm ? 'HOLD' : 'HOLD-SOFT';
        return ['action' => $tag, 'note' => "Trade range ke beech (PnL \${$pnl}, {$n} trade) — chalne do", 'close' => false];
    }
}
