<?php
// === DE-CLUSTERED WIN RATIO ===
// Cluster signal = jab woh bana, usi group ka koi pehla signal abhi LIVE tha
// (pehle ka signal_time <= iska signal_time < pehle ka expires_at).
// Cluster signals ko ginti se hata ke saaf win ratio. DB mein kuch NAHI badalta.

$WIN  = ['tp_hit','expired_in_profit','win'];
$LOSS = ['sl_hit','expired_in_loss','loss'];

$signals = DB::table('aurum_signals')
    ->whereNotNull('pattern_signature')
    ->where('outcome','!=','pending')
    ->whereNotNull('outcome')
    ->orderBy('signal_time')
    ->get();

// Har group ke liye — uske live signals ka window track
// Ek signal "cluster" hai agar uske banne ke waqt usi group ka koi aur signal live tha
$keep = [];      // non-cluster (saaf)
$cluster = [];   // cluster (hatane wale)

// group => list of [signal_time, expires_at] of KEPT signals
$groupLive = [];

foreach ($signals as $s) {
    $sig = $s->pattern_signature;
    $st  = strtotime($s->signal_time);
    $isClustered = false;

    if (!empty($groupLive[$sig])) {
        foreach ($groupLive[$sig] as $win) {
            // win = [start, end] — agar is signal ka time pehle wale ke window mein
            if ($st >= $win[0] && $st < $win[1]) {
                $isClustered = true;
                break;
            }
        }
    }

    if ($isClustered) {
        $cluster[] = $s;
    } else {
        $keep[] = $s;
        // ise kept-live list mein daalo
        $groupLive[$sig][] = [$st, strtotime($s->expires_at)];
    }
}

function ratio($list, $WIN, $LOSS) {
    $t=0;$w=0;$l=0;$p=0;
    foreach($list as $s){
        $t++;
        $p += (float)($s->actual_pnl_usc ?? 0);
        if(in_array($s->outcome,$WIN)) $w++;
        elseif(in_array($s->outcome,$LOSS)) $l++;
    }
    return [$t,$w,$l,$p];
}

[$at,$aw,$al,$ap] = ratio($signals, $WIN, $LOSS);
[$kt,$kw,$kl,$kp] = ratio($keep, $WIN, $LOSS);
[$ct,$cw,$cl,$cp] = ratio($cluster, $WIN, $LOSS);

echo '=== DE-CLUSTERED WIN RATIO ==='.PHP_EOL.PHP_EOL;

echo '[1] SAARE SIGNALS (jaise hai):'.PHP_EOL;
echo '    Total: '.$at.' | Win: '.$aw.' | Loss: '.$al;
echo ' | Ratio: '.($at?round($aw/$at*100,1):0).'% | Profit: '.round($ap,1).' USC'.PHP_EOL.PHP_EOL;

echo '[2] CLUSTER SIGNALS (ek group ka jab doosra live tha — hata diye): '.$ct.PHP_EOL;
echo '    Win: '.$cw.' | Loss: '.$cl;
echo ' | Ratio: '.($ct?round($cw/$ct*100,1):0).'% | Profit: '.round($cp,1).' USC'.PHP_EOL.PHP_EOL;

echo '[3] SAAF SIGNALS (cluster hata ke):'.PHP_EOL;
echo '    Total: '.$kt.' | Win: '.$kw.' | Loss: '.$kl;
echo ' | Ratio: '.($kt?round($kw/$kt*100,1):0).'% | Profit: '.round($kp,1).' USC'.PHP_EOL.PHP_EOL;

echo 'Farak: ratio '.($at?round($aw/$at*100,1):0).'% -> '.($kt?round($kw/$kt*100,1):0).'%';
echo ' (cluster hatane se)'.PHP_EOL;
echo 'NOTE: DB mein kuch nahi badla — sirf calculation. Cluster signals genuine hain,';
echo PHP_EOL.'bas win-ratio mein woh "1 mauka kai baar" gine ja rahe the.'.PHP_EOL;