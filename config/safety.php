<?php

return [
    'drawdown' => [
        'daily_max_percent' => 5,
        'weekly_max_percent' => 10,
        'monthly_max_percent' => 15,
    ],
    'spacing' => [
        'min_pips_between_trades' => 50,
        'min_minutes_between_trades' => 15,
    ],
    'account' => [
        'max_failed_logins' => 5,
        'lockout_minutes' => 30,
        'session_timeout_minutes' => 120,
    ],
    'withdrawal' => [
        'cooldown_hours' => 24,
        'max_per_day_usdt' => 10000,
        'manual_approval_above_usdt' => 1000,
    ],
];
