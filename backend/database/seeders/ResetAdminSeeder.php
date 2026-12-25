<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class ResetAdminSeeder extends Seeder
{
    public function run(): void
    {
        $password = (string) $this->command->secret('New admin password (at least 8 characters)');

        if (strlen($password) < 8) {
            $this->command->error('Password too short. Nothing was changed.');
            return;
        }

        $admin = User::where('university_id', 'ADMIN-001')
            ->orWhere('email', 'admin@gmail.com')
            ->first();

        if ($admin) {
            $admin->update([
                'email' => 'admin@gmail.com',
                'university_id' => 'ADMIN-001',
                'full_name' => 'System Administrator',
                'password' => $password,
                'role' => 'admin',
                'is_active' => true,
                'failed_attempts' => 0,
                'locked_until' => null,
            ]);
        } else {
            $admin = User::create([
                'email' => 'admin@gmail.com',
                'university_id' => 'ADMIN-001',
                'full_name' => 'System Administrator',
                'password' => $password,
                'role' => 'admin',
                'is_active' => true,
                'failed_attempts' => 0,
                'locked_until' => null,
            ]);
        }

        $this->command->info("Done! Sign in with: {$admin->email}");
    }
}