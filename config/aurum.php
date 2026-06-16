<?php

return [
    'name' => env('APP_NAME', 'Aurum Trade'),
    'domain' => env('AURUM_DOMAIN', 'aurumtrade.io'),
    'app_url' => env('AURUM_APP_URL', 'https://app.aurumtrade.io'),
    'contact_email' => env('AURUM_CONTACT_EMAIL', 'hello@aurumtrade.io'),
    'family_pool' => [
        'max_users' => 5,
        'min_deposit_usdt' => 50,
        'max_deposit_usdt' => 100000,
    ],
    'currency' => [
        'base' => 'USC',
        'display' => 'USDT',
        'inr_rate' => 83.5,
    ],
    'targets' => [
        'win_rate_min' => 57,
        'win_rate_max' => 65,
    ],
    'table_prefix' => 'aurum_',
];
