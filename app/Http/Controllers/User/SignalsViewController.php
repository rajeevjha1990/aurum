<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SignalsViewController extends Controller
{
    private const WIN_OUTCOMES  = ['win', 'tp_hit', 'expired_in_profit'];
    private const LOSS_OUTCOMES = ['loss', 'sl_hit', 'expired_in_loss'];
    private const ACTIVE_STATUS = ['pending'];
    private const SETUP_TYPES   = ['trend', 'reversal', 'breakout', 'range'];

    public function index(Request $request)
    {
        $status = $request->get('status', 'active');
        $setup  = $request->get('setup', 'all');

        $query = DB::table('aurum_signals')->orderBy('id', 'desc');

        if ($status === 'active') {
            $query->whereIn('status', self::ACTIVE_STATUS)
                  ->where(function ($q) {
                      $q->whereNull('entry_valid_until')
                        ->orWhere('entry_valid_until', '>', now());
                  });
        } elseif ($status === 'closed') {
            $query->whereNotIn('status', self::ACTIVE_STATUS);
        }

        if (in_array($setup, self::SETUP_TYPES, true)) {
            $query->where('setup_type', $setup);
        }

        $signals = $query->limit(100)->get();
        $now = now();

        foreach ($signals as $sig) {
            if (!empty($sig->entry_valid_until)) {
                $eu = \Carbon\Carbon::parse($sig->entry_valid_until);
                $sig->entry_open = $now < $eu;
                $sig->entry_mins_left = $sig->entry_open ? max(0, $now->diffInMinutes($eu, false)) : 0;
            } else {
                $sig->entry_open = false;
                $sig->entry_mins_left = 0;
            }

            if (!empty($sig->exit_recommended_by)) {
                $xb = \Carbon\Carbon::parse($sig->exit_recommended_by);
                $sig->exit_active = $now < $xb;
                $sig->exit_mins_left = $sig->exit_active ? max(0, $now->diffInMinutes($xb, false)) : 0;
            } else {
                $sig->exit_active = false;
                $sig->exit_mins_left = 0;
            }

            if (!empty($sig->pattern_signature)) {
                $sig->pattern_stats = DB::table('aurum_signal_patterns')
                    ->where('pattern_signature', $sig->pattern_signature)->first();
            } else {
                $sig->pattern_stats = null;
            }

            if (in_array($sig->outcome, self::WIN_OUTCOMES, true)) {
                $sig->result = 'win';
            } elseif (in_array($sig->outcome, self::LOSS_OUTCOMES, true)) {
                $sig->result = 'loss';
            } elseif (in_array($sig->status, self::ACTIVE_STATUS, true)) {
                $sig->result = 'active';
            } else {
                $sig->result = 'neutral';
            }
        }

        $wins   = DB::table('aurum_signals')->whereIn('outcome', self::WIN_OUTCOMES)->count();
        $losses = DB::table('aurum_signals')->whereIn('outcome', self::LOSS_OUTCOMES)->count();

        $stats = [
            'total'  => DB::table('aurum_signals')->count(),
            'active' => DB::table('aurum_signals')->whereIn('status', self::ACTIVE_STATUS)->count(),
            'wins'   => $wins,
            'losses' => $losses,
        ];
        $stats['win_rate'] = ($wins + $losses) > 0
            ? round(($wins / ($wins + $losses)) * 100, 1)
            : 0;

        $setupCounts = DB::table('aurum_signals')
            ->select('setup_type', DB::raw('count(*) as n'))
            ->whereIn('setup_type', self::SETUP_TYPES)
            ->groupBy('setup_type')
            ->pluck('n', 'setup_type')
            ->toArray();

        return view('app.user.signals.index', compact('signals', 'stats', 'status', 'setup', 'setupCounts'));
    }

    public function show($id)
    {
        $signal = DB::table('aurum_signals')->find($id);
        if (!$signal) {
            return redirect()->route('app.user.signals')->withErrors(['error' => 'Signal not found']);
        }

        $context = $signal->market_context
            ? json_decode($signal->market_context, true)
            : null;

        $journey = (new \App\Services\Trading\SignalJourneyService())->analyze($signal);

        $pattern = null;
        if ($signal->pattern_signature) {
            $pattern = DB::table('aurum_signal_patterns')
                ->where('pattern_signature', $signal->pattern_signature)
                ->first();
        }

        $setupLabel = (new \App\Services\Trading\SignalClassifier())
            ->label($signal->setup_type ?? 'unclassified');

        return view('app.user.signals.show', compact(
            'signal', 'context', 'journey', 'pattern', 'setupLabel'
        ));
    }
}