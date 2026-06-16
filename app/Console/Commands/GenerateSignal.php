<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use App\Services\Trading\SignalIntelligence;
use App\Services\Trading\SignalClassifier;
use App\Services\Trading\SignalGenerator;
use App\Services\Trading\SignalPatternTracker;
use App\Services\Trading\PatternFilter;

class GenerateSignal extends Command
{
    protected $signature = 'aurum:generate-signal';
    protected $description = 'Run signal intelligence on M15 candle close';

    public function handle()
    {
        $this->info('=== Signal Intelligence Run · ' . now()->format('Y-m-d H:i:s') . ' ===');

        $intelligence = new SignalIntelligence();
        $result = $intelligence->analyze('XAUUSDc');

        if ($result['status'] === 'signal_ready') {

            // ---- Replace-if-better guard ----
            // Koi pending signal jiski entry window abhi khuli hai aur koi trade nahi khula
            $newConf = (float) $result['confidence']; // percentage scale (e.g. 73)

            $liveSignal = DB::table('aurum_signals')
                ->where('status', 'pending')
                ->whereNull('linked_trade_id')
                ->whereNotNull('entry_valid_until')
                ->where('entry_valid_until', '>', now())
                ->orderByDesc('id')
                ->first();

            if ($liveSignal) {
                $oldConf = (float) $liveSignal->confidence * 100; // DB decimal -> percentage

                if ($newConf >= $oldConf + 10) {
                    DB::table('aurum_signals')
                        ->where('id', $liveSignal->id)
                        ->update([
                            'status'           => 'rejected',
                            'outcome'          => 'cancelled',
                            'rejection_reason' => 'Superseded by higher-confidence signal ('
                                . round($oldConf, 1) . '% -> ' . round($newConf, 1) . '%)',
                            'updated_at'       => now(),
                        ]);
                    $this->warn('↻ Replaced signal ' . $liveSignal->signal_id
                        . ' (' . round($oldConf, 1) . '% -> ' . round($newConf, 1) . '%)');
                } else {
                    $this->warn('⚠️ Signal skipped: live signal ' . $liveSignal->signal_id
                        . ' active (' . round($oldConf, 1) . '%), naya ' . round($newConf, 1)
                        . '% — +10% margin nahi mila');
                    return Command::SUCCESS;
                }
            }
            // ---- end guard ----

            // Pattern signature
            $tracker = new \App\Services\Trading\SignalPatternTracker();
            $patternSig = $tracker->generateSignature($result['direction'], $result['intelligence']);
            // Phase 7 auto-fill: naya pattern -> strategy registry mein auto-register (observe/new).
            // Sirf tab insert jab pehle se na ho — purani entry ka tier/status chhede bina.
            if (!empty($patternSig)) {
                $exists = DB::table('aurum_pattern_strategy')->where('pattern_signature', $patternSig)->exists();
                if (!$exists) {
                    DB::table('aurum_pattern_strategy')->insert([
                        'pattern_signature' => $patternSig,
                        'tier'       => 'observe',
                        'status'     => 'new',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
            // Market structure — sirf RECORD (signal generation nahi badalta)
            $marketStructure = null;
            $structureDetail = null;
            $subCategory = strtolower($result['direction']) . '_unknown';
            $dirAnalysis = $result['intelligence']['direction_analysis'] ?? null;
            if ($dirAnalysis) {
                $ms = (new SignalIntelligence())->calculateMarketStructure($dirAnalysis);
                $marketStructure = $ms['structure'] ?? null;
                $structureDetail = isset($ms['detail']) ? json_encode($ms['detail']) : null;
                $subCategory = strtolower($result['direction']) . '_' . ($marketStructure ?? 'unknown');
            }
            // ---- Same-group block ----
            // Ek group ka ek waqt sirf ek live signal. Usi group ka pending
            // signal already hai to naya skip — clustering rokne ke liye.
            $sameGroupLive = DB::table('aurum_signals')
                ->where('pattern_signature', $patternSig)
                ->where('outcome', 'pending')
                ->orderByDesc('id')
                ->first();

            if ($sameGroupLive) {
                $this->warn('⚠️ Signal skipped: same group already live'
                    . ' — group [' . $patternSig . ']'
                    . ' — live signal ' . $sameGroupLive->signal_id);
                return Command::SUCCESS;
            }
            // ---- end same-group block ----

            // Setup type classification
            $setupType = (new SignalClassifier())
                ->classify($result['intelligence'], $result['direction']);

            // Save signal
            $signalId = 'SIG' . strtoupper(Str::random(10));
            $dbId = DB::table('aurum_signals')->insertGetId([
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

            $this->info("🎯 SIGNAL GENERATED!");
            $this->line("  ID: $signalId");

            // Auto-approve: setting ON ho to win-ratio dekh kar approve ya reject
            $autoOn = (int) DB::table('aurum_settings')->where('key', 'signal_auto_trade')->value('value');
            if ($autoOn === 1) {
                $sigRow = DB::table('aurum_signals')->where('id', $dbId)->first();
                $mem = SignalPatternTracker::groupMemory($sigRow);
                $threshold = (float) DB::table('aurum_settings')->where('key', 'signal_win_threshold')->value('value');
                $generator = new SignalGenerator();
                if ($mem && $mem->trades_count > 0) {
                    $winPct = $mem->win_count / $mem->trades_count * 100;
                    $basis = 'overall';

                    // SESSION-AWARE: agar is group-session mein 5+ trade hain to
                    // overall ke bajaye us session ka apna win% dekho.
                    $mode = DB::table('aurum_settings')->where('key', 'signal_group_mode')->value('value') === 'pattern' ? 'pattern' : 'zone';
                    $groupKey = $mode === 'pattern' ? $sigRow->pattern_signature : $sigRow->sub_category;
                    $h = (int) now()->format('G');
                    $sess = $h <= 5 ? 'asia' : ($h <= 12 ? 'london' : ($h <= 20 ? 'ny' : 'late'));
                    if ($groupKey) {
                        $sRow = DB::table('aurum_group_session')
                            ->where('group_key', $groupKey)->where('group_type', $mode)
                            ->where('session', $sess)->first();
                        if ($sRow && $sRow->total >= 5) {
                            $winPct = (float) $sRow->win_rate;
                            $basis = "session={$sess} ({$sRow->total} trade)";
                        }
                    }

                    // Phase 3: Pattern Filter (mode setting se — default banned_only).
                    // Option 2: block hone par signal PENDING rehta hai (data chalti rahe),
                    // sirf trade nahi bhejte.
                    $filterMode = (string) (DB::table('aurum_settings')->where('key','pattern_filter_mode')->value('value') ?? 'banned_only');
                    $verdict = (new PatternFilter())->evaluate($sigRow->pattern_signature, $filterMode);
                    $gateBlock = !$verdict['allow'] || in_array($verdict['reason'], ['building_sample', 'unregistered_pattern', 'no_pattern'], true);
                    if ($gateBlock) {
                        $this->line("  Filter BLOCK [{$filterMode}]: {$verdict['reason']} — trade nahi bheja (signal pending)");
                        \Log::info("PatternFilter BLOCK: {$sigRow->pattern_signature} reason={$verdict['reason']} mode={$filterMode}");
                    } elseif ($winPct >= $threshold) {
                        $generator->approveAndExecute($dbId);
                        $this->line("  Auto-approve: win {$winPct}% >= {$threshold}% [{$basis}] -> trade bheja");
                    } else {
                        $generator->reject($dbId, "Auto-reject: win {$winPct}% < {$threshold}% [{$basis}]");
                        $this->line("  Auto-reject: win {$winPct}% < {$threshold}% [{$basis}]");
                    }
                } else {
                    $this->line("  Auto-approve skip: group ka koi anubhav nahi");
                }
            }
            $this->line("  Direction: {$result['direction']}");
            $this->line("  Setup: $setupType");
            $this->line("  Entry: \${$result['entry_price']}");
            $this->line("  SL: \${$result['sl_price']}");
            $this->line("  TP: \${$result['tp_price']}");
            $this->line("  R:R: {$result['rr_ratio']}");
            $this->line("  Confidence: {$result['confidence']}%");

            return Command::SUCCESS;
        }

        $this->warn('⚠️ Signal skipped: ' . ($result['reason'] ?? 'unknown'));
        return Command::SUCCESS;
    }
}