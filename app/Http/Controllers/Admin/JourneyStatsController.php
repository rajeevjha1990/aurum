<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;

class JourneyStatsController extends Controller
{
    public function index()
    {
        $mode = DB::table('aurum_settings')->where('key', 'signal_group_mode')->value('value') === 'pattern'
            ? 'pattern' : 'zone';

        // Per-pattern A/B/flat counts
        $abRows = DB::table('aurum_signals')
            ->whereNotNull('pattern_signature')
            ->whereNotNull('journey_direction')
            ->selectRaw('pattern_signature, journey_direction, count(*) as n')
            ->groupBy('pattern_signature', 'journey_direction')
            ->get();

        $ab = [];
        foreach ($abRows as $r) {
            $ab[$r->pattern_signature][$r->journey_direction] = $r->n;
        }

        $rows = [];
        foreach ($ab as $pat => $d) {
            $a = $d['A'] ?? 0;
            $b = $d['B'] ?? 0;
            $flat = $d['flat'] ?? 0;
            $total = $a + $b + $flat;

            // Ranges from group_profile (pattern-mode)
            $prof = DB::table('aurum_group_profile')
                ->where('group_key', $pat)->where('group_type', 'pattern')->first();

            // Win stats from signal_patterns
            $stat = DB::table('aurum_signal_patterns')
                ->where('pattern_signature', $pat)->first();

            // Tier/status from strategy
            $cfg = DB::table('aurum_pattern_strategy')
                ->where('pattern_signature', $pat)->first();

            $rows[] = (object) [
                'pattern'  => $pat,
                'a'        => $a,
                'b'        => $b,
                'flat'     => $flat,
                'total'    => $total,
                'a_pct'    => $total > 0 ? round($a / $total * 100) : 0,
                'b_pct'    => $total > 0 ? round($b / $total * 100) : 0,
                'jeet_min' => $prof->jeet_mfe_min ?? null,
                'jeet_max' => $prof->jeet_mfe_max ?? null,
                'win_rate' => $stat->win_rate ?? null,
                'tier'     => $cfg->tier ?? '-',
                'status'   => $cfg->status ?? '-',
            ];
        }

        // B-heavy pehle (Phase 6 analysis ke liye sabse interesting upar)
        usort($rows, fn($x, $y) => $y->b_pct <=> $x->b_pct);

        return view('app.admin.journey-stats.index', compact('rows', 'mode'));
    }
}
