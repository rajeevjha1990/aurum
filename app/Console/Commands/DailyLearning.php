<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\Trading\DailyLearningService;

class DailyLearning extends Command
{
    protected $signature = 'aurum:daily-learning {date? : YYYY-MM-DD, default aaj}';
    protected $description = 'Generate daily "kya seekha" learning report';

    public function handle()
    {
        $date = $this->argument('date');
        $service = new DailyLearningService();
        $report = $service->generateForDate($date);

        $this->info('=== Daily Learning · ' . $report['date'] . ' ===');
        $this->line("Signals generated: {$report['signals_generated']} · resolved: {$report['signals_resolved']}");
        $this->line("Wins: {$report['wins']} · Losses: {$report['losses']} · Win rate: {$report['win_rate']}%");
        $this->line("Total PnL: {$report['total_pnl_usc']} USC");
        if ($report['avg_mfe'] !== null) {
            $this->line("Avg MFE: \${$report['avg_mfe']} · Avg MAE: \${$report['avg_mae']}");
        }

        $this->line('');
        $this->info('--- Suggestions ---');
        foreach ($report['suggestions_arr'] as $s) {
            $this->line('  ' . $s);
        }

        return Command::SUCCESS;
    }
}