<?php

declare(strict_types=1);

return [
    /*
     * Paths that go through the CORS middleware.
     * Include sanctum/csrf-cookie for SPA cookie auth (unused here but harmless).
     */
    'paths' => ['api/*', 'sanctum/csrf-cookie'],

    'allowed_methods' => ['*'],

    /*
     * Explicitly enumerate every origin the browser will use in development.
     * FRONTEND_URL is read from .env so this works in production too.
     */
    'allowed_origins' => array_values(array_unique(array_filter([
        env('FRONTEND_URL', 'http://localhost:5173'),
        'http://localhost:5173',
        'http://127.0.0.1:5173',
    ]))),

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    /*
     * Cache preflight for 2 hours in production; 0 disables caching in dev
     * so header changes take effect without restarting the browser.
     */
    'max_age' => env('APP_ENV') === 'production' ? 7200 : 0,

    /*
     * Must be true when the frontend sends Authorization: Bearer <token>
     * or the preflight OPTIONS response will be missing the header and
     * browsers will block the actual request.
     */
    'supports_credentials' => true,
];
