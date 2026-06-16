<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Trading\SignalPatternTracker;
use Illuminate\Support\Facades\DB;

class TradeBrainController extends Controller
{
    public function index()
    {
        $signals = DB::table('aurum_signals')
            ->whereNotNull('linked_trade_id')
            ->where('status', 'executed')
            ->orderBy('id', 'desc')
            ->get();

        $trades = [];
        foreach ($signals as $sig) {
            $order = DB::table('aurum_mt5_orders_queue')
                ->where('id', $sig->linked_trade_id)
                ->first();
            if (!$order || !$order->result_ticket) {
                continue;
            }
            $pos = DB::table('aurum_mt5_positions')
                ->where('mt5_ticket', $order->result_ticket)
                ->first();
            if (!$pos || $pos->status !== 'open') {
                continue;
            }

            // Group ka anubhav — sub_category waale purane resolved signal (outlier-filter ke saath)
            $mem = SignalPatternTracker::groupMemory($sig);

            $trades[] = (object) [
                'signal' => $sig,
                'pos'    => $pos,
                'mem'    => $mem,
            ];
        }

        $stats = [
            'open'  => count($trades),
            'watch' => 0,
            'hold'  => 0,
        ];
        foreach ($trades as $t) {
            if (in_array($t->signal->brain_action, ['REVERSAL', 'CHHOTI-JEET', 'BREAKOUT'])) {
                $stats['watch']++;
            } else {
                $stats['hold']++;
            }
        }

        return view('app.admin.trade-brain.index', compact('trades', 'stats'));
    }
}
