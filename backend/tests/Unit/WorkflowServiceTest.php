<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Enums\SupportRequestStatus;
use App\Models\Category;
use App\Models\Department;
use App\Models\SupportRequest;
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

    private function makeTicket(SupportRequestStatus $status, ?int $assignedTo = null): SupportRequest
    {
        $dept = Department::factory()->create();
        $category = Category::factory()->create(['department_id' => $dept->id]);
        $student = User::factory()->student()->create();

        return SupportRequest::factory()->create([
            'student_id' => $student->id,
            'department_id' => $dept->id,
            'category_id' => $category->id,
            'status' => $status->value,
            'assigned_to' => $assignedTo,
        ]);
    }

    // ── Transition ────────────────────────────────────────────────────────────

    public function test_valid_transition_persists(): void
    {
        $dept = Department::factory()->create();
        $tech = User::factory()->technician($dept->id)->create();
        $actor = User::factory()->facilityServiceManager($dept->id)->create();
        $cat = Category::factory()->create(['department_id' => $dept->id]);
        $stu = User::factory()->student()->create();

        $ticket = SupportRequest::factory()->create([
            'student_id' => $stu->id,
            'department_id' => $dept->id,
            'category_id' => $cat->id,
            'status' => SupportRequestStatus::Assigned->value,
            'assigned_to' => $tech->id,
        ]);

        $this->workflow->transition($ticket, SupportRequestStatus::InProgress, $actor);

        $this->assertSame(SupportRequestStatus::InProgress, $ticket->status);
        $this->assertDatabaseHas('tickets', ['id' => $ticket->id, 'status' => 'in_progress']);
    }

    public function test_invalid_transition_throws(): void
    {
        $ticket = $this->makeTicket(SupportRequestStatus::Open);
        $actor = User::factory()->admin()->create();

        $this->expectException(UnprocessableEntityHttpException::class);

        // Open → Closed is not permitted
        $this->workflow->transition($ticket, SupportRequestStatus::Closed, $actor);
    }

    public function test_resolved_at_set_on_resolve(): void
    {
        $dept = Department::factory()->create();
        $tech = User::factory()->technician($dept->id)->create();
        $actor = User::factory()->facilityServiceManager($dept->id)->create();
        $cat = Category::factory()->create(['department_id' => $dept->id]);
        $stu = User::factory()->student()->create();

        $ticket = SupportRequest::factory()->create([
            'student_id' => $stu->id,
            'department_id' => $dept->id,
            'category_id' => $cat->id,
            'status' => SupportRequestStatus::InProgress->value,
            'assigned_to' => $tech->id,
        ]);

        $this->workflow->transition($ticket, SupportRequestStatus::Resolved, $actor);

        $ticket->refresh();
        $this->assertNotNull($ticket->resolved_at);
    }

    public function test_paused_at_set_on_pending_user(): void
    {
        $dept = Department::factory()->create();
        $tech = User::factory()->technician($dept->id)->create();
        $actor = User::factory()->facilityServiceManager($dept->id)->create();
        $cat = Category::factory()->create(['department_id' => $dept->id]);
        $stu = User::factory()->student()->create();

        $ticket = SupportRequest::factory()->create([
            'student_id' => $stu->id,
            'department_id' => $dept->id,
            'category_id' => $cat->id,
            'status' => SupportRequestStatus::InProgress->value,
            'assigned_to' => $tech->id,
        ]);

        $this->workflow->transition($ticket, SupportRequestStatus::PendingUser, $actor);

        $ticket->refresh();
        $this->assertNotNull($ticket->paused_at);
    }

    public function test_audit_log_created_on_transition(): void
    {
        $dept = Department::factory()->create();
        $tech = User::factory()->technician($dept->id)->create();
        $actor = User::factory()->facilityServiceManager($dept->id)->create();
        $cat = Category::factory()->create(['department_id' => $dept->id]);
        $stu = User::factory()->student()->create();

        $ticket = SupportRequest::factory()->create([
            'student_id' => $stu->id,
            'department_id' => $dept->id,
            'category_id' => $cat->id,
            'status' => SupportRequestStatus::InProgress->value,
            'assigned_to' => $tech->id,
        ]);

        $this->workflow->transition($ticket, SupportRequestStatus::Resolved, $actor);

        $this->assertDatabaseHas('audit_logs', [
            'ticket_id' => $ticket->id,
            'action' => 'status.resolved',
            'actor_id' => $actor->id,
        ]);
    }

    // ── Assign ────────────────────────────────────────────────────────────────

    public function test_assign_sets_assigned_to_and_promotes_status(): void
    {
        $dept = Department::factory()->create();
        $tech = User::factory()->technician($dept->id)->create();
        $actor = User::factory()->facilityServiceManager($dept->id)->create();
        $ticket = $this->makeTicket(SupportRequestStatus::Open);

        $this->workflow->assign($ticket, $tech, $actor);

        $this->assertSame($tech->id, $ticket->assigned_to);
        $this->assertSame(SupportRequestStatus::Assigned, $ticket->status);
    }

    // ── Reopen ────────────────────────────────────────────────────────────────

    public function test_reopen_clears_resolved_at(): void
    {
        $dept = Department::factory()->create();
        $cat = Category::factory()->create(['department_id' => $dept->id]);
        $student = User::factory()->student()->create();

        $ticket = SupportRequest::factory()->create([
            'student_id' => $student->id,
            'department_id' => $dept->id,
            'category_id' => $cat->id,
            'status' => SupportRequestStatus::Resolved->value,
            'resolved_at' => now(),
        ]);

        $this->workflow->reopen($ticket, $student, 'Issue returned.');

        $ticket->refresh();
        $this->assertNull($ticket->resolved_at);
        $this->assertSame(SupportRequestStatus::Reopened, $ticket->status);
    }
}
