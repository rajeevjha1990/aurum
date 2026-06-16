<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Services\Trading\PatternFilter;

class PatternStrategyController extends Controller
{
    public function index()
    {
        // Strategy config (nayi table) + live stats (aurum_signal_patterns) join karke.
        // Stats yahan se aate hain (source of truth), strategy table sirf config rakhti hai.
        $strategies = DB::table('aurum_pattern_strategy')
            ->orderByRaw("FIELD(tier,'king','strong','marginal','observe','death')")
            ->get();

        $rows = [];
        foreach ($strategies as $s) {
            $stat = DB::table('aurum_signal_patterns')
                ->where('pattern_signature', $s->pattern_signature)
                ->first();

            $filter = new PatternFilter();
            $vBanned = $filter->evaluate($s->pattern_signature, 'banned_only');
            $vFull   = $filter->evaluate($s->pattern_signature, 'full');

            $rows[] = (object) [
                'cfg'   => $s,
                'n'     => $stat->total_occurrences ?? 0,
                'wins'  => $stat->wins ?? 0,
                'losses'=> $stat->losses ?? 0,
                'wr'    => $stat->win_rate ?? null,
                'avg'   => $stat->avg_pnl_usc ?? null,
                'v_banned' => $vBanned,
                'v_full'   => $vFull,
            ];
        }

        $stats = [
            'total'  => count($rows),
            'active' => collect($strategies)->where('status', 'active')->count(),
            'banned' => collect($strategies)->where('status', 'banned')->count(),
        ];

        return view('app.admin.patterns.index', compact('rows', 'stats'));
    }

    public function update(Request $request, int $id)
    {
        $data = $request->validate([
            'tier'            => 'required|in:king,strong,marginal,observe,death',
            'status'          => 'required|in:active,cooling_off,banned,new',
            'gate_1_threshold'=> 'required|numeric|min:0|max:100',
            'gate_2_threshold'=> 'required|numeric|min:0|max:100',
            'min_sample_size' => 'required|integer|min:1|max:100',
        ]);

        DB::table('aurum_pattern_strategy')->where('id', $id)->update([
            'tier'             => $data['tier'],
            'status'           => $data['status'],
            'gate_1_threshold' => $data['gate_1_threshold'],
            'gate_2_threshold' => $data['gate_2_threshold'],
            'min_sample_size'  => $data['min_sample_size'],
            'updated_at'       => now(),
        ]);

        return redirect()->route('app.admin.patterns')->with('success', 'Pattern updated.');
    }
}
