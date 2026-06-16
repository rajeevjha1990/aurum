<?php
// === PICHLE SIGNAL KA ASAR — TEST ===
// Kya pichle signal ka group, agle signal ke outcome ko affect karta hai?
// Kuch save nahi — sirf data padhta hai.

$STRONG = [
    'buy_high-mid_med-vol_bullish_moderate',
    'sell_high-mid_med-vol_bearish_weak',
];
$WIN = ['tp_hit','expired_in_profit','win'];

// Time-order mein saare resolved signals
$signals = DB::table('aurum_signals')
    ->whereNotNull('pattern_signature')
    ->where('outcome','!=','pending')
    ->whereNotNull('outcome')
    ->orderBy('signal_time')
    ->get();

function grp($sig, $STRONG) {
    return in_array($sig->pattern_signature, $STRONG) ? 'strong' : 'kharab';
}

// 4 case: prev->curr
$cases = [
    'strong->strong' => ['n'=>0,'win'=>0],
    'strong->kharab' => ['n'=>0,'win'=>0],
    'kharab->strong' => ['n'=>0,'win'=>0],
    'kharab->kharab' => ['n'=>0,'win'=>0],
];

$prev = null;
foreach ($signals as $s) {
    if ($prev !== null) {
        $key = grp($prev,$STRONG).'->'.grp($s,$STRONG);
        $cases[$key]['n']++;
        if (in_array($s->outcome,$WIN)) $cases[$key]['win']++;
    }
    $prev = $s;
}

echo '=== TEST 1: 4-CASE BREAKDOWN (prev -> current) ==='.PHP_EOL;
echo '(current signal ka win rate, pichle ke group ke hisaab se)'.PHP_EOL.PHP_EOL;
foreach ($cases as $k => $c) {
    $pct = $c['n'] ? round($c['win']/$c['n']*100,1) : 0;
    echo '  '.str_pad($k,18).' '.$c['win'].'/'.$c['n'].'  ('.$pct.'%)'.PHP_EOL;
}

echo PHP_EOL.'=== TEST 2: ASLI TEST — current ka group FIX karke ==='.PHP_EOL;
echo '(agar pichle ka asar hai to ye dono alag honge)'.PHP_EOL.PHP_EOL;

// Sirf STRONG current signals — unmein pichla strong vs kharab
$sc = ['prevStrong'=>['n'=>0,'win'=>0], 'prevKharab'=>['n'=>0,'win'=>0]];
// Sirf KHARAB current signals — unmein pichla strong vs kharab
$kc = ['prevStrong'=>['n'=>0,'win'=>0], 'prevKharab'=>['n'=>0,'win'=>0]];

$prev = null;
foreach ($signals as $s) {
    if ($prev !== null) {
        $curr = grp($s,$STRONG);
        $pv   = grp($prev,$STRONG);
        $isWin = in_array($s->outcome,$WIN);
        if ($curr === 'strong') {
            $bucket = $pv === 'strong' ? 'prevStrong' : 'prevKharab';
            $sc[$bucket]['n']++;
            if ($isWin) $sc[$bucket]['win']++;
        } else {
            $bucket = $pv === 'strong' ? 'prevStrong' : 'prevKharab';
            $kc[$bucket]['n']++;
            if ($isWin) $kc[$bucket]['win']++;
        }
    }
    $prev = $s;
}

echo 'STRONG group ke signals (current fix = strong):'.PHP_EOL;
foreach ($sc as $k=>$c) {
    $pct = $c['n']?round($c['win']/$c['n']*100,1):0;
    echo '  pichla '.str_pad($k==='prevStrong'?'strong':'kharab',8).' -> win '.$c['win'].'/'.$c['n'].' ('.$pct.'%)'.PHP_EOL;
}
echo PHP_EOL.'KHARAB group ke signals (current fix = kharab):'.PHP_EOL;
foreach ($kc as $k=>$c) {
    $pct = $c['n']?round($c['win']/$c['n']*100,1):0;
    echo '  pichla '.str_pad($k==='prevStrong'?'strong':'kharab',8).' -> win '.$c['win'].'/'.$c['n'].' ('.$pct.'%)'.PHP_EOL;
}

echo PHP_EOL.'NOTE: Test 2 mein agar "pichla strong" aur "pichla kharab" lagbhag';
echo PHP_EOL.'barabar hain -> pichle ka koi asar nahi (observation galat).';
echo PHP_EOL.'Agar saaf farak -> pichle ka asar hai. Sample chhota -> ishaara, pakka nahi.'.PHP_EOL;