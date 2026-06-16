<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Carbon\Carbon;

/**
 * Wait-for-Confirm watcher.
 * Har 'watching' signal_watch row ka price check kare.
 * Confirm_price hit → MT5 order queue mein dale, watch_status='executed'.
 * 90 min ho gaye signal_time se → watch_status='missed' (no trade).
 *
 * Cron har 1 minute chalta hai, command andar 4 cycles (15s gap).
 */
class SignalWatcher extends Command
{
    protected $signature = 'aurum:signal-watcher';
    protected $description = 'Watch-for-Confirm: price ko monitor kare aur confirm_zone hit hone par trade lage';

    public function handle(): int
    {
        $cycles = 4;
        $gapSec = 15;
        for ($i = 0; $i < $cycles; $i++) {
            $this->processCycle($i + 1);
            if ($i < $cycles - 1) {
                sleep($gapSec);
            }
        }
        return self::SUCCESS;
    }

    private function processCycle(int $cycleNum): void
    {
        $now = Carbon::now();
        $this->line("[cycle {$cycleNum}] " . $now->format('H:i:s'));

        $rows = DB::table('aurum_signal_watch')
            ->where('watch_status', 'watching')
            ->get();

        if ($rows->isEmpty()) {
            $this->line("  koi watching signal nahi");
            return;
        }

        foreach ($rows as $watch) {
            $signal = DB::table('aurum_signals')->find($watch->signal_id);
            if (!$signal) {
                $this->line("  watch#{$watch->id}: signal {$watch->signal_id} not found, cancelling");
                DB::table('aurum_signal_watch')
                    ->where('id', $watch->id)
                    ->update(['watch_status' => 'cancelled', 'updated_at' => $now]);
                continue;
            }

            // 90-min cutoff: signal_time se
            $signalTime = Carbon::parse($signal->signal_time);
            $ageMin = $signalTime->diffInMinutes($now);
            if ($ageMin >= 90) {
                DB::table('aurum_signal_watch')
                    ->where('id', $watch->id)
                    ->update([
                        'watch_status' => 'missed',
                        'missed_at'    => $now,
                        'updated_at'   => $now,
                    ]);
                $this->line("  watch#{$watch->id} signal {$signal->signal_id}: 90-min expired -> missed");
                continue;
            }

            // Latest tick
            $tick = DB::table('aurum_mt5_ticks')
                ->where('symbol', $signal->symbol)
                ->orderByDesc('tick_time')
                ->first();

            if (!$tick) {
                $this->line("  watch#{$watch->id}: koi tick nahi {$signal->symbol}");
                continue;
            }

            // Stale tick guard — 60 sec se purana toh skip
            $tickAge = Carbon::parse($tick->tick_time)->diffInSeconds($now);
            if ($tickAge > 60) {
                $this->line("  watch#{$watch->id}: tick {$tickAge}s purana, skip");
                continue;
            }

            $bid = (float) $tick->bid;
            $ask = (float) $tick->ask;
            $confirmPrice = (float) $watch->confirm_price;

            $triggered = false;
            $entryPrice = null;
            if ($signal->direction === 'BUY') {
                if ($ask >= $confirmPrice) {
                    $triggered = true;
                    $entryPrice = $ask;
                }
            } else { // SELL
                if ($bid <= $confirmPrice) {
                    $triggered = true;
                    $entryPrice = $bid;
                }
            }

            if (!$triggered) {
                $diff = $signal->direction === 'BUY'
                    ? round($confirmPrice - $ask, 5)
                    : round($bid - $confirmPrice, 5);
                $this->line("  watch#{$watch->id} {$signal->direction} {$signal->signal_id}: wait ({$diff} dur)");
                continue;
            }

            // Trade lago — MT5 queue mein order daal
            $orderUuid = 'WCH' . strtoupper(Str::random(10));
            $lotRow = DB::table('aurum_settings')->where('key', 'signal_lot_size')->first();
            $lotSize = $lotRow ? (float) $lotRow->value : 0.01;

            $queueId = DB::table('aurum_mt5_orders_queue')->insertGetId([
                'order_uuid'   => $orderUuid,
                'action'       => $signal->direction === 'BUY' ? 'OPEN_BUY' : 'OPEN_SELL',
                'symbol'       => $signal->symbol,
                'lot_size'     => $lotSize,
                'sl_price'     => $watch->trade_sl_price,
                'tp_price'     => $watch->exit_price,
                'magic_number' => 20260515,
                'comment'      => 'Watch-' . $signal->signal_id,
                'status'       => 'pending',
                'created_at'   => $now,
                'updated_at'   => $now,
            ]);

            DB::table('aurum_signal_watch')
                ->where('id', $watch->id)
                ->update([
                    'watch_status'    => 'executed',
                    'linked_queue_id' => $queueId,
                    'executed_at'     => $now,
                    'updated_at'      => $now,
                ]);

            $this->line("  watch#{$watch->id} {$signal->direction} {$signal->signal_id}: TRIGGERED @ {$entryPrice} -> queue#{$queueId} (TP {$watch->exit_price} / SL {$watch->trade_sl_price})");
        }
    }
}
