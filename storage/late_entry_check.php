<?php
// === LATE ENTRY CHECK ===
// Signal banne ke 5/10 min baad price entry se behtar tha kya?
// Behtar = BUY mein neeche (sasta), SELL mein upar. Kuch save nahi.

$resolved = DB::table('aurum_signals')
    ->whereNotNull('pattern_signature')
    ->where('outcome', '!=', 'pending')
    ->get();

function priceAt($sym, $time) {
    $row = DB::table('aurum_mt5_ticks')->where('symbol',$sym)
        ->where('tick_time','>=',$time)->orderBy('tick_time')->first();
    return $row ? ($row->bid + $row->ask)/2 : null;
}

$total=0;
$better5=0; $better10=0;       // der karne se behtar entry milti
$worse5=0; $worse10=0;         // der karne se mehnga
$sumGain5=0; $sumGain10=0;     // average behtari (entry-distance units)

// per-group
$groupStat = [];

foreach ($resolved as $s) {
    $sym = $s->symbol ?? 'XAUUSDc';
    $entry = (float)$s->entry_price;
    $isBuy = $s->direction === 'BUY';
    $t5  = date('Y-m-d H:i:s', strtotime($s->signal_time) + 5*60);
    $t10 = date('Y-m-d H:i:s', strtotime($s->signal_time) + 10*60);
    $p5  = priceAt($sym, $t5);
    $p10 = priceAt($sym, $t10);
    if ($p5 === null || $p10 === null) continue;
    $total++;

    // "behtari" = entry se kitna behtar (BUY: entry-p5 ; SELL: p5-entry)
    $gain5  = $isBuy ? ($entry - $p5)  : ($p5 - $entry);
    $gain10 = $isBuy ? ($entry - $p10) : ($p10 - $entry);

    if ($gain5  > 0) $better5++;  else $worse5++;
    if ($gain10 > 0) $better10++; else $worse10++;
    $sumGain5  += $gain5;
    $sumGain10 += $gain10;

    $g = $s->pattern_signature;
    if (!isset($groupStat[$g])) $groupStat[$g] = ['n'=>0,'better10'=>0];
    $groupStat[$g]['n']++;
    if ($gain10 > 0) $groupStat[$g]['better10']++;
}

echo '=== LATE ENTRY CHECK ==='.PHP_EOL;
echo 'Signals checked: '.$total.PHP_EOL.PHP_EOL;

echo '5 MIN baad:'.PHP_EOL;
echo '  Der karna BEHTAR hota: '.$better5.'/'.$total.' ('.($total?round($better5/$total*100,1):0).'%)'.PHP_EOL;
echo '  Der karna MEHNGA hota: '.$worse5.'/'.$total.PHP_EOL;
echo '  Avg behtari: '.($total?round($sumGain5/$total,2):0).' (entry-distance units)'.PHP_EOL.PHP_EOL;

echo '10 MIN baad:'.PHP_EOL;
echo '  Der karna BEHTAR hota: '.$better10.'/'.$total.' ('.($total?round($better10/$total*100,1):0).'%)'.PHP_EOL;
echo '  Der karna MEHNGA hota: '.$worse10.'/'.$total.PHP_EOL;
echo '  Avg behtari: '.($total?round($sumGain10/$total,2):0).PHP_EOL.PHP_EOL;

echo 'PER-GROUP (10 min — der karna behtar %):'.PHP_EOL;
foreach ($groupStat as $g => $st) {
    echo '  '.str_pad($g,46).' '.$st['better10'].'/'.$st['n'].' ('.($st['n']?round($st['better10']/$st['n']*100):0).'%)'.PHP_EOL;
}
echo PHP_EOL.'NOTE: "behtar" = us waqt entry lete to BUY mein sasta / SELL mein behtar bhav milta.'.PHP_EOL;