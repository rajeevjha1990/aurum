<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

use Illuminate\Support\Facades\Schedule;

// Signal Intelligence · run on M15 candle close (00, 15, 30, 45 of every hour)
Schedule::command('aurum:generate-signal')
    ->cron('0,15,30,45 * * * *')
    ->withoutOverlapping()
    ->appendOutputTo(storage_path('logs/signals.log'));

// Signal lifecycle · resolve outcomes + reconcile status
Schedule::command('aurum:evaluate-signals')
    ->everyTwoMinutes()
    ->withoutOverlapping()
    ->appendOutputTo(storage_path('logs/signals.log'));
// Daily learning report · roz raat 11:55 PM
Schedule::command('aurum:daily-learning')
    ->dailyAt('23:55')
    ->withoutOverlapping()
    ->appendOutputTo(storage_path('logs/signals.log'));

// Trade Brain · khule signal-trades manage karo (har minute, andar 15-sec loop)
Schedule::command('aurum:trade-brain')
    ->everyMinute()
    ->withoutOverlapping()
    ->appendOutputTo(storage_path('logs/signals.log'));

// Wait-for-Confirm watcher · DISABLED (system scrapped on 2026-05-29)
// Schedule::command('aurum:signal-watcher')
//     ->everyMinute()
//     ->withoutOverlapping()
//     ->appendOutputTo(storage_path('logs/signal-watcher.log'));

// ML fresh signal · har 15-min (5-min offset, candle band ke baad) — Phase 1 paper
Schedule::exec('/opt/alt/python311/bin/python3 /home/u535519166/ml_live_signal.py')
    ->cron('5,20,35,50 * * * *')
    ->withoutOverlapping()
    ->appendOutputTo(storage_path('logs/ml-signal.log'));

// ML readiness status page · har 5-min update
Schedule::exec('/opt/alt/python311/bin/python3 /home/u535519166/ml_status_page.py')
    ->cron('*/5 * * * *')
    ->withoutOverlapping();
