<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\TicketStatus;
use App\Models\Category;
use App\Models\Department;
use App\Models\Ticket;
use App\Models\User;
use Tests\TestCase;

class CommentPrivacyTest extends TestCase
{
    // ── Helpers ───────────────────────────────────────────────────────────────

    private function makeTicketWithStaff(): array
    {
        $dept       = Department::factory()->create();
        $category   = Category::factory()->create(['department_id' => $dept->id]);
        $student    = User::factory()->student()->create();
        $supervisor = User::factory()->supervisor($dept->id)->create();
        $tech       = User::factory()->technician($dept->id)->create();

        $dept->update(['supervisor_id' => $supervisor->id]);

        $ticket = Ticket::factory()->create([
            'student_id'    => $student->id,
            'department_id' => $dept->id,
            'category_id'   => $category->id,
            'assigned_to'   => $tech->id,
            'status'        => TicketStatus::InProgress->value,
        ]);

        return [$ticket, $student, $supervisor, $tech];
    }

    private function token(User $user): string
    {
        return $user->createToken('api')->plainTextToken;
    }

    // ── Listing privacy ──────────────────────────────────────────────────────

    public function test_owner_sees_public_comments_only(): void
    {
        [$ticket, $student, $supervisor] = $this->makeTicketWithStaff();

        $ticket->comments()->createMany([
            ['user_id' => $supervisor->id, 'message' => 'Public update.', 'is_internal' => false],
            ['user_id' => $supervisor->id, 'message' => 'Internal note.', 'is_internal' => true],
        ]);

        $response = $this->withToken($this->token($student))
            ->getJson("/api/tickets/{$ticket->ticket_code}/comments");

        $response->assertStatus(200)
                 ->assertJsonCount(1)
                 ->assertJsonMissing(['message' => 'Internal note.'])
                 ->assertJsonFragment(['message' => 'Public update.']);
    }

    public function test_other_student_cannot_list_comments(): void
    {
        [$ticket, , , ] = $this->makeTicketWithStaff();
        $stranger = User::factory()->student()->create();

        $this->withToken($this->token($stranger))
            ->getJson("/api/tickets/{$ticket->ticket_code}/comments")
            ->assertStatus(403);
    }

    public function test_same_department_technician_can_list_comments(): void
    {
        [$ticket, , , ] = $this->makeTicketWithStaff();
        $deptTech = User::factory()->technician($ticket->department_id)->create();

        $this->withToken($this->token($deptTech))
            ->getJson("/api/tickets/{$ticket->ticket_code}/comments")
            ->assertStatus(200);
    }

    // ── Internal notes ────────────────────────────────────────────────────────

    public function test_staff_can_post_internal_notes(): void
    {
        [$ticket, , $supervisor] = $this->makeTicketWithStaff();

        $this->withToken($this->token($supervisor))
            ->postJson("/api/tickets/{$ticket->ticket_code}/comments", [
                'message'     => 'Root cause found in switch rack.',
                'is_internal' => true,
            ])->assertStatus(201)
              ->assertJsonPath('is_internal', true);

        $this->assertDatabaseHas('ticket_comments', [
            'ticket_id'   => $ticket->id,
            'message'     => 'Root cause found in switch rack.',
            'is_internal' => true,
        ]);
    }

    public function test_student_comment_is_never_internal_even_when_requested(): void
    {
        [$ticket, $student] = $this->makeTicketWithStaff();

        $this->withToken($this->token($student))
            ->postJson("/api/tickets/{$ticket->ticket_code}/comments", [
                'message'     => 'Still broken this morning.',
                'is_internal' => true,
            ])->assertStatus(201)
              ->assertJsonPath('is_internal', false);

        $this->assertDatabaseHas('ticket_comments', [
            'ticket_id'   => $ticket->id,
            'user_id'     => $student->id,
            'is_internal' => false,
        ]);
    }

    public function test_student_cannot_comment_on_closed_ticket(): void
    {
        [$ticket, $student, , ] = $this->makeTicketWithStaff();
        $ticket->update(['status' => TicketStatus::Closed->value, 'closed_at' => now()]);

        $this->withToken($this->token($student))
            ->postJson("/api/tickets/{$ticket->ticket_code}/comments", [
                'message' => 'Late comment.',
            ])->assertStatus(422)
              ->assertJsonValidationErrors(['message']);
    }

    public function test_unauthenticated_user_cannot_list_comments(): void
    {
        [$ticket, , , ] = $this->makeTicketWithStaff();

        $this->getJson("/api/tickets/{$ticket->ticket_code}/comments")
             ->assertStatus(401);
    }
}
