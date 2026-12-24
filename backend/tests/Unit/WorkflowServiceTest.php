<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Enums\TicketStatus;
use App\Models\Category;
use App\Models\Department;
use App\Models\Ticket;
use App\Models\User;
use App\Services\WorkflowService;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;
use Tests\TestCase;

class WorkflowServiceTest extends TestCase
{
    private WorkflowService $workflow;

    protected function setUp(): void
    {
        parent::setUp();
        $this->workflow = app(WorkflowService::class);
    }

    private function makeTicket(TicketStatus $status, ?int $assignedTo = null): Ticket
    {
        $dept     = Department::factory()->create();
        $category = Category::factory()->create(['department_id' => $dept->id]);
        $student  = User::factory()->student()->create();

        return Ticket::factory()->create([
            'student_id'    => $student->id,
            'department_id' => $dept->id,
            'category_id'   => $category->id,
            'status'        => $status->value,
            'assigned_to'   => $assignedTo,
        ]);
    }

    // ── Transition ────────────────────────────────────────────────────────────

    public function test_valid_transition_persists(): void
    {
        $dept  = Department::factory()->create();
        $tech  = User::factory()->technician($dept->id)->create();
        $actor = User::factory()->supervisor($dept->id)->create();
        $cat   = Category::factory()->create(['department_id' => $dept->id]);
        $stu   = User::factory()->student()->create();

        $ticket = Ticket::factory()->create([
            'student_id'    => $stu->id,
            'department_id' => $dept->id,
            'category_id'   => $cat->id,
            'status'        => TicketStatus::Assigned->value,
            'assigned_to'   => $tech->id,
        ]);

        $this->workflow->transition($ticket, TicketStatus::InProgress, $actor);

        $this->assertSame(TicketStatus::InProgress, $ticket->status);
        $this->assertDatabaseHas('tickets', ['id' => $ticket->id, 'status' => 'in_progress']);
    }

    public function test_invalid_transition_throws(): void
    {
        $ticket = $this->makeTicket(TicketStatus::Open);
        $actor  = User::factory()->admin()->create();

        $this->expectException(UnprocessableEntityHttpException::class);

        // Open → Closed is not permitted
        $this->workflow->transition($ticket, TicketStatus::Closed, $actor);
    }

    public function test_resolved_at_set_on_resolve(): void
    {
        $dept  = Department::factory()->create();
        $tech  = User::factory()->technician($dept->id)->create();
        $actor = User::factory()->supervisor($dept->id)->create();
        $cat   = Category::factory()->create(['department_id' => $dept->id]);
        $stu   = User::factory()->student()->create();

        $ticket = Ticket::factory()->create([
            'student_id'    => $stu->id,
            'department_id' => $dept->id,
            'category_id'   => $cat->id,
            'status'        => TicketStatus::InProgress->value,
            'assigned_to'   => $tech->id,
        ]);

        $this->workflow->transition($ticket, TicketStatus::Resolved, $actor);

        $ticket->refresh();
        $this->assertNotNull($ticket->resolved_at);
    }

    public function test_paused_at_set_on_pending_user(): void
    {
        $dept  = Department::factory()->create();
        $tech  = User::factory()->technician($dept->id)->create();
        $actor = User::factory()->supervisor($dept->id)->create();
        $cat   = Category::factory()->create(['department_id' => $dept->id]);
        $stu   = User::factory()->student()->create();

        $ticket = Ticket::factory()->create([
            'student_id'    => $stu->id,
            'department_id' => $dept->id,
            'category_id'   => $cat->id,
            'status'        => TicketStatus::InProgress->value,
            'assigned_to'   => $tech->id,
        ]);

        $this->workflow->transition($ticket, TicketStatus::PendingUser, $actor);

        $ticket->refresh();
        $this->assertNotNull($ticket->paused_at);
    }

    public function test_audit_log_created_on_transition(): void
    {
        $dept  = Department::factory()->create();
        $tech  = User::factory()->technician($dept->id)->create();
        $actor = User::factory()->supervisor($dept->id)->create();
        $cat   = Category::factory()->create(['department_id' => $dept->id]);
        $stu   = User::factory()->student()->create();

        $ticket = Ticket::factory()->create([
            'student_id'    => $stu->id,
            'department_id' => $dept->id,
            'category_id'   => $cat->id,
            'status'        => TicketStatus::InProgress->value,
            'assigned_to'   => $tech->id,
        ]);

        $this->workflow->transition($ticket, TicketStatus::Resolved, $actor);

        $this->assertDatabaseHas('audit_logs', [
            'ticket_id'   => $ticket->id,
            'action'      => 'status.resolved',
            'actor_id'    => $actor->id,
        ]);
    }

    // ── Assign ────────────────────────────────────────────────────────────────

    public function test_assign_sets_assigned_to_and_promotes_status(): void
    {
        $dept  = Department::factory()->create();
        $tech  = User::factory()->technician($dept->id)->create();
        $actor = User::factory()->supervisor($dept->id)->create();
        $ticket = $this->makeTicket(TicketStatus::Open);

        $this->workflow->assign($ticket, $tech, $actor);

        $this->assertSame($tech->id, $ticket->assigned_to);
        $this->assertSame(TicketStatus::Assigned, $ticket->status);
    }

    // ── Reopen ────────────────────────────────────────────────────────────────

    public function test_reopen_clears_resolved_at(): void
    {
        $dept    = Department::factory()->create();
        $cat     = Category::factory()->create(['department_id' => $dept->id]);
        $student = User::factory()->student()->create();

        $ticket = Ticket::factory()->create([
            'student_id'    => $student->id,
            'department_id' => $dept->id,
            'category_id'   => $cat->id,
            'status'        => TicketStatus::Resolved->value,
            'resolved_at'   => now(),
        ]);

        $this->workflow->reopen($ticket, $student, 'Issue returned.');

        $ticket->refresh();
        $this->assertNull($ticket->resolved_at);
        $this->assertSame(TicketStatus::Reopened, $ticket->status);
    }
}
