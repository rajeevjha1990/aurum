<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Trading\SignalIntelligence;
use Illuminate\Support\Facades\DB;

class SignalReadinessController extends Controller
{
    public function index()
    {
        // Live analysis — signal banaye bina, sirf status
        $report = (new SignalIntelligence())->analyze('XAUUSDc');

        // Latest price
        $tick = DB::table('aurum_mt5_ticks')
            ->where('symbol', 'XAUUSDc')
            ->orderBy('id', 'desc')
            ->first();
        $latestPrice = $tick ? round(($tick->bid + $tick->ask) / 2, 2) : null;
        $tickTime = $tick->tick_time ?? null;

        // 5 layers — har ek ka status
        $status = $report['status'] ?? 'skipped';
        $reason = $report['reason'] ?? null;
        $isReady = $status === 'signal_ready';

        // Kis layer pe ruka — reason se
        $layers = [
            'direction'  => ['name' => 'Direction', 'desc' => 'Multi-timeframe trend align', 'state' => 'pending'],
            'entry'      => ['name' => 'Entry Timing', 'desc' => 'Price EMA ke paas, ATR theek', 'state' => 'pending'],
            'targets'    => ['name' => 'Targets / R:R', 'desc' => 'SL-TP placement, R:R 1.5+', 'state' => 'pending'],
            'confidence' => ['name' => 'Confidence', 'desc' => '70%+ overall score', 'state' => 'pending'],
            'validation' => ['name' => 'Validation', 'desc' => 'Pre-flight safety checks', 'state' => 'pending'],
        ];

        // reason se pata — kahan tak pohcha
        if ($isReady) {
            foreach ($layers as $k => $v) $layers[$k]['state'] = 'pass';
        } else {
            $order = ['direction', 'entry', 'targets', 'confidence', 'validation'];
            $failLayer = 'direction';
            if (str_contains($reason ?? '', 'Direction conflict'))      $failLayer = 'direction';
            elseif (str_contains($reason ?? '', 'entry timing'))         $failLayer = 'entry';
            elseif (str_contains($reason ?? '', 'risk:reward'))          $failLayer = 'targets';
            elseif (str_contains($reason ?? '', 'confidence'))           $failLayer = 'confidence';
            elseif (str_contains($reason ?? '', 'validation'))           $failLayer = 'validation';

            $reachedFail = false;
            foreach ($order as $lk) {
                if ($lk === $failLayer) { $layers[$lk]['state'] = 'fail'; $reachedFail = true; }
                elseif (!$reachedFail) { $layers[$lk]['state'] = 'pass'; }
                else { $layers[$lk]['state'] = 'pending'; }
            }
        }

        // Direction data — timeframes, BUY/SELL kis taraf
        $dir = $report['direction'] ?? null;
        $confidence = $report['confidence'] ?? null;
        // Recent signals — haal ke 8, group ke saath
        $recentSignals = DB::table('aurum_signals')
            ->orderBy('id', 'desc')
            ->limit(8)
            ->get(['signal_id', 'direction', 'pattern_signature', 'outcome', 'status', 'created_at']);

        // Abhi live groups — jinka koi signal pending hai (yahi groups block ho rahe)
        $liveGroups = DB::table('aurum_signals')
            ->where('outcome', 'pending')
            ->whereNotNull('pattern_signature')
            ->orderBy('id', 'desc')
            ->get(['signal_id', 'direction', 'pattern_signature', 'expires_at'])
            ->unique('pattern_signature');

        return view('app.admin.signal-readiness.index', compact(
            'report', 'status', 'reason', 'isReady', 'layers',
            'dir', 'confidence', 'latestPrice', 'tickTime',
            'recentSignals', 'liveGroups'
        ));
    }
}