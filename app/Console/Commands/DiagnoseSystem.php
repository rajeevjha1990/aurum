<?php
namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class DiagnoseSystem extends Command
{
    protected $signature = 'aurum:diagnose';
    protected $description = 'System ka pura diagnosis — signal/win%/group/cron/errors ek jagah';

    public function handle()
    {
        $this->line('');
        $this->info('========== AURUM SYSTEM DIAGNOSIS · ' . now()->format('Y-m-d H:i:s') . ' ==========');

        // 1. Kul tasveer
        $this->line('');
        $this->info('1. KUL TASVEER');
        $kul       = DB::table('aurum_signals')->count();
        $pending   = DB::table('aurum_signals')->where('outcome', 'pending')->count();
        $resolved  = DB::table('aurum_signals')->whereNotIn('outcome', ['pending', 'cancelled'])->count();
        $rejected  = DB::table('aurum_signals')->where('status', 'rejected')->count();
        $this->line("  Kul signal:    $kul");
        $this->line("  Resolved:      $resolved");
        $this->line("  Pending:       $pending");
        $this->line("  Rejected:      $rejected");

        // 2. Overall win%
        $this->line('');
        $this->info('2. OVERALL WIN-RATIO');
        $r = DB::selectOne("SELECT COUNT(*) AS total,
            SUM(outcome IN ('win','tp_hit','expired_in_profit')) AS jeete,
            SUM(outcome IN ('loss','sl_hit','expired_in_loss')) AS hare,
            ROUND(SUM(outcome IN ('win','tp_hit','expired_in_profit'))/COUNT(*)*100,1) AS win_pct
            FROM aurum_signals WHERE outcome NOT IN ('pending','cancelled')");
        $this->line("  {$r->total} trade · {$r->jeete} jeet · {$r->hare} haar · Win: {$r->win_pct}%");

        // 3. Direction-wise (24 ghante)
        $this->line('');
        $this->info('3. DIRECTION-WISE (pichle 24 ghante)');
        $rows = DB::select("SELECT direction, COUNT(*) AS total,
            SUM(outcome IN ('win','tp_hit','expired_in_profit')) AS jeete,
            ROUND(SUM(outcome IN ('win','tp_hit','expired_in_profit'))/COUNT(*)*100,1) AS win_pct
            FROM aurum_signals
            WHERE outcome NOT IN ('pending','cancelled') AND signal_time >= NOW() - INTERVAL 24 HOUR
            GROUP BY direction");
        if (empty($rows)) $this->line('  (24 ghante mein koi resolved signal nahi)');
        foreach ($rows as $rr) $this->line("  {$rr->direction}: {$rr->total} trade · Win: {$rr->win_pct}%");

        // 4. Structure-wise
        $this->line('');
        $this->info('4. STRUCTURE-WISE WIN%');
        $rows = DB::select("SELECT COALESCE(market_structure, 'NULL') AS structure, COUNT(*) AS total,
            ROUND(SUM(outcome IN ('win','tp_hit','expired_in_profit'))/COUNT(*)*100,1) AS win_pct
            FROM aurum_signals WHERE outcome NOT IN ('pending','cancelled')
            GROUP BY market_structure ORDER BY total DESC");
        foreach ($rows as $rr) $this->line("  " . str_pad($rr->structure, 10) . " {$rr->total} trade · Win: {$rr->win_pct}%");

        // 5. Zone-group: overall + L7
        $this->line('');
        $this->info('5. ZONE-GROUP — OVERALL vs LAST-7');
        $rows = DB::select("SELECT sub_category, COUNT(*) AS total,
            ROUND(SUM(outcome IN ('win','tp_hit','expired_in_profit'))/COUNT(*)*100,1) AS overall_win
            FROM aurum_signals WHERE outcome NOT IN ('pending','cancelled') AND mfe_dollars IS NOT NULL
            GROUP BY sub_category ORDER BY total DESC");
        foreach ($rows as $rr) {
            $l7 = DB::select("SELECT outcome FROM aurum_signals
                WHERE sub_category=? AND outcome NOT IN ('pending','cancelled') AND mfe_dollars IS NOT NULL
                ORDER BY signal_time DESC LIMIT 7", [$rr->sub_category]);
            $w = 0; $l = 0;
            foreach ($l7 as $x) {
                if (in_array($x->outcome, ['win','tp_hit','expired_in_profit'])) $w++;
                if (in_array($x->outcome, ['loss','sl_hit','expired_in_loss'])) $l++;
            }
            $d = $w + $l;
            $l7Win = $d > 0 ? round($w / $d * 100, 1) . '%' : '—';
            $this->line("  " . str_pad($rr->sub_category, 14) . " {$rr->total} trade · Overall: {$rr->overall_win}% · L7: {$l7Win} ({$d} mein {$w}W)");
        }

        // 6. Pichle 7 din ki ginती
        $this->line('');
        $this->info('6. PICHLE 7 DIN — WIN% (lakshya: har din 55+)');
        $rows = DB::select("SELECT DATE(signal_time) AS din,
            COUNT(*) AS bane,
            SUM(outcome NOT IN ('pending','cancelled')) AS resolved,
            ROUND(SUM(outcome IN ('win','tp_hit','expired_in_profit'))
                  / NULLIF(SUM(outcome NOT IN ('pending','cancelled')),0) * 100, 1) AS win_pct
            FROM aurum_signals
            WHERE signal_time >= NOW() - INTERVAL 8 DAY
            GROUP BY DATE(signal_time) ORDER BY din DESC");
        foreach ($rows as $rr) {
            $wp = $rr->win_pct === null ? '—' : $rr->win_pct . '%';
            $mark = ($rr->win_pct !== null && $rr->win_pct >= 55) ? '✅' : (($rr->win_pct !== null) ? '❌' : '  ');
            $this->line("  {$rr->din}:  win {$wp}  {$mark}   ({$rr->bane} bane, {$rr->resolved} resolved)");
        }

        // 7. Kachra (_unknown / NULL)
        $this->line('');
        $this->info('7. KACHRA (NULL / _unknown)');
        $nullStruct = DB::table('aurum_signals')->whereNull('market_structure')->count();
        $unknownSub = DB::table('aurum_signals')->where('sub_category', 'like', '%_unknown')->count();
        $this->line("  Structure NULL:    $nullStruct");
        $this->line("  sub_category _unknown: $unknownSub");

        // 8. Cron health
        $this->line('');
        $this->info('8. CRON HEALTH');
        $log = storage_path('logs/signals.log');
        if (file_exists($log)) {
            $lastMtime = date('Y-m-d H:i:s', filemtime($log));
            $secAgo = time() - filemtime($log);
            $this->line("  signals.log last update: $lastMtime ($secAgo sec pehle)");
            if ($secAgo > 300) $this->warn("  ⚠️  signals.log 5 min se update nahi — cron atka ho sakta hai");
        } else {
            $this->warn("  signals.log nahi mila");
        }

        // 9. Aaj ke errors
        $this->line('');
        $this->info('9. AAJ KE ERRORS');
        $errLog = storage_path('logs/laravel-' . now()->format('Y-m-d') . '.log');
        if (file_exists($errLog)) {
            $cnt = 0;
            $fp = @fopen($errLog, 'r');
            if ($fp) {
                while (($line = fgets($fp)) !== false) {
                    if (preg_match('/error|exception|fatal/i', $line)) $cnt++;
                }
                fclose($fp);
            }
            $this->line("  laravel-" . now()->format('Y-m-d') . ".log mein: $cnt error-line");
        } else {
            $this->line("  aaj ki laravel log nahi mili");
        }

        // 10. MT5 open positions
        $this->line('');
        $this->info('10. MT5 OPEN POSITIONS');
        $open = DB::table('aurum_mt5_positions')->where('status', 'open')->count();
        $this->line("  Open trade abhi: $open");

        $this->line('');
        $this->info('========== DIAGNOSIS KHATAM ==========');
        $this->line('');
        return Command::SUCCESS;
    }
}
