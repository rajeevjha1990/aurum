<?php
// === MAE/2 NAYA ENTRY BACKTEST ===
// Naya entry = purana entry -/+ (avg MAE / 2). Naye entry se naya SL/TP, R:R 1:2.
// Entry trigger tabhi jab price naye entry tak aaye. Kuch save nahi.

$resolved = DB::table('aurum_signals')
    ->whereNotNull('pattern_signature')
    ->whereNotNull('mae_dollars')
    ->where('outcome','!=','pending')
    ->get();

$WIN = ['win','tp_hit','expired_in_profit'];
function usc($d){ return $d * 0.01 * 100; }

// group avg MAE
$groupMae = [];
foreach ($resolved->groupBy('pattern_signature') as $sig=>$rows) {
    $groupMae[$sig] = $rows->avg('mae_dollars');
}

$total=0; $triggered=0; $missed=0;
$winNew=0; $profitNew=0;
$winOld=0; $profitOld=0;

foreach ($resolved as $s) {
    $total++;
    $sym = $s->symbol ?? 'XAUUSDc';
    $isBuy = $s->direction === 'BUY';
    $oldEntry = (float)$s->entry_price;

    // purana result
    if (in_array($s->outcome,$WIN)) $winOld++;
    $profitOld += (float)($s->actual_pnl_usc ?? 0);

    // naya entry = MAE/2 peeche
    $maeHalf = ($groupMae[$s->pattern_signature] ?? 0) / 2;
    $newEntry = $isBuy ? ($oldEntry - $maeHalf) : ($oldEntry + $maeHalf);

    $start = $s->signal_time; $end = $s->outcome_at ?? now();

    // entry trigger? — price naye entry tak aaya
    $eq = DB::table('aurum_mt5_ticks')->where('symbol',$sym)->whereBetween('tick_time',[$start,$end]);
    if ($isBuy) { $eq->whereRaw('(bid+ask)/2 <= ?',[$newEntry]); }
    else        { $eq->whereRaw('(bid+ask)/2 >= ?',[$newEntry]); }
    $entryAt = optional($eq->orderBy('tick_time')->first(['tick_time']))->tick_time;

    if (!$entryAt) { $missed++; continue; }  // entry trigger hi nahi hua
    $triggered++;

    // naye entry se naya SL/TP — SL distance = group avg MAE, TP = SL x 2
    $slD = $groupMae[$s->pattern_signature] ?? 0;
    $tpD = $slD * 2;
    if ($isBuy) { $newSl=$newEntry-$slD; $newTp=$newEntry+$tpD; }
    else        { $newSl=$newEntry+$slD; $newTp=$newEntry-$tpD; }

    // entry ke baad ka window
    $tq = DB::table('aurum_mt5_ticks')->where('symbol',$sym)->whereBetween('tick_time',[$entryAt,$end]);
    if ($isBuy) { $tq->whereRaw('(bid+ask)/2 >= ?',[$newTp]); } else { $tq->whereRaw('(bid+ask)/2 <= ?',[$newTp]); }
    $tpAt = optional($tq->orderBy('tick_time')->first(['tick_time']))->tick_time;

    $sq = DB::table('aurum_mt5_ticks')->where('symbol',$sym)->whereBetween('tick_time',[$entryAt,$end]);
    if ($isBuy) { $sq->whereRaw('(bid+ask)/2 <= ?',[$newSl]); } else { $sq->whereRaw('(bid+ask)/2 >= ?',[$newSl]); }
    $slAt = optional($sq->orderBy('tick_time')->first(['tick_time']))->tick_time;

    if ($tpAt && $slAt) { $w = strtotime($tpAt) <= strtotime($slAt); }
    elseif ($tpAt) { $w = true; }
    elseif ($slAt) { $w = false; }
    else {
        $lt = DB::table('aurum_mt5_ticks')->where('symbol',$sym)->where('tick_time','<=',$end)->orderBy('tick_time','desc')->first();
        $lp = $lt ? ($lt->bid+$lt->ask)/2 : $newEntry;
        $diff = $isBuy ? ($lp-$newEntry) : ($newEntry-$lp);
        $w = $diff > 0;
    }
    if ($w) $winNew++;
    $profitNew += $w ? usc($tpD) : -usc($slD);
}

echo '=== MAE/2 NAYA ENTRY BACKTEST ==='.PHP_EOL;
echo 'Total signals: '.$total.PHP_EOL.PHP_EOL;
echo 'ENTRY TRIGGER:'.PHP_EOL;
echo '  Trigger hua (trade chali): '.$triggered.PHP_EOL;
echo '  MISS (price naye entry tak aaya hi nahi): '.$missed.'  ('.($total?round($missed/$total*100,1):0).'%)'.PHP_EOL.PHP_EOL;
echo 'PURANA (saare 45, jaise hai):'.PHP_EOL;
echo '  Win: '.$winOld.'/'.$total.' ('.round($winOld/$total*100,1).'%)  Profit: '.round($profitOld,1).' USC'.PHP_EOL.PHP_EOL;
echo 'NAYA (MAE/2 entry, sirf trigger wale '.$triggered.'):'.PHP_EOL;
echo '  Win: '.$winNew.'/'.$triggered.' ('.($triggered?round($winNew/$triggered*100,1):0).'%)  Profit: '.round($profitNew,1).' USC'.PHP_EOL.PHP_EOL;
echo 'Farak (profit): '.round($profitNew-$profitOld,1).' USC'.PHP_EOL;
echo 'NOTE: miss hue '.$missed.' signals — un mein jo jeetne wale the woh bhi haath se nikal gaye.'.PHP_EOL;