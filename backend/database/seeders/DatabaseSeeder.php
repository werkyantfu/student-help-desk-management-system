<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\Priority;
use App\Enums\Role;
use App\Models\Category;
use App\Models\Department;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Admin
        $admin = User::firstOrCreate(
            ['email' => 'admin@kiot.edu.et'],
            [
                'university_id' => 'ADMIN-001',
                'full_name'     => 'System Administrator',
                'password'      => Hash::make('Admin@1234'),
                'role'          => Role::Admin->value,
                'is_active'     => true,
            ]
        );

        // Departments
        $it = Department::firstOrCreate(
            ['code' => 'IT'],
            ['name' => 'Information Technology', 'is_active' => true]
        );

        $lib = Department::firstOrCreate(
            ['code' => 'LIB'],
            ['name' => 'Library Services', 'is_active' => true]
        );

        // Supervisor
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

        $it->supervisor_id = $supervisor->id;
        $it->save();

        // Technician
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

        // Student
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

        // Categories
        Category::firstOrCreate(
            ['name' => 'Network Issue', 'department_id' => $it->id],
            ['default_priority' => Priority::High->value, 'sla_hours' => 4, 'is_active' => true]
        );

        Category::firstOrCreate(
            ['name' => 'Software Installation', 'department_id' => $it->id],
            ['default_priority' => Priority::Medium->value, 'sla_hours' => 8, 'is_active' => true]
        );

        Category::firstOrCreate(
            ['name' => 'Book Reservation', 'department_id' => $lib->id],
            ['default_priority' => Priority::Low->value, 'sla_hours' => 24, 'is_active' => true]
        );
    }
}
