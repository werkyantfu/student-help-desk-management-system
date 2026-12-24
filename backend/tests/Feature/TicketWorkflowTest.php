<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\TicketStatus;
use App\Models\Category;
use App\Models\Department;
use App\Models\Ticket;
use App\Models\User;
use Tests\TestCase;

class TicketWorkflowTest extends TestCase
{
    // ── Helpers ───────────────────────────────────────────────────────────────

    private function createDeptWithSupervisorAndTech(): array
    {
        $dept       = Department::factory()->create();
        $supervisor = User::factory()->supervisor($dept->id)->create();
        $tech       = User::factory()->technician($dept->id)->create();

        $dept->update(['supervisor_id' => $supervisor->id]);

        return [$dept, $supervisor, $tech];
    }

    private function createOpenTicket(int $studentId, int $deptId, int $categoryId): Ticket
    {
        return Ticket::factory()->create([
            'student_id'    => $studentId,
            'department_id' => $deptId,
            'category_id'   => $categoryId,
            'status'        => TicketStatus::Open->value,
        ]);
    }

    // ── Status transitions ────────────────────────────────────────────────────

    public function test_supervisor_can_transition_open_to_assigned(): void
    {
        [$dept, $supervisor, $tech] = $this->createDeptWithSupervisorAndTech();
        $category = Category::factory()->create(['department_id' => $dept->id]);
        $student  = User::factory()->student()->create();
        $ticket   = $this->createOpenTicket($student->id, $dept->id, $category->id);
        $token    = $supervisor->createToken('api')->plainTextToken;

        // First assign a technician so status can move to assigned
        $this->withToken($token)->postJson("/api/tickets/{$ticket->ticket_code}/assign", [
            'technician_id' => $tech->id,
        ])->assertStatus(200);

        $ticket->refresh();
        $this->assertSame(TicketStatus::Assigned->value, $ticket->status->value);
    }

    public function test_technician_can_transition_assigned_to_in_progress(): void
    {
        [$dept, $supervisor, $tech] = $this->createDeptWithSupervisorAndTech();
        $category = Category::factory()->create(['department_id' => $dept->id]);
        $student  = User::factory()->student()->create();

        $ticket = Ticket::factory()->create([
            'student_id'    => $student->id,
            'department_id' => $dept->id,
            'category_id'   => $category->id,
            'status'        => TicketStatus::Assigned->value,
            'assigned_to'   => $tech->id,
        ]);

        $token = $tech->createToken('api')->plainTextToken;

        $this->withToken($token)->patchJson("/api/tickets/{$ticket->ticket_code}/status", [
            'status' => 'in_progress',
        ])->assertStatus(200)
          ->assertJsonPath('status', 'in_progress');
    }

    public function test_invalid_transition_returns_422(): void
    {
        [$dept, $supervisor, $tech] = $this->createDeptWithSupervisorAndTech();
        $category = Category::factory()->create(['department_id' => $dept->id]);
        $student  = User::factory()->student()->create();

        // Open → in_progress is NOT a valid transition (must go open→assigned first)
        $ticket = $this->createOpenTicket($student->id, $dept->id, $category->id);
        $token  = $supervisor->createToken('api')->plainTextToken;

        $this->withToken($token)->patchJson("/api/tickets/{$ticket->ticket_code}/status", [
            'status' => 'in_progress',
        ])->assertStatus(422)
          ->assertJsonValidationErrors(['status']);
    }

    public function test_resolved_at_set_when_ticket_resolved(): void
    {
        [$dept, $supervisor, $tech] = $this->createDeptWithSupervisorAndTech();
        $category = Category::factory()->create(['department_id' => $dept->id]);
        $student  = User::factory()->student()->create();

        $ticket = Ticket::factory()->create([
            'student_id'    => $student->id,
            'department_id' => $dept->id,
            'category_id'   => $category->id,
            'status'        => TicketStatus::InProgress->value,
            'assigned_to'   => $tech->id,
        ]);

        $token = $tech->createToken('api')->plainTextToken;

        $this->withToken($token)->patchJson("/api/tickets/{$ticket->ticket_code}/status", [
            'status' => 'resolved',
        ])->assertStatus(200);

        $ticket->refresh();
        $this->assertNotNull($ticket->resolved_at);
        $this->assertSame(TicketStatus::Resolved->value, $ticket->status->value);
    }

    public function test_closed_at_set_when_ticket_closed(): void
    {
        [$dept, $supervisor] = $this->createDeptWithSupervisorAndTech();
        $category = Category::factory()->create(['department_id' => $dept->id]);
        $student  = User::factory()->student()->create();

        $ticket = Ticket::factory()->create([
            'student_id'    => $student->id,
            'department_id' => $dept->id,
            'category_id'   => $category->id,
            'status'        => TicketStatus::Resolved->value,
            'resolved_at'   => now(),
        ]);

        $token = $supervisor->createToken('api')->plainTextToken;

        $this->withToken($token)->patchJson("/api/tickets/{$ticket->ticket_code}/status", [
            'status' => 'closed',
        ])->assertStatus(200);

        $ticket->refresh();
        $this->assertNotNull($ticket->closed_at);
    }

    public function test_paused_at_set_when_pending_user(): void
    {
        [$dept, $supervisor, $tech] = $this->createDeptWithSupervisorAndTech();
        $category = Category::factory()->create(['department_id' => $dept->id]);
        $student  = User::factory()->student()->create();

        $ticket = Ticket::factory()->create([
            'student_id'    => $student->id,
            'department_id' => $dept->id,
            'category_id'   => $category->id,
            'status'        => TicketStatus::InProgress->value,
            'assigned_to'   => $tech->id,
        ]);

        $token = $tech->createToken('api')->plainTextToken;

        $this->withToken($token)->patchJson("/api/tickets/{$ticket->ticket_code}/status", [
            'status' => 'pending_user',
        ])->assertStatus(200);

        $ticket->refresh();
        $this->assertNotNull($ticket->paused_at);
    }

