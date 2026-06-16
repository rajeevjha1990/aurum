<?php
// === BACKTEST: strong skip + suggested SL + kharab groups REVERSE test ===
// 0.01 lot, USC: pnl = price_diff * 0.01 * 100. Kuch save nahi.

$STRONG = [
    'buy_high-mid_med-vol_bullish_moderate',
    'sell_high-mid_med-vol_bearish_weak',
];
$WEAK = [
    'buy_high-mid_med-vol_bullish_weak',
    'sell_low-mid_med-vol_bearish_moderate',
    'buy_low-mid_med-vol_bullish_moderate',
];

$WIN = ['win','tp_hit','expired_in_profit'];
function usc($d) { return $d * 0.01 * 100; }

$resolved = DB::table('aurum_signals')
    ->whereNotNull('pattern_signature')
    ->whereNotNull('mfe_dollars')
    ->get();

$groupSl = [];
foreach ($resolved->groupBy('pattern_signature') as $sig => $rows) {
    $avgMfe = $rows->avg('mfe_dollars');
    $avgMae = $rows->avg('mae_dollars');
    $slLow  = $avgMae * 1.1;
    $slHigh = max($avgMae * 1.3, $avgMfe * 0.8);
    $groupSl[$sig] = ($slLow + $slHigh) / 2;
}

// helper: ek setup pe outcome — tick data se
function simulate($s, $entry, $isBuy, $slPrice, $tpPrice) {
    $start = $s->signal_time; $end = $s->outcome_at ?? now(); $sym = $s->symbol ?? 'XAUUSDc';
    $tpQ = DB::table('aurum_mt5_ticks')->where('symbol',$sym)->whereBetween('tick_time',[$start,$end]);
    if ($isBuy) { $tpQ->whereRaw('(bid+ask)/2 >= ?',[$tpPrice]); } else { $tpQ->whereRaw('(bid+ask)/2 <= ?',[$tpPrice]); }
    $tpAt = optional($tpQ->orderBy('tick_time')->first(['tick_time']))->tick_time;
    $slQ = DB::table('aurum_mt5_ticks')->where('symbol',$sym)->whereBetween('tick_time',[$start,$end]);
    if ($isBuy) { $slQ->whereRaw('(bid+ask)/2 <= ?',[$slPrice]); } else { $slQ->whereRaw('(bid+ask)/2 >= ?',[$slPrice]); }
    $slAt = optional($slQ->orderBy('tick_time')->first(['tick_time']))->tick_time;
    if ($tpAt && $slAt) { return strtotime($tpAt) <= strtotime($slAt); }
    if ($tpAt) return true;
    if ($slAt) return false;
    $lt = DB::table('aurum_mt5_ticks')->where('symbol',$sym)->where('tick_time','<=',$end)->orderBy('tick_time','desc')->first();
    $lp = $lt ? ($lt->bid+$lt->ask)/2 : $entry;
    $diff = $isBuy ? ($lp-$entry) : ($entry-$lp);
    return $diff > 0;
}

// ---- PART 1: baseline ----
$allWin=0; $allProfit=0; $allCount=0;
foreach ($resolved as $s) { $allCount++; if (in_array($s->outcome,$WIN)) $allWin++; $allProfit += (float)($s->actual_pnl_usc ?? 0); }

// ---- PART 2: sirf 2 strong (baki skip) ----
$sWin=0; $sProfit=0; $sCount=0;
foreach ($resolved as $s) {
    if (!in_array($s->pattern_signature,$STRONG)) continue;
    $sCount++; if (in_array($s->outcome,$WIN)) $sWin++;
    $sProfit += (float)($s->actual_pnl_usc ?? 0);
}

// ---- PART 4: 3 KHARAB groups ULTA (BUY<->SELL), purana SL/TP distance ----
$rWin=0; $rProfit=0; $rCount=0;
$rWinSug=0; $rProfitSug=0;
foreach ($resolved as $s) {
    if (!in_array($s->pattern_signature,$WEAK)) continue;
    $rCount++;
    $entry = (float)$s->entry_price;
    $origBuy = $s->direction === 'BUY';
    $revBuy  = !$origBuy; // ulta direction
    $slD = abs((float)$s->sl_price - $entry);
    $tpD = abs((float)$s->tp_price - $entry);

    // ulta trade — purana SL/TP distance
    if ($revBuy) { $rSl=$entry-$slD; $rTp=$entry+$tpD; }
    else         { $rSl=$entry+$slD; $rTp=$entry-$tpD; }
    $w = simulate($s,$entry,$revBuy,$rSl,$rTp);
    if ($w) $rWin++;
    $rProfit += $w ? usc($tpD) : -usc($slD);

    // ulta + suggested SL
    $sugSlD = $groupSl[$s->pattern_signature] ?? $slD;
    if ($revBuy) { $rSl2=$entry-$sugSlD; $rTp2=$entry+$tpD; }
    else         { $rSl2=$entry+$sugSlD; $rTp2=$entry-$tpD; }
    $w2 = simulate($s,$entry,$revBuy,$rSl2,$rTp2);
    if ($w2) $rWinSug++;
    $rProfitSug += $w2 ? usc($tpD) : -usc($sugSlD);
}

echo '=== BACKTEST ==='.PHP_EOL.PHP_EOL;
echo '[1] SAARE 44 (baseline): '.$allWin.'/'.$allCount.' ('.round($allWin/$allCount*100,1).'%)  Profit: '.round($allProfit,1).' USC'.PHP_EOL.PHP_EOL;
echo '[2] SIRF 2 STRONG (13 skip): '.$sWin.'/'.$sCount.' ('.round($sWin/$sCount*100,1).'%)  Profit: '.round($sProfit,1).' USC'.PHP_EOL.PHP_EOL;
echo '[4] 3 KHARAB GROUPS — ULTA (BUY<->SELL)'.PHP_EOL;
echo '    Signals: '.$rCount.PHP_EOL;
echo '    Ulta, purana SL/TP : '.$rWin.'/'.$rCount.' ('.($rCount?round($rWin/$rCount*100,1):0).'%)  Profit: '.round($rProfit,1).' USC'.PHP_EOL;
echo '    Ulta + suggested SL: '.$rWinSug.'/'.$rCount.' ('.($rCount?round($rWinSug/$rCount*100,1):0).'%)  Profit: '.round($rProfitSug,1).' USC'.PHP_EOL;
echo PHP_EOL.'NOTE: spread (~28 pip) is test mein nahi — asli mein har ulta-trade thoda aur neeche.'.PHP_EOL;