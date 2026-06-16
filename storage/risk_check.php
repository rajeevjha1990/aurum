<?php
// === 2 strong groups: profit ke saath RISK bhi ===
// Risk = sab signals ka SL-loss jod ke (agar sab haar jaate)

$STRONG = [
    'buy_high-mid_med-vol_bullish_moderate',
    'sell_high-mid_med-vol_bearish_weak',
];
$WIN = ['win','tp_hit','expired_in_profit'];
function usc($d) { return $d * 0.01 * 100; }

$resolved = DB::table('aurum_signals')
    ->whereNotNull('pattern_signature')
    ->whereNotNull('mfe_dollars')
    ->get();

$count=0; $wins=0; $profit=0;
$totalRiskUsc=0;   // sab SL-loss jod ke
$totalRewardUsc=0; // sab TP-reward jod ke (agar sab jeette)
$worstSingleRisk=0;

foreach ($resolved as $s) {
    if (!in_array($s->pattern_signature,$STRONG)) continue;
    $count++;
    if (in_array($s->outcome,$WIN)) $wins++;
    $profit += (float)($s->actual_pnl_usc ?? 0);

    $entry = (float)$s->entry_price;
    $slD = abs((float)$s->sl_price - $entry);
    $tpD = abs((float)$s->tp_price - $entry);

    $riskUsc = usc($slD);
    $rewardUsc = usc($tpD);

    $totalRiskUsc += $riskUsc;
    $totalRewardUsc += $rewardUsc;
    if ($riskUsc > $worstSingleRisk) $worstSingleRisk = $riskUsc;
}

echo '=== 2 STRONG GROUPS: Profit vs Risk ==='.PHP_EOL.PHP_EOL;
echo 'Signals: '.$count.'  |  Wins: '.$wins.' ('.($count?round($wins/$count*100,1):0).'%)'.PHP_EOL.PHP_EOL;
echo 'PROFIT (jo asal mein hua): +'.round($profit,1).' USC'.PHP_EOL.PHP_EOL;
echo 'RISK — agar saare 31 trades HAAR jaate:'.PHP_EOL;
echo '   Total risk: '.round($totalRiskUsc,1).' USC'.PHP_EOL;
echo '   Sabse bada single trade risk: '.round($worstSingleRisk,1).' USC'.PHP_EOL.PHP_EOL;
echo 'REWARD — agar saare 31 trades JEET jaate:'.PHP_EOL;
echo '   Total reward: '.round($totalRewardUsc,1).' USC'.PHP_EOL.PHP_EOL;
echo 'Yaani: '.round($totalRiskUsc,1).' USC daanv par tha, +'.round($profit,1).' USC kamaya.'.PHP_EOL;
echo 'Return on risk: '.($totalRiskUsc>0?round($profit/$totalRiskUsc*100,1):0).'%'.PHP_EOL;
