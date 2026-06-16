<?php
$app = require __DIR__ . "/../bootstrap/app.php";
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

foreach (["M1", "M5", "M15", "H1"] as $tf) {
    $minutes = ["M1" => 1, "M5" => 5, "M15" => 15, "H1" => 60][$tf];
    $candle = DB::table("aurum_mt5_candles")->where("timeframe", $tf)->orderBy("candle_time", "desc")->skip(1)->take(1)->first();
    if (!$candle) { echo "$tf: NO DATA\n"; continue; }
    $start = $candle->candle_time;
    $end = date("Y-m-d H:i:s", strtotime($start) + ($minutes * 60) - 1);
    $ticks = DB::table("aurum_mt5_ticks")->where("tick_time", ">=", $start)->where("tick_time", "<=", $end)->orderBy("tick_time")->get();
    if ($ticks->isEmpty()) { echo "$tf: no ticks for $start\n"; continue; }
    $mids = $ticks->map(fn($t) => ($t->bid + $t->ask) / 2);
    $expO = round($mids->first(), 5);
    $expH = round($mids->max(), 5);
    $expL = round($mids->min(), 5);
    $expC = round($mids->last(), 5);
    echo "\n=== $tf at $start ({$ticks->count()} ticks) ===\n";
    echo (abs($expO - $candle->open) < 0.001 ? "[OK]" : "[X]") . " O: stored {$candle->open} / expected $expO\n";
    echo (abs($expH - $candle->high) < 0.001 ? "[OK]" : "[X]") . " H: stored {$candle->high} / expected $expH\n";
    echo (abs($expL - $candle->low) < 0.001 ? "[OK]" : "[X]") . " L: stored {$candle->low} / expected $expL\n";
    echo (abs($expC - $candle->close) < 0.001 ? "[OK]" : "[X]") . " C: stored {$candle->close} / expected $expC\n";
}
