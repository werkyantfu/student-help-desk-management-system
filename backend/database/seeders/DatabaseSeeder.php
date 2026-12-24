<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\Department;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
/**
 * Root seeder — runs all child seeders in dependency order and then
 * creates the demo users that reference the seeded departments.
 *
 * Execution order:
 *   1. AdminUserSeeder   — system admin account
 *   2. DepartmentSeeder  — all campus offices (returns a dept map)
 *   3. CategorySeeder    — issue categories per department
 *   4. Demo users        — supervisor, technician, student (this file)
 *
 * Fully idempotent: re-running `php artisan db:seed` will not create
 * duplicate rows.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // ── 1. Admin account ─────────────────────────────────────────────
        $this->call(AdminUserSeeder::class);

        // ── 2. Departments ────────────────────────────────────────────────
        $this->call(DepartmentSeeder::class);

        // Resolve the demo departments by code. Seeder::call() does not
        // propagate the child seeder's return value, so always read the
        // persisted rows instead of relying on it.
        $it  = Department::where('code', 'IT')->firstOrFail();
        $lib = Department::where('code', 'LIB')->firstOrFail();

        // ── 3. Categories ─────────────────────────────────────────────────
        $this->call(CategorySeeder::class);

        // ── 4. Demo users ────────────────────────────────────────────────
        // IT Supervisor
        $supervisor = User::firstOrCreate(
            ['email' => 'supervisor@kiot.edu.et'],
            [
                'university_id' => 'SUP-001',
                'full_name'     => 'IT Supervisor',
                'password'      => Hash::make('Sup@1234'),
                'role'          => Role::Supervisor->value,
                'department_id' => $it->id,
                'is_active'     => true,
            ]
        );

        // Wire the IT department's supervisor_id if not already set.
        if ($it->supervisor_id === null) {
            $it->supervisor_id = $supervisor->id;
            $it->save();
        }

        // IT Technician
        User::firstOrCreate(
            ['email' => 'tech@kiot.edu.et'],
            [
                'university_id' => 'TECH-001',
                'full_name'     => 'Jane Technician',
                'password'      => Hash::make('Tech@1234'),
                'role'          => Role::Technician->value,
                'department_id' => $it->id,
                'is_active'     => true,
            ]
        );

        // Library Technician (so LIB has a staff member)
        User::firstOrCreate(
            ['email' => 'lib.tech@kiot.edu.et'],
            [
                'university_id' => 'TECH-002',
                'full_name'     => 'Library Technician',
                'password'      => Hash::make('Tech@1234'),
                'role'          => Role::Technician->value,
                'department_id' => $lib->id,
                'is_active'     => true,
            ]
        );

        // Demo student
        User::firstOrCreate(
            ['email' => 'student@kiot.edu.et'],
            [
                'university_id' => 'STU-0001',
                'full_name'     => 'John Student',
                'password'      => Hash::make('Student@1234'),
                'role'          => Role::Student->value,
                'is_active'     => true,
            ]
        );
    }
}
