<?php

namespace App\Services\Trading;

use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class DailyLearningService
{
    private const WIN_OUTCOMES  = ['win', 'tp_hit', 'expired_in_profit'];
    private const LOSS_OUTCOMES = ['loss', 'sl_hit', 'expired_in_loss'];

    /**
     * Ek din ka learning report compute karke aurum_daily_learning mein store karo.
     */
    public function generateForDate(?string $date = null): array
    {
        $date = $date ?: now()->toDateString();
        $dayStart = Carbon::parse($date)->startOfDay();
        $dayEnd   = Carbon::parse($date)->endOfDay();

        // Us din generate hue signals
        $signals = DB::table('aurum_signals')
            ->whereBetween('signal_time', [$dayStart, $dayEnd])
            ->get();

        $generated = $signals->count();
        $resolved  = $signals->whereNotIn('outcome', ['pending'])->count();

        $wins = $signals->whereIn('outcome', self::WIN_OUTCOMES)->count();
        $losses = $signals->whereIn('outcome', self::LOSS_OUTCOMES)->count();
        $winRate = ($wins + $losses) > 0 ? round(($wins / ($wins + $losses)) * 100, 2) : 0;

        $totalPnl = (float) $signals->sum('actual_pnl_usc');
        $avgMfe = $signals->whereNotNull('mfe_dollars')->avg('mfe_dollars');
        $avgMae = $signals->whereNotNull('mae_dollars')->avg('mae_dollars');

        // Setup-type breakdown
        $setupBreakdown = [];
        foreach (['trend', 'reversal', 'breakout', 'range'] as $setup) {
            $group = $signals->where('setup_type', $setup);
            $gWins = $group->whereIn('outcome', self::WIN_OUTCOMES)->count();
            $gLoss = $group->whereIn('outcome', self::LOSS_OUTCOMES)->count();
            $gTotal = $gWins + $gLoss;
            if ($group->count() > 0) {
                $setupBreakdown[$setup] = [
                    'count'    => $group->count(),
                    'wins'     => $gWins,
                    'losses'   => $gLoss,
                    'win_rate' => $gTotal > 0 ? round(($gWins / $gTotal) * 100, 1) : 0,
                ];
            }
        }

        // Pattern movement — us din touch hue patterns
        $patternSigs = $signals->pluck('pattern_signature')->filter()->unique()->values();
        $patternMovement = [];
        foreach ($patternSigs as $sig) {
            $p = DB::table('aurum_signal_patterns')->where('pattern_signature', $sig)->first();
            if ($p) {
                $patternMovement[] = [
                    'signature' => $sig,
                    'total'     => $p->total_occurrences,
                    'win_rate'  => (float) $p->win_rate,
                ];
            }
        }

        // Best / worst signal (pnl ke hisaab se)
        $best  = $signals->sortByDesc('actual_pnl_usc')->first();
        $worst = $signals->sortBy('actual_pnl_usc')->first();

        // Suggestions
        $suggestions = $this->buildSuggestions($setupBreakdown, $patternMovement, $winRate, $avgMfe, $avgMae);

        $payload = [
            'signals_generated' => $generated,
            'signals_resolved'  => $resolved,
            'wins'              => $wins,
            'losses'            => $losses,
            'win_rate'          => $winRate,
            'total_pnl_usc'     => $totalPnl,
            'avg_mfe'           => $avgMfe ? round($avgMfe, 2) : null,
            'avg_mae'           => $avgMae ? round($avgMae, 2) : null,
            'setup_breakdown'   => json_encode($setupBreakdown),
            'pattern_movement'  => json_encode($patternMovement),
            'suggestions'       => json_encode($suggestions),
            'best_signal_id'    => $best->signal_id ?? null,
            'worst_signal_id'   => $worst->signal_id ?? null,
            'updated_at'        => now(),
        ];

        // Upsert — ek din ka ek hi record
        $existing = DB::table('aurum_daily_learning')->where('learning_date', $date)->first();
        if ($existing) {
            DB::table('aurum_daily_learning')->where('id', $existing->id)->update($payload);
        } else {
            $payload['learning_date'] = $date;
            $payload['created_at'] = now();
            DB::table('aurum_daily_learning')->insert($payload);
        }

        return array_merge($payload, ['date' => $date, 'suggestions_arr' => $suggestions]);
    }

    /**
     * Report ke data se next-day suggestions banao.
     */
    private function buildSuggestions(array $setupBreakdown, array $patternMovement, float $winRate, $avgMfe, $avgMae): array
    {
        $out = [];

        // Setup-type based
        foreach ($setupBreakdown as $setup => $d) {
            if ($d['count'] >= 3 && $d['win_rate'] >= 70) {
                $out[] = "✅ {$setup} setup achha chala (" . $d['win_rate'] . "% win) — kal inhe priority do.";
            } elseif ($d['count'] >= 3 && $d['win_rate'] <= 35) {
                $out[] = "⚠️ {$setup} setup kharab chala (" . $d['win_rate'] . "% win) — kal SL chaudा rakho ya confidence threshold badhao.";
            }
        }

        // Pattern based
        foreach ($patternMovement as $p) {
            if ($p['total'] >= 5 && $p['win_rate'] <= 20) {
                $out[] = "🔴 Pattern '{$p['signature']}' kamzor (" . $p['win_rate'] . "% over {$p['total']} trades) — review karo.";
            } elseif ($p['total'] >= 5 && $p['win_rate'] >= 85) {
                $out[] = "🟢 Pattern '{$p['signature']}' majboot (" . $p['win_rate'] . "% over {$p['total']} trades).";
            }
        }

        // Risk quality
        if ($avgMfe && $avgMae && $avgMae > $avgMfe) {
            $out[] = "📉 Avg drawdown (MAE \$" . round($avgMae, 1) . ") avg profit (MFE \$" . round($avgMfe, 1) . ") se zyada — SL placement review karo.";
        }

        // Overall
        if ($winRate >= 70) {
            $out[] = "📈 Din ka overall win rate {$winRate}% — accha. Strategy stable.";
        } elseif ($winRate > 0 && $winRate <= 40) {
            $out[] = "📉 Din ka win rate sirf {$winRate}% — kal kam signals, zyada selective raho.";
        }

        if (empty($out)) {
            $out[] = "Aaj koi strong pattern nahi — data jam raha hai, normal continue karo.";
        }

        return $out;
    }
}