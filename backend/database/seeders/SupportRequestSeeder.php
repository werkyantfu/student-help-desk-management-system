<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\Priority;
use App\Enums\SupportRequestStatus;
use App\Models\Category;
use App\Models\Department;
use App\Models\SupportRequest;
use App\Models\SupportRequestSequence;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Seeds demo support requests across all statuses so every dashboard shows
 * realistic data on first boot.
 *
 * Rules
 * ─────
 * • Idempotent: truncates then re-creates, so re-running db:seed --class=SupportRequestSeeder
 *   always produces a clean, predictable dataset.
 * • Uses raw INSERT to bypass the atomic code service and seed deterministic
 *   KIOT-YYYY-NNNN codes without locking the sequences table.
 * • After inserting, the ticket_sequences row is bumped to the highest seeded
 *   number so subsequent real requests don't collide.
 */
class SupportRequestSeeder extends Seeder
{
    public function run(): void
    {
        // ── Resolve roles ──────────────────────────────────────────────────
        $student = User::where('email', 'student@gmail.com')->first();
        $tech    = User::where('email', 'tech@gmail.com')->first();

        if (! $student || ! $tech) {
            $this->command?->warn(
                'SupportRequestSeeder: student@gmail.com or tech@gmail.com not found. '
                . 'Run DatabaseSeeder first.'
            );
            return;
        }

        $itDept = Department::where('code', 'IT')->first();
        if (! $itDept) {
            $this->command?->warn('SupportRequestSeeder: IT department not found.');
            return;
        }

        // Pick a few IT categories that exist after CategorySeeder
        $categories = Category::where('department_id', $itDept->id)
            ->pluck('id', 'name')
            ->toArray();

        // Helpers to pick category ID with a sensible fallback
        $cat = static fn (string $name, array $all): int =>
            $all[$name] ?? (count($all) ? (int) array_values($all)[0] : 1);

        // ── Wipe existing seeded requests (codes 9001–9999) ──────────────
        $year = now()->year;
        $now  = now();
        $rows = [];

        DB::table('tickets')
            ->whereRaw("ticket_code LIKE ?", ["KIOT-{$year}-9%"])
            ->delete();

        // Helper to build a ticket array
        $make = static function (
            int $seq,
            int $studentId,
            int $deptId,
            int $catId,
            string $title,
            string $desc,
            string $room,
            string $priority,
            string $status,
            ?int $assignedTo,
            ?string $resolvedAt,
            ?string $closedAt,
            bool $isOverdue,
        ) use ($year, $now): array {
            // Use KIOT-YYYY-9NNN so seed codes never collide with real codes
            // (real codes start at 0001; seeds start at 9001).
            return [
                'ticket_code'   => sprintf('KIOT-%04d-%04d', $year, 9000 + $seq),
                'student_id'    => $studentId,
                'department_id' => $deptId,
                'category_id'   => $catId,
                'assigned_to'   => $assignedTo,
                'title'         => $title,
                'description'   => $desc,
                'building_room' => $room,
                'priority'      => $priority,
                'status'        => $status,
                'due_at'        => $now->copy()->addHours(8)->toDateTimeString(),
                'paused_at'     => null,
                'is_overdue'    => $isOverdue,
                'resolved_at'   => $resolvedAt,
                'closed_at'     => $closedAt,
                'created_at'    => $now->copy()->subDays(rand(1, 14))->toDateTimeString(),
                'updated_at'    => $now->toDateTimeString(),
            ];
        };

        $d  = $itDept->id;
        $s  = $student->id;
        $t  = $tech->id;

        // ── Open (unassigned) ──────────────────────────────────────────────
        $rows[] = $make(
            1, $s, $d, $cat('Network / Wi-Fi Issue', $categories),
            'No internet access in Computer Lab B2',
            'The entire Computer Lab B2 has lost internet connectivity since 08:00. '
            . 'All 30 workstations affected. No cables appear disconnected.',
            'Block B, Lab B2', Priority::High->value,
            SupportRequestStatus::Open->value, null, null, null, false,
        );
        $rows[] = $make(
            2, $s, $d, $cat('Printing Issue', $categories),
            'Printer on 3rd floor not accepting jobs',
            'The HP LaserJet on 3rd floor admin wing shows "offline" in the queue. '
            . 'Tried power-cycling with no success.',
            'Admin Building, 3rd Floor', Priority::Low->value,
            SupportRequestStatus::Open->value, null, null, null, false,
        );

        // ── Assigned (has technician, not started) ─────────────────────────
        $rows[] = $make(
            3, $s, $d, $cat('Hardware Fault', $categories),
            'Laptop screen flickering — exam room PC',
            'The main presenter laptop in the exam supervision room flickers on startup. '
            . 'May need display cable or GPU replacement.',
            'Block A, Exam Room 101', Priority::High->value,
            SupportRequestStatus::Assigned->value, $t, null, null, false,
        );
        $rows[] = $make(
            4, $s, $d, $cat('Account / Password Reset', $categories),
            'Cannot log in to campus portal after password expiry',
            'My campus portal session expired and the self-service reset email is not arriving.',
            'Student Dormitory 2', Priority::High->value,
            SupportRequestStatus::Assigned->value, $t, null, null, false,
        );

        // ── In Progress ────────────────────────────────────────────────────
        $rows[] = $make(
            5, $s, $d, $cat('Software Installation Request', $categories),
            'MATLAB R2026a installation required on 10 PCs',
            'The Engineering department needs MATLAB R2026a installed on all '
            . 'workstations in Lab C3 before next Monday\'s lab session.',
            'Block C, Lab C3', Priority::Medium->value,
            SupportRequestStatus::InProgress->value, $t, null, null, false,
        );
        $rows[] = $make(
            6, $s, $d, $cat('Network / Wi-Fi Issue', $categories),
            'VPN access not working for remote staff',
            'Three remote staff members cannot connect to the campus VPN after the '
            . 'firewall update on 2026-12-20.',
            'Remote — Staff Housing', Priority::Medium->value,
            SupportRequestStatus::InProgress->value, $t, null, null, false,
        );

        // ── Pending User ───────────────────────────────────────────────────
        $rows[] = $make(
            7, $s, $d, $cat('System Access Request', $categories),
            'Request access to Finance shared drive',
            'Need read access to the Finance department\'s shared drive G:\\Finance\\2026.',
            'Admin Building, Finance Office', Priority::Medium->value,
            SupportRequestStatus::PendingUser->value, $t, null, null, false,
        );

        // ── Resolved (awaiting feedback) ───────────────────────────────────
        $rows[] = $make(
            8, $s, $d, $cat('Projector / AV Equipment', $categories),
            'Projector in Lecture Hall A not powering on',
            'The ceiling projector in Lecture Hall A refused to power on during the '
            . '09:00 class. Presentation had to be cancelled.',
            'Block A, Lecture Hall A', Priority::Medium->value,
            SupportRequestStatus::Resolved->value, $t,
            $now->copy()->subHours(4)->toDateTimeString(), null, false,
        );
        $rows[] = $make(
            9, $s, $d, $cat('Account / Password Reset', $categories),
            'Forgot portal password',
            'Student forgot their portal password and cannot access the exam schedule.',
            'Block D, Dormitory 4', Priority::High->value,
            SupportRequestStatus::Resolved->value, $t,
            $now->copy()->subHours(2)->toDateTimeString(), null, false,
        );

        // ── Closed ─────────────────────────────────────────────────────────
        $rows[] = $make(
            10, $s, $d, $cat('Printing Issue', $categories),
            'Library printer out of paper',
            'Main library printer ran out of paper mid-job during registration week.',
            'Library Building, Ground Floor', Priority::Low->value,
            SupportRequestStatus::Closed->value, $t,
            $now->copy()->subDays(3)->toDateTimeString(),
            $now->copy()->subDays(2)->toDateTimeString(), false,
        );
        $rows[] = $make(
            11, $s, $d, $cat('General IT Query', $categories),
            'How to access campus email from phone',
            'Student asking for instructions on setting up campus email (Exchange) on iPhone.',
            'Student Self-Service', Priority::Low->value,
            SupportRequestStatus::Closed->value, $t,
            $now->copy()->subDays(5)->toDateTimeString(),
            $now->copy()->subDays(5)->addHours(2)->toDateTimeString(), false,
        );

        // ── Reopened ────────────────────────────────────────────────────────
        $rows[] = $make(
            12, $s, $d, $cat('Network / Wi-Fi Issue', $categories),
            'Wi-Fi drops every 30 minutes in Block C',
            'The issue was marked resolved but the problem persisted the next day. '
            . 'Connection still dropping on the 2.4 GHz band in Block C corridors.',
            'Block C, Corridor Level 2', Priority::Medium->value,
            SupportRequestStatus::Reopened->value, $t, null, null, false,
        );

        // ── Overdue (open, past SLA) ───────────────────────────────────────
        $overdueRow = $make(
            13, $s, $d, $cat('Virus / Malware Report', $categories),
            'Suspected ransomware on admin workstation',
            'Admin workstation in Room 205 is showing encrypted file extensions and '
            . 'a ransom note. Machine has been disconnected from the network.',
            'Admin Building, Room 205', Priority::High->value,
            SupportRequestStatus::Open->value, null, null, null, true,
        );
        // Backdate created_at and due_at so it shows as overdue
        $overdueRow['created_at'] = $now->copy()->subDays(3)->toDateTimeString();
        $overdueRow['due_at']     = $now->copy()->subDays(2)->toDateTimeString();
        $rows[] = $overdueRow;

        // ── Insert ─────────────────────────────────────────────────────────
        DB::table('tickets')->insert($rows);

        // Bump the sequence so real requests after seeding get correct codes
        $highest = count($rows);
        DB::table('ticket_sequences')->updateOrInsert(
            ['year' => $year],
            [
                'last_number' => $highest + 100,  // leave a gap above seed codes
                'created_at'  => $now,
                'updated_at'  => $now,
            ]
        );

        $this->command?->info("SupportRequestSeeder: inserted {$highest} demo support requests.");
    }
}
