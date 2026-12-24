<?php

declare(strict_types=1);

namespace Tests;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Ensure Sanctum's personal_access_tokens migration runs in the in-memory
        // SQLite test database (the migration isn't published to database/migrations/).
        $this->artisan('migrate', [
            '--path'     => 'vendor/laravel/sanctum/database/migrations',
            '--realpath' => true,
        ]);
    }
}
