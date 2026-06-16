<?php

return [

    'defaults' => [
        'guard' => env('AUTH_GUARD', 'web'),
        'passwords' => env('AUTH_PASSWORD_BROKER', 'users'),
    ],

    'guards' => [
        // Existing marketing web guard
        'web' => [
            'driver' => 'session',
            'provider' => 'users',
        ],
        
        // Aurum App authentication guard (NEW)
        'aurum' => [
            'driver' => 'session',
            'provider' => 'aurum_users',
        ],
    ],

    'providers' => [
        // Existing marketing users
        'users' => [
            'driver' => 'eloquent',
            'model' => env('AUTH_MODEL', App\Models\User::class),
        ],
        
        // Aurum users provider (NEW)
        'aurum_users' => [
            'driver' => 'eloquent',
            'model' => App\Models\AurumUser::class,
        ],
    ],

    'passwords' => [
        'users' => [
            'provider' => 'users',
            'table' => env('AUTH_PASSWORD_RESET_TOKEN_TABLE', 'password_reset_tokens'),
            'expire' => 60,
            'throttle' => 60,
        ],
        
        // Aurum password resets (NEW)
        'aurum' => [
            'provider' => 'aurum_users',
            'table' => 'aurum_password_resets',
            'expire' => 60,
            'throttle' => 60,
        ],
    ],

    'password_timeout' => env('AUTH_PASSWORD_TIMEOUT', 10800),
];
