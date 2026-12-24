<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Department;
use App\Models\User;
use Tests\TestCase;

class TicketCreationTest extends TestCase
{
    // ── Setup helpers ─────────────────────────────────────────────────────────

    private function makeStudentWithToken(): array
    {
        $student = User::factory()->student()->create();

        return [$student, $student->createToken('api')->plainTextToken];
    }

    private function makeDeptAndCategory(): array
    {
        $dept     = Department::factory()->create();
        $category = Category::factory()->create(['department_id' => $dept->id]);

        return [$dept, $category];
    }

    // ── Happy path ────────────────────────────────────────────────────────────

    public function test_student_can_create_ticket(): void
    {
        [, $token] = $this->makeStudentWithToken();
        [$dept, $category] = $this->makeDeptAndCategory();

        $response = $this->withToken($token)->postJson('/api/tickets', [
            'department_id' => $dept->id,
            'category_id'   => $category->id,
            'title'         => 'Network is down',
            'description'   => 'Cannot connect to campus Wi-Fi.',
            'building_room' => 'Block A Room 101',
        ]);

        $response->assertStatus(201)
                 ->assertJsonStructure(['ticket_code', 'status', 'due_at', 'student_id'])
                 ->assertJsonPath('status', 'open');

        // Code must match the KIOT-YYYY-NNNN pattern
        $this->assertMatchesRegularExpression(
            '/^KIOT-\d{4}-\d{4,}$/',
            $response->json('ticket_code')
        );
    }

    public function test_ticket_code_increments_per_year(): void
    {
        [, $token] = $this->makeStudentWithToken();
        [$dept, $cat] = $this->makeDeptAndCategory();

        $payload = [
            'department_id' => $dept->id,
            'category_id'   => $cat->id,
            'title'         => 'Issue A',
            'description'   => 'Desc.',
            'building_room' => 'Block B',
        ];

        $r1 = $this->withToken($token)->postJson('/api/tickets', $payload);
        $r2 = $this->withToken($token)->postJson('/api/tickets', $payload);

        $r1->assertStatus(201);
        $r2->assertStatus(201);

        $n1 = (int) substr($r1->json('ticket_code'), -4);
        $n2 = (int) substr($r2->json('ticket_code'), -4);

        $this->assertSame($n1 + 1, $n2);
    }

    // ── Validation ────────────────────────────────────────────────────────────

    public function test_category_must_belong_to_department(): void
    {
        [, $token] = $this->makeStudentWithToken();

        $dept1    = Department::factory()->create();
        $dept2    = Department::factory()->create();
        $category = Category::factory()->create(['department_id' => $dept2->id]);

        $this->withToken($token)->postJson('/api/tickets', [
            'department_id' => $dept1->id,  // wrong dept
            'category_id'   => $category->id,
            'title'         => 'Test',
            'description'   => 'Desc.',
            'building_room' => 'Block A',
        ])->assertStatus(422)
          ->assertJsonValidationErrors(['category_id']);
    }

    public function test_inactive_department_is_rejected(): void
    {
        [, $token] = $this->makeStudentWithToken();

        $dept     = Department::factory()->create(['is_active' => false]);
        $category = Category::factory()->create(['department_id' => $dept->id]);

        $this->withToken($token)->postJson('/api/tickets', [
            'department_id' => $dept->id,
            'category_id'   => $category->id,
            'title'         => 'Test',
            'description'   => 'Desc.',
            'building_room' => 'Block A',
        ])->assertStatus(422)
          ->assertJsonValidationErrors(['department_id']);
    }

    public function test_inactive_category_is_rejected(): void
    {
        [, $token] = $this->makeStudentWithToken();

        $dept     = Department::factory()->create();
        $category = Category::factory()->create(['department_id' => $dept->id, 'is_active' => false]);

        $this->withToken($token)->postJson('/api/tickets', [
            'department_id' => $dept->id,
            'category_id'   => $category->id,
            'title'         => 'Test',
            'description'   => 'Desc.',
            'building_room' => 'Block A',
        ])->assertStatus(422)
          ->assertJsonValidationErrors(['category_id']);
    }

    public function test_non_student_cannot_create_ticket(): void
    {
        $dept     = Department::factory()->create();
        $tech     = User::factory()->technician($dept->id)->create();
        $token    = $tech->createToken('api')->plainTextToken;
        $category = Category::factory()->create(['department_id' => $dept->id]);

        $this->withToken($token)->postJson('/api/tickets', [
            'department_id' => $dept->id,
            'category_id'   => $category->id,
            'title'         => 'Test',
            'description'   => 'Desc.',
            'building_room' => 'Block A',
        ])->assertStatus(403);
    }

    public function test_unauthenticated_user_cannot_create_ticket(): void
    {
        $dept     = Department::factory()->create();
        $category = Category::factory()->create(['department_id' => $dept->id]);

        $this->postJson('/api/tickets', [
            'department_id' => $dept->id,
            'category_id'   => $category->id,
            'title'         => 'Test',
            'description'   => 'Desc.',
            'building_room' => 'Block A',
        ])->assertStatus(401);
    }
}