    // ── Reopen ────────────────────────────────────────────────────────────────

    public function test_student_can_reopen_resolved_ticket(): void
    {
        $dept     = Department::factory()->create();
        $category = Category::factory()->create(['department_id' => $dept->id]);
        $student  = User::factory()->student()->create();

        $ticket = Ticket::factory()->create([
            'student_id'    => $student->id,
            'department_id' => $dept->id,
            'category_id'   => $category->id,
            'status'        => TicketStatus::Resolved->value,
            'resolved_at'   => now(),
        ]);

        $token = $student->createToken('api')->plainTextToken;

        $this->withToken($token)->postJson("/api/tickets/{$ticket->ticket_code}/reopen", [
            'reason' => 'Issue came back after 2 hours.',
        ])->assertStatus(200)
          ->assertJsonPath('status', 'reopened');

        $ticket->refresh();
        $this->assertNull($ticket->resolved_at);
    }

    public function test_student_cannot_reopen_in_progress_ticket(): void
    {
        $dept     = Department::factory()->create();
        $category = Category::factory()->create(['department_id' => $dept->id]);
        $student  = User::factory()->student()->create();
        $tech     = User::factory()->technician($dept->id)->create();

        $ticket = Ticket::factory()->create([
            'student_id'    => $student->id,
            'department_id' => $dept->id,
            'category_id'   => $category->id,
            'status'        => TicketStatus::InProgress->value,
            'assigned_to'   => $tech->id,
        ]);

        $token = $student->createToken('api')->plainTextToken;

        $this->withToken($token)->postJson("/api/tickets/{$ticket->ticket_code}/reopen", [
            'reason' => 'Not resolved yet.',
        ])->assertStatus(422)
          ->assertJsonValidationErrors(['reason']);
    }

    public function test_student_cannot_reopen_another_students_ticket(): void
    {
        $dept     = Department::factory()->create();
        $category = Category::factory()->create(['department_id' => $dept->id]);
        $owner    = User::factory()->student()->create();
        $other    = User::factory()->student()->create();

        $ticket = Ticket::factory()->create([
            'student_id'    => $owner->id,
            'department_id' => $dept->id,
            'category_id'   => $category->id,
            'status'        => TicketStatus::Resolved->value,
            'resolved_at'   => now(),
        ]);

        $token = $other->createToken('api')->plainTextToken;

        $this->withToken($token)->postJson("/api/tickets/{$ticket->ticket_code}/reopen", [
            'reason' => 'Not mine but trying.',
        ])->assertStatus(422)
          ->assertJsonValidationErrors(['reason']);
    }

    // ── Assignment ────────────────────────────────────────────────────────────

    public function test_cannot_assign_non_technician(): void
    {
        [$dept, $supervisor] = $this->createDeptWithSupervisorAndTech();
        $category = Category::factory()->create(['department_id' => $dept->id]);
        $student  = User::factory()->student()->create();
        $ticket   = $this->createOpenTicket($student->id, $dept->id, $category->id);
        $token    = $supervisor->createToken('api')->plainTextToken;

        // Try to assign the student themselves
        $this->withToken($token)->postJson("/api/tickets/{$ticket->ticket_code}/assign", [
            'technician_id' => $student->id,
        ])->assertStatus(422)
          ->assertJsonValidationErrors(['technician_id']);
    }

    public function test_supervisor_cannot_assign_technician_from_other_department(): void
    {
        [$dept1, $supervisor] = $this->createDeptWithSupervisorAndTech();
        $dept2    = Department::factory()->create();
        $techOther = User::factory()->technician($dept2->id)->create();

        $category = Category::factory()->create(['department_id' => $dept1->id]);
        $student  = User::factory()->student()->create();
        $ticket   = $this->createOpenTicket($student->id, $dept1->id, $category->id);
        $token    = $supervisor->createToken('api')->plainTextToken;

        $this->withToken($token)->postJson("/api/tickets/{$ticket->ticket_code}/assign", [
            'technician_id' => $techOther->id,
        ])->assertStatus(422)
          ->assertJsonValidationErrors(['technician_id']);
    }

    // ── Feedback ──────────────────────────────────────────────────────────────

    public function test_student_can_submit_feedback_on_resolved_ticket(): void
    {
        $dept     = Department::factory()->create();
        $category = Category::factory()->create(['department_id' => $dept->id]);
        $student  = User::factory()->student()->create();

        $ticket = Ticket::factory()->create([
            'student_id'    => $student->id,
            'department_id' => $dept->id,
            'category_id'   => $category->id,
            'status'        => TicketStatus::Resolved->value,
            'resolved_at'   => now(),
        ]);

        $token = $student->createToken('api')->plainTextToken;

        $this->withToken($token)->postJson("/api/tickets/{$ticket->ticket_code}/feedback", [
            'rating'  => 5,
            'comment' => 'Great support!',
        ])->assertStatus(201)
          ->assertJsonPath('rating', 5);
    }

    public function test_feedback_rejected_on_open_ticket(): void
    {
        $dept     = Department::factory()->create();
        $category = Category::factory()->create(['department_id' => $dept->id]);
        $student  = User::factory()->student()->create();
        $ticket   = $this->createOpenTicket($student->id, $dept->id, $category->id);
        $token    = $student->createToken('api')->plainTextToken;

        $this->withToken($token)->postJson("/api/tickets/{$ticket->ticket_code}/feedback", [
            'rating' => 4,
        ])->assertStatus(422)
          ->assertJsonValidationErrors(['rating']);
    }
}
