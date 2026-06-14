<?php

return [

    'defaults' => [
        'guard' => env('AUTH_GUARD', 'web'),
        'passwords' => env('AUTH_PASSWORD_BROKER', 'merchants'),
    ],

    'guards' => [
        'web' => [
            'driver' => 'session',
            'provider' => 'merchants',
        ],
    ],

    'providers' => [
        'merchants' => [
            'driver' => 'eloquent',
            'model' => env('AUTH_MODEL', App\Models\Merchant::class),
        ],
    ],

    'passwords' => [
        'merchants' => [
            'provider' => 'merchants',
            'table' => env('AUTH_PASSWORD_RESET_TOKEN_TABLE', 'password_reset_tokens'),
            'expire' => 60,
            'throttle' => 60,
        ],
    ],

    'password_timeout' => env('AUTH_PASSWORD_TIMEOUT', 10800),

];
