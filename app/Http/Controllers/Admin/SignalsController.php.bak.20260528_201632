<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Trading\SignalGenerator;
use App\Services\Trading\CandleBuilder;
use App\Services\Trading\Indicators;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SignalsController extends Controller
{
    public function index()
    {
        $recentSignals = DB::table('aurum_signals')
            ->orderBy('id', 'desc')
            ->limit(50)
            ->get();

        foreach ($recentSignals as $sig) {
            if ($sig->pattern_signature) {
                $sig->pattern_stats = DB::table('aurum_signal_patterns')
                    ->where('pattern_signature', $sig->pattern_signature)
                    ->first();
            } else {
                $sig->pattern_stats = null;
            }

            // Price journey — sirf resolved signals ke liye (jinmें ticks honge)
            if ($sig->outcome !== 'pending') {
                $sig->journey = (new \App\Services\Trading\SignalJourneyService())->analyze($sig);
            } else {
                $sig->journey = ['available' => false, 'reason' => 'Signal abhi live hai'];
            }

            $now = now();
            $expiresAt = \Carbon\Carbon::parse($sig->expires_at);
            $sig->is_active = $sig->outcome === 'pending' && $now < $expiresAt;
            $sig->mins_remaining = $sig->is_active ? max(0, $now->diffInMinutes($expiresAt, false)) : 0;

            if ($sig->entry_valid_until) {
                $entryUntil = \Carbon\Carbon::parse($sig->entry_valid_until);
                $sig->entry_open = $now < $entryUntil;
                $sig->entry_mins_left = $sig->entry_open ? max(0, $now->diffInMinutes($entryUntil, false)) : 0;
            } else {
                $sig->entry_open = false;
                $sig->entry_mins_left = 0;
            }
        }

        $stats = [
            'total' => DB::table('aurum_signals')->count(),
            'pending' => DB::table('aurum_signals')->where('status', 'pending')->count(),
            'executed' => DB::table('aurum_signals')->where('status', 'executed')->count(),
            'rejected' => DB::table('aurum_signals')->where('status', 'rejected')->count(),
            'expired' => DB::table('aurum_signals')->where('status', 'expired')->count(),
            'today' => DB::table('aurum_signals')->whereDate('created_at', today())->count(),
            'setup_counts' => DB::table('aurum_signals')
                ->select('setup_type', DB::raw('count(*) as n'))
                ->whereNotNull('setup_type')
                ->groupBy('setup_type')
                ->pluck('n', 'setup_type')
                ->toArray(),
        ];

        $candleBuilder = new CandleBuilder();
        $candleBuilder->buildCandlesFromTicks('XAUUSDc', 'M15', 100);
        $candles = $candleBuilder->getCandles('XAUUSDc', 'M15', 60);
        $indicators = count($candles) >= 50 ? Indicators::computeAll($candles) : null;

        $latestTick = DB::table('aurum_mt5_ticks')->latest('id')->first();

        return view('app.admin.signals.index', compact('recentSignals', 'stats', 'indicators', 'latestTick'));
    }

    public function show($id)
    {
        $signal = DB::table('aurum_signals')->find($id);
        if (!$signal) {
            return redirect()->route('app.admin.signals')->withErrors(['error' => 'Signal not found']);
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

        return view('app.admin.signals.show', compact(
            'signal', 'context', 'journey', 'pattern', 'setupLabel'
        ));
    }

    public function generate(SignalGenerator $generator)
    {
        $intelligence = new \App\Services\Trading\SignalIntelligence();
        $result = $intelligence->analyze('XAUUSDc');

        if ($result['status'] === 'signal_ready') {
            $tracker = new \App\Services\Trading\SignalPatternTracker();
            $patternSig = $tracker->generateSignature($result['direction'], $result['intelligence']);

            $setupType = (new \App\Services\Trading\SignalClassifier())
                ->classify($result['intelligence'], $result['direction']);

            $signalId = 'SIG' . strtoupper(\Illuminate\Support\Str::random(10));

            // Market structure + sub_category — GenerateSignal jaisa
            $marketStructure = null;
            $structureDetail = null;
            $subCategory = strtolower($result['direction']) . '_unknown';
            $dirAnalysis = $result['intelligence']['direction_analysis'] ?? null;
            if ($dirAnalysis) {
                $ms = $intelligence->calculateMarketStructure($dirAnalysis);
                $marketStructure = $ms['structure'] ?? null;
                $structureDetail = isset($ms['detail']) ? json_encode($ms['detail']) : null;
                $subCategory = strtolower($result['direction']) . '_' . ($marketStructure ?? 'unknown');
            }

            \DB::table('aurum_signals')->insert([
                'signal_id' => $signalId,
                'symbol' => 'XAUUSDc',
                'timeframe' => 'M15',
                'setup_type' => $setupType,
                'direction' => $result['direction'],
                'entry_price' => $result['entry_price'],
                'sl_price' => $result['sl_price'],
                'tp_price' => $result['tp_price'],
                'confidence' => $result['confidence'] / 100,
                'brain_agreement' => $result['intelligence']['direction_analysis']['score'] ?? 0,
                'atr_value' => $result['intelligence']['targets_analysis']['atr'] ?? 0,
                'rr_ratio' => $result['rr_ratio'],
                'status' => 'pending',
                'pattern_signature' => $patternSig,
                'market_structure' => $marketStructure,
                'sub_category' => $subCategory,
                'structure_detail' => $structureDetail,
                'guidance' => $result['guidance'] ?? null,
                'entry_valid_until' => now()->addMinutes($result['entry_valid_minutes'] ?? 10),
                'exit_recommended_by' => now()->addMinutes($result['exit_recommended_minutes'] ?? 90),
                'market_context' => json_encode($result['intelligence']),
                'signal_time' => now(),
                'expires_at' => now()->addMinutes($result['exit_recommended_minutes'] ?? 90),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return back()->with('success', '🎯 Signal ' . $signalId . ' · ' . $result['direction'] . ' @ $' . $result['entry_price'] . ' · Confidence: ' . $result['confidence'] . '%');
        }

        return back()->withErrors(['error' => '⚠️ Signal skipped: ' . ($result['reason'] ?? 'unknown')]);
    }

    public function approve(Request $request, $id, SignalGenerator $generator)
    {
        $result = $generator->approveAndExecute($id);

        if (isset($result['error'])) {
            return back()->withErrors(['error' => $result['error']]);
        }

        return back()->with('success',
            "Signal {$result['signal_id']} approved · Order {$result['order_uuid']} queued"
        );
    }

    public function reject(Request $request, $id, SignalGenerator $generator)
    {
        $reason = $request->input('reason', 'Manually rejected');
        $generator->reject($id, $reason);

        return back()->with('success', 'Signal rejected');
    }

    public function distribute(Request $request, $id, \App\Services\Trading\PoolTradeService $poolService)
    {
        $signal = \DB::table('aurum_signals')->find($id);
        if (!$signal) return back()->withErrors(['error' => 'Signal not found']);
        if ($signal->status !== 'approved') return back()->withErrors(['error' => 'Signal must be approved first']);

        $result = $poolService->createPoolTradeProposal([
            'symbol' => $signal->symbol ?? 'XAUUSDc',
            'direction' => $signal->direction,
            'entry_price' => $signal->entry_price,
            'sl_price' => $signal->sl_price,
            'tp_price' => $signal->tp_price,
        ], (int)$id);

        if (isset($result['error'])) {
            return back()->withErrors(['error' => $result['error']]);
        }

        \DB::table('aurum_signals')->where('id', $id)->update([
            'status' => 'distributed',
            'updated_at' => now(),
        ]);

        $msg = sprintf('Pool trade created · %d members · Pool lot %s · Capital %s USC · Ref %s',
            $result['composition']['eligible_count'],
            $result['composition']['pool_lot_size'],
            number_format($result['composition']['total_capital_usc']),
            $result['reference']
        );
        return redirect()->route('app.admin.pool-trades.show', $result['pool_trade_id'])->with('success', $msg);
    }
}