<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Department;
use App\Models\Ticket;
use App\Models\User;
use Tests\TestCase;

class ReportExportTest extends TestCase
{
    // ── Helpers ───────────────────────────────────────────────────────────────

    private function token(User $user): string
    {
        return $user->createToken('api')->plainTextToken;
    }

    private function makeSupervisorAndDept(): array
    {
        $dept       = Department::factory()->create();
        $category   = Category::factory()->create(['department_id' => $dept->id]);
        $supervisor = User::factory()->supervisor($dept->id)->create();
        $dept->update(['supervisor_id' => $supervisor->id]);

        return [$dept, $category, $supervisor];
    }

    // ── Summary ──────────────────────────────────────────────────────────────

    public function test_summary_groups_counts_by_status(): void
    {
        [$dept, $category, $supervisor] = $this->makeSupervisorAndDept();
        $student = User::factory()->student()->create();

        Ticket::factory()->count(2)->create([
            'student_id'    => $student->id,
            'department_id' => $dept->id,
            'category_id'   => $category->id,
            'status'        => 'open',
        ]);

        Ticket::factory()->create([
            'student_id'    => $student->id,
            'department_id' => $dept->id,
            'category_id'   => $category->id,
            'status'        => 'in_progress',
        ]);

        $response = $this->withToken($this->token($supervisor))->getJson('/api/reports/summary');

        $response->assertStatus(200)
                 ->assertJsonPath('by_status.open', 2)
                 ->assertJsonPath('by_status.in_progress', 1)
                 ->assertJsonPath('overdue', 0);
    }

    public function test_summary_counts_overdue_tickets(): void
    {
        [$dept, $category, $supervisor] = $this->makeSupervisorAndDept();
        $student = User::factory()->student()->create();

        Ticket::factory()->create([
            'student_id'    => $student->id,
            'department_id' => $dept->id,
            'category_id'   => $category->id,
            'is_overdue'    => true,
        ]);

        Ticket::factory()->create([
            'student_id'    => $student->id,
            'department_id' => $dept->id,
            'category_id'   => $category->id,
            'is_overdue'    => false,
        ]);

        $this->withToken($this->token($supervisor))
             ->getJson('/api/reports/summary')
             ->assertStatus(200)
             ->assertJsonPath('overdue', 1);
    }

    public function test_summary_average_resolution_hours_is_numeric(): void
    {
        [$dept, $category, $supervisor] = $this->makeSupervisorAndDept();
        $student = User::factory()->student()->create();

        Ticket::factory()->create([
            'student_id'    => $student->id,
            'department_id' => $dept->id,
            'category_id'   => $category->id,
            'status'        => 'resolved',
            'resolved_at'   => now(),
        ]);

        $avg = $this->withToken($this->token($supervisor))
             ->getJson('/api/reports/summary')
             ->assertStatus(200)
             ->json('avg_resolution_hours');

        $this->assertNotNull($avg);
        $this->assertIsFloat((float) $avg);
        $this->assertGreaterThanOrEqual(0.0, (float) $avg);
    }

    public function test_summary_average_resolution_is_null_without_resolved_tickets(): void
    {
        [, , $supervisor] = $this->makeSupervisorAndDept();

        $this->withToken($this->token($supervisor))
             ->getJson('/api/reports/summary')
             ->assertStatus(200)
             ->assertJsonPath('avg_resolution_hours', null);
    }

    // ── Department filtering ─────────────────────────────────────────────────

    public function test_summary_is_scoped_to_department_filter(): void
    {
        [$deptA, , $supervisorA] = $this->makeSupervisorAndDept();

        $deptB     = Department::factory()->create();
        $categoryB = Category::factory()->create(['department_id' => $deptB->id]);
        $student   = User::factory()->student()->create();

        Ticket::factory()->count(3)->create([
            'student_id'    => $student->id,
            'department_id' => $deptB->id,
            'category_id'   => $categoryB->id,
        ]);

        $body = $this->withToken($this->token($supervisorA))
             ->getJson("/api/reports/summary?department_id={$deptA->id}")
             ->assertStatus(200);
        $payload = $body->json();
        $this->assertSame([], $payload['by_status']);
        $this->assertSame(0, $payload['overdue']);
    }

    // ── Overdue listing ──────────────────────────────────────────────────────

    public function test_overdue_endpoint_lists_only_overdue_tickets(): void
    {
        [$dept, $category, $supervisor] = $this->makeSupervisorAndDept();
        $student = User::factory()->student()->create();

        $overdue = Ticket::factory()->create([
            'student_id'    => $student->id,
            'department_id' => $dept->id,
            'category_id'   => $category->id,
            'is_overdue'    => true,
        ]);

        Ticket::factory()->create([
            'student_id'    => $student->id,
            'department_id' => $dept->id,
            'category_id'   => $category->id,
            'is_overdue'    => false,
        ]);

        $codes = $this->withToken($this->token($supervisor))
            ->getJson('/api/reports/overdue')
            ->assertStatus(200)
            ->json();

        $this->assertIsArray($codes);
        $this->assertCount(1, $codes);
        $this->assertSame($overdue->ticket_code, $codes[0]['ticket_code']);
    }

    public function test_reports_require_authentication(): void
    {
        $this->getJson('/api/reports/summary')->assertStatus(401);
        $this->getJson('/api/reports/overdue')->assertStatus(401);
    }
}
