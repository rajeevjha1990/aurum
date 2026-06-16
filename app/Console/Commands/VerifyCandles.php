<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class VerifyCandles extends Command
{
    protected $signature = 'aurum:verify-candles';
    protected $description = 'Verify candle accuracy against ticks';

    public function handle()
    {
        foreach (['M1', 'M5', 'M15', 'H1'] as $tf) {
            $minutes = ['M1' => 1, 'M5' => 5, 'M15' => 15, 'H1' => 60][$tf];
            
            $candle = DB::table('aurum_mt5_candles')
                ->where('timeframe', $tf)
                ->orderBy('candle_time', 'desc')
                ->skip(1)->take(1)->first();
            
            if (!$candle) {
                $this->line("$tf: NO DATA");
                continue;
            }
            
            $start = $candle->candle_time;
            $end = date('Y-m-d H:i:s', strtotime($start) + ($minutes * 60) - 1);
            
            $ticks = DB::table('aurum_mt5_ticks')
                ->where('tick_time', '>=', $start)
                ->where('tick_time', '<=', $end)
                ->orderBy('tick_time')
                ->get();
            
            if ($ticks->isEmpty()) {
                $this->line("$tf: no ticks for $start");
                continue;
            }
            
            $mids = $ticks->map(fn($t) => ($t->bid + $t->ask) / 2);
            $expO = round($mids->first(), 5);
            $expH = round($mids->max(), 5);
            $expL = round($mids->min(), 5);
            $expC = round($mids->last(), 5);
            
            $this->info("\n=== $tf at $start ({$ticks->count()} ticks) ===");
            $this->line((abs($expO - $candle->open) < 0.001 ? '[OK]' : '[X]') . " O: stored {$candle->open} / expected $expO");
            $this->line((abs($expH - $candle->high) < 0.001 ? '[OK]' : '[X]') . " H: stored {$candle->high} / expected $expH");
            $this->line((abs($expL - $candle->low) < 0.001 ? '[OK]' : '[X]') . " L: stored {$candle->low} / expected $expL");
            $this->line((abs($expC - $candle->close) < 0.001 ? '[OK]' : '[X]') . " C: stored {$candle->close} / expected $expC");
        }
    }
}
