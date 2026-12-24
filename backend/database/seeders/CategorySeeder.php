<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\Priority;
use App\Models\Category;
use App\Models\Department;
use Illuminate\Database\Seeder;

/**
 * Seeds issue categories for every campus department.
 *
 * Rules:
 *  - Each category is unique within its department (uq_categories_department_name).
 *  - Uses firstOrCreate — fully idempotent.
 *  - SLA hours follow the priority convention:
 *      High   → 4 h    (service-blocking, safety, or exam-critical)
 *      Medium → 8 h    (inconvenient but has workaround)
 *      Low    → 24 h   (non-urgent, cosmetic, informational)
 */
class CategorySeeder extends Seeder
{
    public function run(): void
    {
        /**
         * Structure:
         *   dept_code => [
         *     [ name, default_priority, sla_hours ],
         *     ...
         *   ]
         */
        $map = [

            // ── Information Technology ─────────────────────────────────────
            'IT' => [
                ['Network / Wi-Fi Issue',         Priority::High,   4],
                ['Software Installation Request', Priority::Medium, 8],
                ['Hardware Fault',                Priority::High,   4],
                ['Account / Password Reset',      Priority::High,   4],
                ['Projector / AV Equipment',      Priority::Medium, 8],
                ['Printing Issue',                Priority::Low,   24],
                ['System Access Request',         Priority::Medium, 8],
                ['Virus / Malware Report',        Priority::High,   4],
                ['General IT Query',              Priority::Low,   24],
            ],

            // ── Registrar ─────────────────────────────────────────────────
            'REG' => [
                ['Transcript Request',              Priority::Medium, 8],
                ['Enrollment Verification',         Priority::Medium, 8],
                ['Course Registration Problem',     Priority::High,   4],
                ['Exam Timetable Query',            Priority::High,   4],
                ['Grade Correction Request',        Priority::Medium, 8],
                ['Lost / Replacement ID Card',      Priority::Low,   24],
                ['Graduation Application',          Priority::Low,   24],
                ['Transfer / Withdrawal Request',   Priority::Low,   24],
            ],

            // ── Finance ───────────────────────────────────────────────────
            'FIN' => [
                ['Tuition Fee Query',          Priority::Medium, 8],
                ['Payment Receipt Request',    Priority::Low,   24],
                ['Scholarship / Bursary Query',Priority::Medium, 8],
                ['Refund Request',             Priority::Medium, 8],
                ['Bank Letter Request',        Priority::Low,   24],
                ['Overdue Balance Notice',     Priority::High,   4],
            ],

            // ── Academic Affairs ──────────────────────────────────────────
            'ACAD' => [
                ['Course Waiver / Substitution', Priority::Medium, 8],
                ['Academic Appeal',              Priority::High,   4],
                ['Curriculum Query',             Priority::Low,   24],
                ['Internship Approval',          Priority::Medium, 8],
                ['Research Supervision Query',   Priority::Low,   24],
            ],

            // ── Student Affairs ───────────────────────────────────────────
            'STU' => [
                ['Accommodation Request',         Priority::Medium, 8],
                ['Disciplinary Concern',          Priority::High,   4],
                ['Student Welfare / Support',     Priority::Medium, 8],
                ['Club / Society Registration',   Priority::Low,   24],
                ['Sports Facility Booking',       Priority::Low,   24],
                ['Lost & Found',                  Priority::Low,   24],
            ],

            // ── Library ───────────────────────────────────────────────────
            'LIB' => [
                ['Book Reservation',          Priority::Low,   24],
                ['Overdue / Fine Query',      Priority::Low,   24],
                ['Digital Resource Access',   Priority::Medium, 8],
                ['Printer / Copier Fault',    Priority::Medium, 8],
                ['Noise / Conduct Complaint', Priority::Low,   24],
                ['Study Room Booking',        Priority::Low,   24],
            ],

            // ── Maintenance & Facilities ──────────────────────────────────
            'MAINT' => [
                ['Electrical Fault',         Priority::High,   4],
                ['Plumbing Issue',           Priority::High,   4],
                ['Broken Furniture',         Priority::Medium, 8],
                ['Classroom Cleanliness',    Priority::Low,   24],
                ['Pest / Infestation Report',Priority::High,   4],
                ['Lift / Elevator Fault',    Priority::High,   4],
                ['General Maintenance',      Priority::Low,   24],
            ],

            // ── Campus Security ───────────────────────────────────────────
            'SECURITY' => [
                ['Lost / Stolen Property',       Priority::High,   4],
                ['Suspicious Activity Report',   Priority::High,   4],
                ['Access Card / Gate Problem',   Priority::Medium, 8],
                ['CCTV / Lighting Concern',      Priority::Medium, 8],
                ['Parking Complaint',            Priority::Low,   24],
                ['General Security Query',       Priority::Low,   24],
            ],

            // ── Campus Café (hot drinks, snacks) ──────────────────────────
            'CAFE' => [
                ['Wrong / Missing Order',        Priority::Medium, 8],
                ['Overcharging / Billing Error', Priority::Medium, 8],
                ['Food Quality Complaint',       Priority::High,   4],
                ['Allergen / Dietary Concern',   Priority::High,   4],
                ['Cleanliness Complaint',        Priority::Medium, 8],
                ['Opening Hours Query',          Priority::Low,   24],
                ['Vending Machine Fault',        Priority::Low,   24],
                ['General Café Query',           Priority::Low,   24],
            ],

            // ── Dining Hall / Non-Café (canteen, meal plans) ──────────────
            'DINING' => [
                ['Meal Plan Activation / Error',  Priority::High,   4],
                ['Wrong / Missing Meal',          Priority::Medium, 8],
                ['Overcharging / Billing Error',  Priority::Medium, 8],
                ['Food Quality Complaint',        Priority::High,   4],
                ['Allergen / Dietary Concern',    Priority::High,   4],
                ['Cleanliness / Hygiene Concern', Priority::Medium, 8],
                ['Menu / Opening Hours Query',    Priority::Low,   24],
                ['Special Dietary Request',       Priority::Low,   24],
                ['General Dining Query',          Priority::Low,   24],
            ],

            // ── Student Union ─────────────────────────────────────────────
            'SU' => [
                ['Event Booking Request',           Priority::Medium, 8],
                ['Society / Club Issue',            Priority::Medium, 8],
                ['Venue / Equipment Request',       Priority::Medium, 8],
                ['Noise / Disturbance Complaint',   Priority::Low,   24],
                ['Welfare & Representation Query',  Priority::Low,   24],
                ['Student Union Facility Fault',    Priority::High,   4],
                ['SU Shop / Service Complaint',     Priority::Low,   24],
                ['General Student Union Query',     Priority::Low,   24],
            ],

            // ── Health & Counselling ──────────────────────────────────────
            'HEALTH' => [
                ['Medical Appointment Request',    Priority::High,   4],
                ['Counselling Session Request',    Priority::High,   4],
                ['Prescription / Referral Query',  Priority::Medium, 8],
                ['Mental Health Support',          Priority::High,   4],
                ['First Aid Incident Report',      Priority::High,   4],
                ['General Health Query',           Priority::Low,   24],
            ],

            // ── Transport ─────────────────────────────────────────────────
            'TRANSPORT' => [
                ['Bus Pass / Route Query',       Priority::Low,   24],
                ['Shuttle Schedule Problem',     Priority::Medium, 8],
                ['Vehicle Breakdown Report',     Priority::High,   4],
                ['Parking Permit Request',       Priority::Low,   24],
                ['Transport Complaint',          Priority::Low,   24],
                ['General Transport Query',      Priority::Low,   24],
            ],
        ];

        foreach ($map as $deptCode => $categories) {
            $dept = Department::where('code', $deptCode)->first();

            if ($dept === null) {
                // Skip gracefully if the department wasn't seeded for some reason
                // (should never happen when called after DepartmentSeeder).
                $this->command?->warn("Department [{$deptCode}] not found — skipping its categories.");
                continue;
            }

            foreach ($categories as [$name, $priority, $slaHours]) {
                Category::firstOrCreate(
                    [
                        'department_id' => $dept->id,
                        'name'          => $name,
                    ],
                    [
                        'default_priority' => $priority->value,
                        'sla_hours'        => $slaHours,
                        'is_active'        => true,
                    ]
                );
            }
        }
    }
}
