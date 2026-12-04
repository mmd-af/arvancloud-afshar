<?php

return [
    'hold_minutes' => (int)env('CAPACITY_HOLD_MINUTES', 10),
    'expire_batch' => 100,
    'rate_limit_per_minute' => [
        'customer' => 120,
        'internal' => 600,
    ],
    'internal_key' => env('INTERNAL_API_KEY'),
];
