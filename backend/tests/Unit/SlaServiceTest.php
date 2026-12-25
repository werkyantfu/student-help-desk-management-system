<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Enums\SupportRequestStatus;
use App\Models\Category;
use App\Models\Department;
use App\Models\SupportRequest;
use App\Models\User;
use App\Services\SlaService;
use Carbon\CarbonImmutable;
use Tests\TestCase;

class SlaServiceTest extends TestCase
{
    private SlaService $sla;

    protected function setUp(): void
    {
        parent::setUp();
        $this->sla = new SlaService;
    }

    private function makeTicket(array $state = []): SupportRequest
    {
        $dept = Department::factory()->create();
        $category = Category::factory()->create(['department_id' => $dept->id]);
        $student = User::factory()->student()->create();

        return SupportRequest::factory()->create(array_merge([
            'student_id' => $student->id,
            'department_id' => $dept->id,
            'category_id' => $category->id,
        ], $state));
    }

    // ── dueAt ────────────────────────────────────────────────────────────────

    public function test_due_at_is_category_sla_hours_after_creation_time(): void
    {
        $dept = Department::factory()->create();
        $category = Category::factory()->create(['department_id' => $dept->id, 'sla_hours' => 24]);

        $from = CarbonImmutable::parse('2026-05-01 08:00:00');
        $due = $this->sla->dueAt($category, $from);

        $this->assertTrue($due->equalTo($from->addHours(24)));
    }

    // ── evaluate ─────────────────────────────────────────────────────────────

    public function test_evaluate_flags_ticket_past_its_due_date(): void
    {
        $ticket = $this->makeTicket(['due_at' => now()->subHour()]);

        $this->sla->evaluate($ticket);

        $ticket->refresh();
        $this->assertTrue($ticket->is_overdue);
    }

    public function test_evaluate_keeps_ticket_on_time_when_due_in_future(): void
    {
        $ticket = $this->makeTicket(['due_at' => now()->addHours(5)]);

        $this->sla->evaluate($ticket);

        $ticket->refresh();
        $this->assertFalse($ticket->is_overdue);
    }

    public function test_pending_user_status_clears_overdue_flag(): void
    {
        // SupportRequest is past due but the SLA clock is paused while waiting on the user.
        $ticket = $this->makeTicket([
            'due_at' => now()->subHours(3),
            'status' => SupportRequestStatus::PendingUser->value,
            'paused_at' => now(),
        ]);

        $this->sla->evaluate($ticket);

        $ticket->refresh();
        $this->assertFalse($ticket->is_overdue);
    }

    public function test_terminal_status_clears_overdue_flag(): void
    {
        $ticket = $this->makeTicket([
            'due_at' => now()->subHours(3),
            'status' => SupportRequestStatus::Closed->value,
            'closed_at' => now(),
        ]);

        $this->sla->evaluate($ticket);

        $ticket->refresh();
        $this->assertFalse($ticket->is_overdue);
    }

    // ── autoClose ────────────────────────────────────────────────────────────

    public function test_auto_close_resolves_tickets_older_than_72_hours(): void
    {
        $old = $this->makeTicket([
            'status' => SupportRequestStatus::Resolved->value,
            'resolved_at' => now()->subHours(73),
        ]);

        $recent = $this->makeTicket([
            'status' => SupportRequestStatus::Resolved->value,
            'resolved_at' => now()->subHours(2),
        ]);

        $closed = $this->sla->autoClose();

        $this->assertSame(1, $closed);

        $this->assertSame(SupportRequestStatus::Closed->value, $old->refresh()->status->value);
        $this->assertNotNull($old->closed_at);

        $this->assertSame(SupportRequestStatus::Resolved->value, $recent->refresh()->status->value);
        $this->assertNull($recent->closed_at);
    }
}
