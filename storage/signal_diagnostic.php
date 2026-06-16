<?php
// === SIGNAL DIAGNOSTIC — WIN vs LOSS snapshot compare ===
// Har signal ka market_context (snapshot) dekho. Win vs Loss ka average.
// Jahan saaf farak — wahi "point" jisse kharab signal banta hai. Kuch save nahi.

$WIN  = ['tp_hit','expired_in_profit','win'];
$LOSS = ['sl_hit','expired_in_loss','loss'];

$signals = DB::table('aurum_signals')
    ->where('outcome','!=','pending')
    ->whereNotNull('outcome')
    ->whereNotNull('market_context')
    ->get();

$winStats  = ['n'=>0,'conf'=>0,'dirScore'=>0,'tfAlign'=>0,'atr'=>0,'rsiM15'=>0,'buy'=>0];
$lossStats = ['n'=>0,'conf'=>0,'dirScore'=>0,'tfAlign'=>0,'atr'=>0,'rsiM15'=>0,'buy'=>0];

foreach ($signals as $s) {
    $ctx = json_decode($s->market_context, true);
    if (!$ctx) continue;

    $da = $ctx['direction_analysis'] ?? null;
    if (!$da) continue;

    // confidence — signal row se (decimal -> %)
    $conf = (float)$s->confidence * 100;
    $dirScore = $da['score'] ?? 0;
    $bull = $da['bullish_count'] ?? 0;
    $bear = $da['bearish_count'] ?? 0;
    $total = $da['total_available'] ?? 0;
    // tf align = jeetne wali disha ki count
    $tfAlign = max($bull, $bear);

    // M15 RSI + ATR
    $rsiM15 = $da['timeframes']['M15']['rsi_14'] ?? 50;
    $atr = $ctx['targets_analysis']['atr'] ?? ($da['timeframes']['M15']['atr_14'] ?? 0);

    $isBuy = $s->direction === 'BUY';
    $bucket = in_array($s->outcome, $WIN) ? 'win' : (in_array($s->outcome, $LOSS) ? 'loss' : null);
    if (!$bucket) continue;

    $ref = $bucket === 'win' ? 'winStats' : 'lossStats';
    ${$ref}['n']++;
    ${$ref}['conf']     += $conf;
    ${$ref}['dirScore'] += $dirScore;
    ${$ref}['tfAlign']  += $tfAlign;
    ${$ref}['atr']      += $atr;
    ${$ref}['rsiM15']   += $rsiM15;
    ${$ref}['buy']      += $isBuy ? 1 : 0;
}

function avg($stats, $key) {
    return $stats['n'] > 0 ? round($stats[$key] / $stats['n'], 2) : 0;
}

echo '=== SIGNAL DIAGNOSTIC — WIN vs LOSS ==='.PHP_EOL.PHP_EOL;
echo 'Win signals: '.$winStats['n'].' | Loss signals: '.$lossStats['n'].PHP_EOL.PHP_EOL;

echo str_pad('METRIC', 22).str_pad('WIN avg', 14).str_pad('LOSS avg', 14).'FARAK'.PHP_EOL;
echo str_repeat('-', 60).PHP_EOL;

$metrics = [
    'conf'     => 'Confidence %',
    'dirScore' => 'Direction score',
    'tfAlign'  => 'Timeframes aligned',
    'atr'      => 'ATR (volatility)',
    'rsiM15'   => 'M15 RSI',
];
foreach ($metrics as $k => $label) {
    $w = avg($winStats, $k);
    $l = avg($lossStats, $k);
    $diff = round($w - $l, 2);
    echo str_pad($label, 22).str_pad((string)$w, 14).str_pad((string)$l, 14).($diff > 0 ? '+' : '').$diff.PHP_EOL;
}

// BUY/SELL split
$wBuyPct = $winStats['n'] ? round($winStats['buy']/$winStats['n']*100) : 0;
$lBuyPct = $lossStats['n'] ? round($lossStats['buy']/$lossStats['n']*100) : 0;
echo str_pad('BUY %', 22).str_pad($wBuyPct.'%', 14).str_pad($lBuyPct.'%', 14).PHP_EOL;

echo PHP_EOL.'PADHNE KA TAREEKA:'.PHP_EOL;
echo '- Jis metric mein WIN aur LOSS ka farak BADA hai — wahi "point" hai.'.PHP_EOL;
echo '- Misaal: agar LOSS ka confidence avg kaafi kam — to kam-confidence'.PHP_EOL;
echo '  signals kharab hain -> threshold badhana chahiye.'.PHP_EOL;
echo '- Farak chhota (1-2) -> woh shor, 50+ data chahiye pakka karne ko.'.PHP_EOL;