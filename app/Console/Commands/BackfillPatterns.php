<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use App\Services\Trading\SignalPatternTracker;

class BackfillPatterns extends Command
{
    protected $signature = 'aurum:backfill-patterns';
    protected $description = 'Backfill pattern signatures and process expired signals';

    public function handle()
    {
        $tracker = new SignalPatternTracker();
        
        // Step 1 · Backfill signatures
        $noSig = DB::table('aurum_signals')->whereNull('pattern_signature')->get();
        $this->info('Signals missing signature: ' . $noSig->count());
        
        foreach ($noSig as $sig) {
            $ctx = json_decode($sig->market_context, true);
            
            if (!$ctx || !isset($ctx['direction_analysis'])) {
                $ctx = [
                    'direction_analysis' => [
                        'score' => $sig->brain_agreement ?? 50,
                        'timeframes' => [
                            'M15' => [
                                'rsi_14' => 50,
                                'atr_14' => $sig->atr_value ?? 5,
                                'trend' => $sig->direction === 'BUY' ? 'BULLISH' : 'BEARISH',
                            ]
                        ]
                    ]
                ];
            }
            
            $sigStr = $tracker->generateSignature($sig->direction, $ctx);
            DB::table('aurum_signals')->where('id', $sig->id)->update(['pattern_signature' => $sigStr]);
        }
        $this->info('Signatures backfilled');
        
        // Step 2 · Process expired
        $processed = $tracker->processExpiredSignals();
        $this->info('Expired signals processed: ' . $processed);
        
        // Step 3 · Show results
        $this->line('');
        $this->info('=== Patterns ===');
        $patterns = DB::table('aurum_signal_patterns')->get();
        $this->line('Total patterns: ' . $patterns->count());
        
        foreach ($patterns as $p) {
            $this->line('');
            $this->line('  ' . $p->pattern_signature);
            $this->line('    Occurrences: ' . $p->total_occurrences . ' · W:' . $p->wins . ' L:' . $p->losses . ' · WinRate: ' . $p->win_rate . '%');
            $this->line('    Best: ' . $p->best_pnl_usc . ' · Worst: ' . $p->worst_pnl_usc . ' USC');
        }
    }
}
