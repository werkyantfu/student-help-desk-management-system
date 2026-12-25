<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Department;
use Illuminate\Database\Seeder;

/**
 * Seeds all campus offices/departments.
 *
 * Uses firstOrCreate throughout so the seeder is fully idempotent —
 * running it twice will not duplicate rows.
 *
 * Facility Service Managers are assigned separately (in DatabaseSeeder) once the
 * User rows exist, because the users↔departments FK is circular.
 */
class DepartmentSeeder extends Seeder
{
    /**
     * Returns the created/found Department instances keyed by their code
     * so DatabaseSeeder can reference them when creating users and categories.
     *
     * @return array<string, Department>
     */
    public function run(): array
    {
        $departments = [
            // ── Core IT & Systems ──────────────────────────────────────────
            [
                'code' => 'IT',
                'name' => 'Information Technology',
            ],

            // ── Academic & Administrative Offices ─────────────────────────
            [
                'code' => 'REG',
                'name' => 'Registrar Office',
            ],
            [
                'code' => 'FIN',
                'name' => 'Finance Office',
            ],
            [
                'code' => 'ACAD',
                'name' => 'Academic Affairs',
            ],
            [
                'code' => 'STU',
                'name' => 'Student Affairs',
            ],

            // ── Library ────────────────────────────────────────────────────
            [
                'code' => 'LIB',
                'name' => 'Library Services',
            ],

            // ── Facilities & Infrastructure ────────────────────────────────
            [
                'code' => 'MAINT',
                'name' => 'Maintenance & Facilities',
            ],
            [
                'code' => 'SECURITY',
                'name' => 'Campus Security',
            ],

            // ── Dining — split by area per requirements ────────────────────
            // "Café" covers the main campus café (hot drinks, snacks).
            [
                'code' => 'CAFE',
                'name' => 'Campus Café',
            ],
            // "Non-Café" dining covers the main canteen / hall food service.
            [
                'code' => 'DINING',
                'name' => 'Dining Hall (Non-Café)',
            ],

            // ── Student Union ──────────────────────────────────────────────
            [
                'code' => 'SU',
                'name' => 'Student Union',
            ],

            // ── Health & Counselling ───────────────────────────────────────
            [
                'code' => 'HEALTH',
                'name' => 'Health & Counselling Centre',
            ],

            // ── Transport ─────────────────────────────────────────────────
            [
                'code' => 'TRANSPORT',
                'name' => 'Transport Office',
            ],
        ];

        $created = [];

        foreach ($departments as $data) {
            $dept = Department::firstOrCreate(
                ['code' => $data['code']],
                [
                    'name' => $data['name'],
                    'is_active' => true,
                ]
            );

            $created[$data['code']] = $dept;
        }

        return $created;
    }
}
