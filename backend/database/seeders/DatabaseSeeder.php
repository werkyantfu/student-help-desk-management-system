<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\Department;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Root seeder — idempotent, runs in dependency order.
 *
 * Order
 * ─────
 * 1. AdminUserSeeder       — system admin account
 * 2. DepartmentSeeder      — all campus departments
 * 3. CategorySeeder        — issue categories per department
 * 4. Demo users            — 1 per role, all in IT for demo clarity
 * 5. SupportRequestSeeder  — sample requests across all statuses
 *
 * Demo accounts (all use gmail for local dev)
 * ───────────────────────────────────────────
 * Role                      Email                       Password
 * System Administrator      admin@gmail.com             Admin@1234
 * Facility Service Manager  fsm@gmail.com               Fsm@1234
 * Support Technician        tech@gmail.com              Tech@1234
 * Student                   student@gmail.com           Student@1234
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // ── 1. Admin ──────────────────────────────────────────────────────
        $this->call(AdminUserSeeder::class);

        // ── 2. Departments ────────────────────────────────────────────────
        $this->call(DepartmentSeeder::class);

        $it  = Department::where('code', 'IT')->firstOrFail();
        $lib = Department::where('code', 'LIB')->firstOrFail();

        // ── 3. Categories ─────────────────────────────────────────────────
        $this->call(CategorySeeder::class);

        // ── 4. Demo users ─────────────────────────────────────────────────

        // IT Facility Service Manager
        $fsm = User::firstOrCreate(
            ['email' => 'fsm@gmail.com'],
            [
                'university_id' => 'FSM-001',
                'full_name'     => 'Almaz Bekele (IT FSM)',
                'password'      => Hash::make('Fsm@1234'),
                'role'          => Role::FacilityServiceManager->value,
                'department_id' => $it->id,
                'is_active'     => true,
            ]
        );
        // Wire IT department's FSM pointer if not set
        if ($it->facility_service_manager_id === null) {
            $it->facility_service_manager_id = $fsm->id;
            $it->save();
        }

        // IT Technician (primary — used in SupportRequestSeeder)
        User::firstOrCreate(
            ['email' => 'tech@gmail.com'],
            [
                'university_id' => 'TECH-001',
                'full_name'     => 'Dawit Haile (IT Tech)',
                'password'      => Hash::make('Tech@1234'),
                'role'          => Role::Technician->value,
                'department_id' => $it->id,
                'is_active'     => true,
            ]
        );

        // Second IT Technician — gives the assignment picker more options
        User::firstOrCreate(
            ['email' => 'tech2@gmail.com'],
            [
                'university_id' => 'TECH-003',
                'full_name'     => 'Hiwot Girma (IT Tech)',
                'password'      => Hash::make('Tech@1234'),
                'role'          => Role::Technician->value,
                'department_id' => $it->id,
                'is_active'     => true,
            ]
        );

        // Library FSM — prevents null facility_service_manager_id on LIB dept
        $libFsm = User::firstOrCreate(
            ['email' => 'lib.fsm@gmail.com'],
            [
                'university_id' => 'FSM-LIB-001',
                'full_name'     => 'Tigist Alemu (Lib FSM)',
                'password'      => Hash::make('Fsm@1234'),
                'role'          => Role::FacilityServiceManager->value,
                'department_id' => $lib->id,
                'is_active'     => true,
            ]
        );
        if ($lib->facility_service_manager_id === null) {
            $lib->facility_service_manager_id = $libFsm->id;
            $lib->save();
        }

        // Library Technician
        User::firstOrCreate(
            ['email' => 'lib.tech@gmail.com'],
            [
                'university_id' => 'TECH-002',
                'full_name'     => 'Samuel Tesfaye (Lib Tech)',
                'password'      => Hash::make('Tech@1234'),
                'role'          => Role::Technician->value,
                'department_id' => $lib->id,
                'is_active'     => true,
            ]
        );

        // Demo student
        User::firstOrCreate(
            ['email' => 'student@gmail.com'],
            [
                'university_id' => 'STU-0001',
                'full_name'     => 'Yonas Tesfaye (Student)',
                'password'      => Hash::make('Student@1234'),
                'role'          => Role::Student->value,
                'is_active'     => true,
            ]
        );

        // ── 5. Demo support requests ──────────────────────────────────────
        $this->call(SupportRequestSeeder::class);
    }
}
