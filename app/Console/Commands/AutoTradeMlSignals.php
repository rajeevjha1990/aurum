<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use App\Services\Trading\SignalGenerator;
use App\Services\Trading\PatternFilter;

/**
 * Pending ML signals ko gate-check karke auto-trade pe bhejta hai.
 *
 * - Sirf ML signals (setup_type = 'ml_fresh')
 * - Jo abhi pending hain aur jinda hain (outcome = pending)
 * - Gate pass kare (SignalGenerator jaisa SAME sakht gate)
 * - Open-trade limit (signal_max_open) ke andar ho
 * - approveAndExecute() pe bhejta hai -> signal ke apne entry/SL/TP pe MT5 queue
 *
 * ML script ko bilkul nahi chhuता. Entry-window check NAHI karta
 * (kyunki ML signal 20-min late aata hai; user ne kaha signal ke price pe hi bhejo).
 */
class AutoTradeMlSignals extends Command
{
    protected $signature = 'aurum:auto-trade-ml';
    protected $description = 'Pending ML signals ko gate-check karke auto-trade pe bhejo';

    public function handle()
    {
        $now = now();
        $this->info('=== Auto-Trade ML · ' . $now->format('Y-m-d H:i:s') . ' ===');

        // Auto-trade master switch
        $autoOn = (int) DB::table('aurum_settings')->where('key', 'signal_auto_trade')->value('value');
        if ($autoOn !== 1) {
            $this->line('signal_auto_trade OFF hai -> kuch nahi kiya');
            return 0;
        }

        $maxOpen = (int) DB::table('aurum_settings')->where('key', 'signal_max_open')->value('value');
        $mode    = (string) (DB::table('aurum_settings')->where('key', 'pattern_filter_mode')->value('value') ?? 'banned_only');

        // Sirf ML, pending, jinda signals
        $signals = DB::table('aurum_signals')
            ->where('setup_type', 'ml_fresh')
            ->where('status', 'pending')
            ->where('outcome', 'pending')
            ->orderBy('id')
            ->get();

        if ($signals->isEmpty()) {
            $this->line('Koi pending ML signal nahi');
            return 0;
        }

        $generator = new SignalGenerator();
        $filter    = new PatternFilter();
        $sent = 0;
        $skipped = 0;

        foreach ($signals as $sig) {
            // Open-trade limit check (asli MT5 positions jo abhi open hain)
            $openCount = DB::table('aurum_mt5_positions')->where('status', 'open')->count();
            if ($maxOpen > 0 && $openCount >= $maxOpen) {
                $this->line("#{$sig->id} skip: open-limit full ({$openCount}/{$maxOpen})");
                $skipped++;
                continue;
            }

            // Gate check — SAME sakht logic jo SignalGenerator use karta hai
            $v = $filter->evaluate($sig->pattern_signature ?? null, $mode);
            $gateOk = $v['allow']
                && !in_array($v['reason'], ['building_sample', 'unregistered_pattern', 'no_pattern'], true);

            if (!$gateOk) {
                $this->line("#{$sig->id} ({$sig->pattern_signature}) skip: gate -> " . $v['reason']);
                $skipped++;
                continue;
            }

            // Gate pass -> trade pe bhejo (signal ke apne entry/SL/TP pe)
            try {
                $res = $generator->approveAndExecute($sig->id);
                if (empty($res['error'])) {
                    $this->info("#{$sig->id} ({$sig->pattern_signature}) -> TRADE BHEJA · " . ($res['order_uuid'] ?? ''));
                    $sent++;
                } else {
                    $this->line("#{$sig->id} skip: approveAndExecute -> " . $res['error']);
                    $skipped++;
                }
            } catch (\Throwable $e) {
                $this->error("#{$sig->id} FAIL: " . $e->getMessage());
                \Log::warning('Auto-trade-ml fail #' . $sig->id . ': ' . $e->getMessage());
                $skipped++;
            }
        }

        $this->info("Done · bheje: {$sent} · skip: {$skipped}");
        return 0;
    }
}
