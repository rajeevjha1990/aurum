<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Trading\SignalGenerator;
use App\Services\Trading\SignalPatternTracker;
use App\Services\Trading\PatternFilter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TradeManagerController extends Controller
{
    // Brain: kitne trade ke baad faisla bharosemand
    private const MIN_TRADES = 15;
    private const WIN_THRESHOLD = 55.0;

    public function index()
    {
        $pending = DB::table('aurum_signals')
            ->where('status', 'pending')
            ->orderBy('id', 'desc')
            ->get();

        foreach ($pending as $sig) {
            $sig->brain = $this->evaluate($sig);
        }

        $stats = [
            'pending'   => $pending->count(),
            'layak'     => $pending->where('brain.verdict', 'TRADE-LAYAK')->count(),
            'avoid'     => $pending->where('brain.verdict', 'AVOID')->count(),
            'no_data'   => $pending->where('brain.verdict', 'ANUBHAV-KAM')->count(),
        ];

        $lotSize = DB::table('aurum_settings')->where('key', 'signal_lot_size')->value('value');
        $autoTrade = (int) DB::table('aurum_settings')->where('key', 'signal_auto_trade')->value('value');
        $groupMode = DB::table('aurum_settings')->where('key', 'signal_group_mode')->value('value');
        $maxOpen = DB::table('aurum_settings')->where('key', 'signal_max_open')->value('value');

        return view('app.admin.trade-manager.index', compact('pending', 'stats', 'lotSize', 'autoTrade', 'groupMode', 'maxOpen'));
    }

    /**
     * Brain group-source toggle — zone (sub_category) ya pattern (pattern_signature).
     */
    public function toggleGroupMode(Request $request)
    {
        $mode = $request->input('group_mode') === 'pattern' ? 'pattern' : 'zone';
        DB::table('aurum_settings')->where('key', 'signal_group_mode')->update([
            'value'      => $mode,
            'updated_at' => now(),
        ]);
        return back()->with('success', $mode === 'pattern'
            ? 'Brain ab pattern-wise dekhega (pattern_signature)'
            : 'Brain ab zone-wise dekhega (sub_category)');
    }

    /**
     * Auto-trade toggle — ON hone par signal apne-aap approve+execute hota hai.
     */
    public function toggleAutoTrade(Request $request)
    {
        $on = $request->input('auto_trade') == '1' ? 1 : 0;
        DB::table('aurum_settings')->where('key', 'signal_auto_trade')->update([
            'value'      => $on,
            'updated_at' => now(),
        ]);
        return back()->with('success', $on
            ? 'Auto-trade ON — naya signal apne-aap trade hoga'
            : 'Auto-trade OFF — signal manually bhejna hoga');
    }

    /**
     * Position size (signal_lot_size) save karo — har signal-trade par lagu.
     */
    public function saveSettings(Request $request)
    {
        $lot = (float) $request->input('lot_size');
        if ($lot <= 0) {
            return back()->withErrors(['error' => 'Lot size 0 se bada hona chahiye']);
        }
        $maxOpen = (int) $request->input('max_open');
        if ($maxOpen < 1) {
            return back()->withErrors(['error' => 'Max open trades kam se kam 1 hona chahiye']);
        }
        DB::table('aurum_settings')->where('key', 'signal_lot_size')->update([
            'value'      => $lot,
            'updated_at' => now(),
        ]);
        DB::table('aurum_settings')->where('key', 'signal_max_open')->update([
            'value'      => $maxOpen,
            'updated_at' => now(),
        ]);
        return back()->with('success', "Settings save — lot {$lot}, max-open {$maxOpen}");
    }

    /**
     * Brain — group x structure ka record padh kar faisla.
     */
    private function evaluate($sig): array
    {
        $out = [
            'verdict'      => 'ANUBHAV-KAM',
            'reason'       => 'Group memory abhi khali',
            'trades_count' => 0,
            'win_pct'      => null,
            'mfe_low'      => null,
            'mfe_high'     => null,
            'mae_low'      => null,
            'mae_high'     => null,
            // Gate details — Pattern Strategy (config) + live stats se
            'gate1_wr'     => null,
            'gate2_wr'     => null,
            'gate1_thr'    => null,
            'gate2_thr'    => null,
            'min_sample'   => null,
            'filter_reason'=> null,
        ];

        // Anubhav (display ke liye — ranges)
        $mem = SignalPatternTracker::groupMemory($sig);
        if ($mem) {
            $out['trades_count'] = $mem->trades_count;
            $out['mfe_low']      = $mem->mfe_low;
            $out['mfe_high']     = $mem->mfe_high;
            $out['mae_low']      = $mem->mae_low;
            $out['mae_high']     = $mem->mae_high;
            $out['win_pct']      = $mem->trades_count > 0
                ? round($mem->win_count / $mem->trades_count * 100, 1) : null;
        }

        // Gate config (pattern_strategy) — gate details dikhane ke liye
        $cfg = !empty($sig->pattern_signature)
            ? DB::table('aurum_pattern_strategy')->where('pattern_signature', $sig->pattern_signature)->first()
            : null;
        if ($cfg) {
            $out['gate1_thr']  = (float) $cfg->gate_1_threshold;
            $out['gate2_thr']  = (float) $cfg->gate_2_threshold;
            $out['min_sample'] = (int) $cfg->min_sample_size;
        }

        // ASLI VERDICT — ab PatternFilter (gates) se, na ki purana groupMemory.
        // Mode setting se (banned_only / full).
        $mode = (string) (DB::table('aurum_settings')->where('key','pattern_filter_mode')->value('value') ?? 'banned_only');
        $v = (new PatternFilter())->evaluate($sig->pattern_signature ?? null, $mode);
        $out['gate1_wr']      = $v['gate1_wr'];
        $out['gate2_wr']      = $v['gate2_wr'];
        $out['filter_reason'] = $v['reason'];

        // Filter reason -> page verdict
        if (!$v['allow']) {
            $out['verdict'] = 'AVOID';
            $out['reason']  = "Filter BLOCK: {$v['reason']} (mode {$mode})";
        } elseif (in_array($v['reason'], ['building_sample','unregistered_pattern','no_pattern'])) {
            $out['verdict'] = 'ANUBHAV-KAM';
            $out['reason']  = "Data ban raha hai: {$v['reason']} (sample {$v['sample']})";
        } else {
            $out['verdict'] = 'TRADE-LAYAK';
            $out['reason']  = "Gates pass: {$v['reason']} (mode {$mode})";
        }

        return $out;
    }

    /**
     * Signal ko approval/execute ke liye aage bhejo.
     */
    public function send(Request $request, $id, SignalGenerator $generator)
    {
        $result = $generator->approveAndExecute($id);

        if (isset($result['error'])) {
            return back()->withErrors(['error' => $result['error']]);
        }

        return back()->with('success',
            "Signal {$result['signal_id']} bheja gaya · Order {$result['order_uuid']} queue mein");
    }

    /**
     * Pending signal ko reject karo — koi trade nahi jaata.
     */
    public function reject($id)
    {
        $sig = DB::table('aurum_signals')->where('id', $id)->first();
        if (!$sig) {
            return back()->withErrors(['error' => 'Signal nahi mila']);
        }
        if ($sig->status !== 'pending') {
            return back()->withErrors(['error' => "Signal {$sig->signal_id} pending nahi hai — reject nahi ho sakta"]);
        }
        DB::table('aurum_signals')->where('id', $id)->update([
            'status'           => 'rejected',
            'rejection_reason' => 'Trade Manager se manually reject kiya',
            'updated_at'       => now(),
        ]);
        return back()->with('success', "Signal {$sig->signal_id} reject kar diya gaya");
    }

}
