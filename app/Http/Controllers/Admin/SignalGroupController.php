<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SignalGroupController extends Controller
{
    private const WIN_OUTCOMES  = ['win', 'tp_hit', 'expired_in_profit'];
    private const LOSS_OUTCOMES = ['loss', 'sl_hit', 'expired_in_loss'];

    public function index(Request $request)
    {
        // View toggle: 'sub' -> sub_category, warna pattern_signature
        $viewName = $request->query('view') === 'sub' ? 'sub' : 'sig';
        $col = $viewName === 'sub' ? 'sub_category' : 'pattern_signature';

        // Resolved signals (MFE/MAE wale) — group stats ke liye
        $resolved = DB::table('aurum_signals')
            ->whereNotNull($col)
            ->whereNotNull('mfe_dollars')
            ->get();

        // Pending/live signals — har group mein dikhane ke liye
        $pending = DB::table('aurum_signals')
            ->where('outcome', 'pending')
            ->whereNotNull($col)
            ->get()
            ->groupBy($col);

        // 1d / 7d signal-count — har group, saare signal (resolved + pending)
        $cnt1d = DB::table('aurum_signals')
            ->whereNotNull($col)
            ->where('signal_time', '>=', now()->subDay())
            ->select($col, DB::raw('COUNT(*) as c'))
            ->groupBy($col)->pluck('c', $col);
        $cnt7d = DB::table('aurum_signals')
            ->whereNotNull($col)
            ->where('signal_time', '>=', now()->subDays(7))
            ->select($col, DB::raw('COUNT(*) as c'))
            ->groupBy($col)->pluck('c', $col);

        $groups = [];
        foreach ($resolved->groupBy($col) as $sig => $sigRows) {
            $count   = $sigRows->count();
            $wins    = $sigRows->whereIn('outcome', self::WIN_OUTCOMES)->count();
            $losses  = $sigRows->whereIn('outcome', self::LOSS_OUTCOMES)->count();
            $decided = $wins + $losses;

            $avgMfe  = round($sigRows->avg('mfe_dollars'), 2);
            $avgMae  = round($sigRows->avg('mae_dollars'), 2);
            $winRate = $decided > 0 ? round(($wins / $decided) * 100, 1) : 0;

            // First move — group ke signals pehle TP ya SL ki taraf gaye
            $firstTp = $sigRows->where('first_move', 'tp')->count();
            $firstSl = $sigRows->where('first_move', 'sl')->count();
            $firstTotal = $firstTp + $firstSl;
            $firstTpPct = $firstTotal > 0 ? round(($firstTp / $firstTotal) * 100) : 0;
            $firstSlPct = $firstTotal > 0 ? round(($firstSl / $firstTotal) * 100) : 0;
            
            // SL-recovery — SL touch hone ke baad TP tak gaya kya
            $slTouched   = $sigRows->whereNotNull('recovered_to_tp');
            $recoveredCt = $slTouched->where('recovered_to_tp', true)->count();
            $notRecovCt  = $slTouched->where('recovered_to_tp', false)->count();
            $slTouchTotal = $recoveredCt + $notRecovCt;
            $recoveredPct = $slTouchTotal > 0 ? round(($recoveredCt / $slTouchTotal) * 100) : 0;

            // Suggested SL range — MAE ke aas-paas, MFE ke andar
            $slLow  = round($avgMae * 1.1, 2);
            $slHigh = round(max($avgMae * 1.3, $avgMfe * 0.8), 2);

            // Diagnosis — failure type
            $diagnosis = 'healthy';
            $advice = 'Group theek perform kar raha hai.';
            if ($winRate < 40 && $decided >= 3) {
                if ($avgMfe >= $avgMae * 0.8) {
                    $diagnosis = 'sl_too_tight';
                    $advice = "Direction sahi (MFE \${$avgMfe}) par SL tight — SL ~\${$slLow}-\${$slHigh} range mein chaudा karo.";
                } else {
                    $diagnosis = 'wrong_direction';
                    $advice = "MFE sirf \${$avgMfe} — price profit mein gaya hi nahi. Direction galat, yeh setup avoid karo.";
                }
            } elseif ($winRate >= 70) {
                $diagnosis = 'strong';
                $advice = "Strong group ({$winRate}% win) — SL current rakho, signals priority do.";
            }

            // Recent performance — 1d (pichla din) / L7 (pichle 7 trade) ka win%
            $recentWinRate = function ($rows) {
                $w = $rows->whereIn('outcome', self::WIN_OUTCOMES)->count();
                $l = $rows->whereIn('outcome', self::LOSS_OUTCOMES)->count();
                $d = $w + $l;
                return $d > 0 ? round(($w / $d) * 100, 1) : null;
            };
            $rows1d = $sigRows->filter(fn($r) => strtotime($r->signal_time) >= strtotime('-1 day'));
            $rowsL7 = $sigRows->sortBy(fn($r) => strtotime($r->signal_time))->slice(-7);
            $win1d  = $recentWinRate($rows1d);
            $winL7  = $recentWinRate($rowsL7);

            $direction = str_starts_with($sig, 'buy') ? 'BUY' : 'SELL';

            // Is group ke abhi ke pending/live signals
            $livePending = isset($pending[$sig])
                ? $pending[$sig]->map(fn($s) => [
                    'signal_id'  => $s->signal_id,
                    'direction'  => $s->direction,
                    'entry'      => $s->entry_price,
                    'created_at' => $s->created_at,
                ])->values()->all()
                : [];

            $groups[] = [
                'signature'    => $sig,
                'direction'    => $direction,
                'count'        => $count,
                'wins'         => $wins,
                'losses'       => $losses,
                'win_rate'     => $winRate,
                'avg_mfe'      => $avgMfe,
                'avg_mae'      => $avgMae,
                'sl_low'       => $slLow,
                'sl_high'      => $slHigh,
                'diagnosis'    => $diagnosis,
                'advice'       => $advice,
                'first_tp_pct' => $firstTpPct,
                'first_sl_pct' => $firstSlPct,
                'first_total'  => $firstTotal,
                'sl_touch_total' => $slTouchTotal,
                'recovered_ct'   => $recoveredCt,
                'recovered_pct'  => $recoveredPct,
                'live_pending' => $livePending,
                'win_1d'       => $win1d,
                'win_l7'       => $winL7,
                'resolved_1d'  => $rows1d->count(),
                'resolved_l7'  => $rowsL7->count(),
                'signals_1d'   => (int) ($cnt1d[$sig] ?? 0),
            ];
        }

        foreach ($groups as &$g) {
            $g['latest_signal_at'] = empty($g['live_pending'])
                ? 0
                : max(array_map(fn($s) => strtotime($s['created_at']), $g['live_pending']));
        }
        unset($g);
        usort($groups, function ($a, $b) {
            if ($b['latest_signal_at'] !== $a['latest_signal_at']) {
                return $b['latest_signal_at'] <=> $a['latest_signal_at'];
            }
            return $b['count'] <=> $a['count'];
        });

        // Aise pending signals jinka group abhi tak resolved-data mein nahi
        // (naya pattern jo pehli baar aaya — koi resolved signal nahi)
        $knownSigs = array_column($groups, 'signature');
        $newGroups = [];
        foreach ($pending as $sig => $rows) {
            if (!in_array($sig, $knownSigs)) {
                $newGroups[] = [
                    'signature'    => $sig,
                    'direction'    => str_starts_with($sig, 'buy') ? 'BUY' : 'SELL',
                    'live_pending' => $rows->map(fn($s) => [
                        'signal_id'  => $s->signal_id,
                        'direction'  => $s->direction,
                        'entry'      => $s->entry_price,
                        'created_at' => $s->created_at,
                    ])->values()->all(),
                ];
            }
        }

        return view('app.admin.signal-groups.index', compact('groups', 'newGroups', 'viewName'));
    }
}