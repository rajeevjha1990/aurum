<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use App\Services\Trading\SignalPatternTracker;

class EvaluateSignals extends Command
{
    protected $signature = 'aurum:evaluate-signals';
    protected $description = 'Resolve signal outcomes and reconcile signal status (lifecycle cron)';

    public function handle()
    {
        $now = now();
        $this->info('=== Evaluate Signals · ' . $now->format('Y-m-d H:i:s') . ' ===');

        // Step 0 · Legacy signals ka NULL entry_valid_until backfill (idempotent)
        $fixedWindows = DB::table('aurum_signals')
            ->whereNull('entry_valid_until')
            ->update([
                'entry_valid_until' => DB::raw('DATE_ADD(signal_time, INTERVAL 10 MINUTE)'),
                'updated_at' => $now,
            ]);
        if ($fixedWindows > 0) {
            $this->line("Backfilled entry_valid_until on {$fixedWindows} legacy signal(s)");
        }

        // Step 1 · Outcome resolution (existing tested logic reuse)
        $tracker = new SignalPatternTracker();
        $resolved = $tracker->processExpiredSignals();
        $this->line("Outcomes resolved this run: {$resolved}");

        // Step 2 · status ko outcome + time se reconcile karo
        // status enum: pending / executed / rejected / expired
        $executed = DB::table('aurum_signals')
            ->where('status', 'pending')
            ->whereIn('outcome', ['tp_hit', 'sl_hit', 'win', 'loss'])
            ->update(['status' => 'executed', 'updated_at' => $now]);

        $expired = DB::table('aurum_signals')
            ->where('status', 'pending')
            ->whereIn('outcome', ['expired', 'expired_in_profit', 'expired_in_loss', 'breakeven'])
            ->update(['status' => 'expired', 'updated_at' => $now]);

        $rejected = DB::table('aurum_signals')
            ->where('status', 'pending')
            ->where('outcome', 'cancelled')
            ->update(['status' => 'rejected', 'updated_at' => $now]);

        // Safety net · expiry nikal chuki par outcome abhi pending
        $staleExpired = DB::table('aurum_signals')
            ->where('status', 'pending')
            ->where('outcome', 'pending')
            ->whereNotNull('expires_at')
            ->where('expires_at', '<', $now)
            ->update(['status' => 'expired', 'updated_at' => $now]);
// Dead entry window · entry valid_until beet gaya, koi trade nahi khula
        // Dead entry window · DISABLED — abhi EA nahi hai, signals kabhi
        // linked_trade_id nahi pate. Yeh block har signal ko entry-window
        // beetne par galti se 'expired' kar deta tha jabki 90-min window baki hota.
        // Signal ka outcome sirf processExpiredSignals resolve karega (TP/SL ya expires_at).
        $deadEntry = 0;

        $this->info("Status reconciled · executed: {$executed} · expired: " . ($expired + $staleExpired + $deadEntry) . " · rejected: {$rejected}");

        // Step 3 · Snapshot
        $counts = DB::table('aurum_signals')
            ->select('status', DB::raw('count(*) as n'))
            ->groupBy('status')
            ->pluck('n', 'status');
        $this->line('Status distribution: ' . $counts->map(fn($n, $s) => "{$s}={$n}")->implode(' · '));

        return Command::SUCCESS;
    }
}

