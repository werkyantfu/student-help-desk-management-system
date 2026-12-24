<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Creates the system administrator account.
 *
 * Idempotent — uses firstOrCreate so re-running the seeder will not
 * create a duplicate admin or change the password if the row already exists.
 */
class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        User::firstOrCreate(
            ['email' => 'admin@kiot.edu.et'],
            [
                'university_id' => 'ADMIN-001',
                'full_name'     => 'System Administrator',
                'password'      => Hash::make('Admin@1234'),
                'role'          => Role::Admin->value,
                'is_active'     => true,
            ]
        );
    }
}
