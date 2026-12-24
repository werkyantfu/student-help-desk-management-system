<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;

// Minimal web surface: the application is a JSON API consumed by the Vue SPA.
// '/' advertises the API entry point; '/up' is Laravel's health route.
Route::get('/', fn () => response()->json([
    'name' => 'KIoT Campus Student Help Desk API',
    'api'  => url('/api'),
]));
