<?php

// Gate-pass signals ka net price capture
// Chalao:  php artisan tinker storage/gate_capture.php
// (ya:     php storage/gate_capture.php  -- agar standalone bootstrap ho)

use Illuminate\Support\Facades\DB;
use App\Services\Trading\PatternFilter;

$mode = (string) (DB::table('aurum_settings')->where('key', 'pattern_filter_mode')->value('value') ?? 'banned_only');
$filter = new PatternFilter();

$rows = DB::table('aurum_signals')
    ->where('outcome', '!=', 'pending')
    ->whereNotNull('actual_pnl_usc')
    ->get(['pattern_signature', 'actual_pnl_usc', 'setup_type']);

$blocked = ['building_sample', 'unregistered_pattern', 'no_pattern'];

$net = 0; $n = 0; $wins = 0;
$mlNet = 0; $mlN = 0;

foreach ($rows as $s) {
    $v = $filter->evaluate($s->pattern_signature, $mode);
    $gateOk = $v['allow'] && !in_array($v['reason'], $blocked, true);
    if (!$gateOk) {
        continue;
    }
    $net += $s->actual_pnl_usc;
    $n++;
    if ($s->actual_pnl_usc > 0) {
        $wins++;
    }
    if ($s->setup_type === 'ml_fresh') {
        $mlNet += $s->actual_pnl_usc;
        $mlN++;
    }
}

echo "=== GATE-PASS net capture ===" . PHP_EOL;
echo "gate-pass signals : " . $n . PHP_EOL;
echo "wins              : " . $wins . PHP_EOL;
echo "win rate          : " . ($n > 0 ? round($wins / $n * 100, 1) : 0) . "%" . PHP_EOL;
echo "net capture       : " . $net . " USC" . PHP_EOL;
echo "--- ML only ---" . PHP_EOL;
echo "ml gate-pass      : " . $mlN . PHP_EOL;
echo "ml net capture    : " . $mlNet . " USC" . PHP_EOL;
