<?php

return [
    'symbol' => 'XAUUSD',
    'timeframe' => 'M15',
    'pip_value' => 0.1,
    'signal' => [
        'min_confidence' => 0.70,
        'min_brain_agreement' => 2,
        'min_spacing_pips' => 50,
        'cooldown_minutes' => 15,
    ],
    'risk' => [
        'default_per_trade_percent' => 1.0,
        'max_per_trade_percent' => 5.0,
        'max_concurrent_positions' => 1,
    ],
    'position' => [
        'atr_sl_multiplier' => 1.5,
        'atr_tp_multiplier' => 3.0,
        'monitor_interval_seconds' => 30,
    ],
];
