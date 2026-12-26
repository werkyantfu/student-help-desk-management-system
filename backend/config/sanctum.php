<?php

declare(strict_types=1);

return [
    'stateful' => explode(',', (string) env(
        'SANCTUM_STATEFUL_DOMAINS',
        // Default covers all local dev origins
        'localhost,localhost:5173,127.0.0.1,127.0.0.1:5173'
    )),
    'guard' => ['web'],
    'expiration' => null,
    'token_prefix' => env('SANCTUM_TOKEN_PREFIX', ''),
];
