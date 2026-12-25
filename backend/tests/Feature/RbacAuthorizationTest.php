<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Department;
use App\Models\SupportRequest;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

/**
 * Role/ownership authorization coverage.
 *
 * Each privileged HTTP assertion lives in its own test method: Sanctum's
 * token guard caches the resolved user per application instance, so mixing
 * several bearer identities inside a single test would leak state between
 * requests and mask real decisions.
 */
class RbacAuthorizationTest extends TestCase
{
    // ── Helpers ───────────────────────────────────────────────────────────────

    private function token(User $user): string
    {
        return $user->createToken('api')->plainTextToken;
    }

    private function makeWorld(): array
    {
        $deptA = Department::factory()->create();
        $deptB = Department::factory()->create();
        $categoryA = Category::factory()->create(['department_id' => $deptA->id]);
        $categoryB = Category::factory()->create(['department_id' => $deptB->id]);

        $managerA = User::factory()->facilityServiceManager($deptA->id)->create();
        $deptA->update(['facility_service_manager_id' => $managerA->id]);

        $techA = User::factory()->technician($deptA->id)->create();
        $techB = User::factory()->technician($deptB->id)->create();
        $admin = User::factory()->admin()->create();
        $student = User::factory()->student()->create();

        $otherStudent = User::factory()->student()->create();

        // Student owns one ticket in dept A (assigned to techA) and one in dept B.
        $ticketA = SupportRequest::factory()->create([
            'student_id' => $student->id,
            'department_id' => $deptA->id,
            'category_id' => $categoryA->id,
            'assigned_to' => $techA->id,
        ]);

        $ticketB = SupportRequest::factory()->create([
            'student_id' => $otherStudent->id,
            'department_id' => $deptB->id,
            'category_id' => $categoryB->id,
            'assigned_to' => $techB->id,
        ]);

        return compact('deptA', 'deptB', 'managerA', 'techA', 'techB', 'admin', 'student', 'ticketA', 'ticketB');
    }

    // ── Role middleware on reports ──────────────────────────────────────────

    public function test_student_cannot_access_reports(): void
    {
        ['student' => $student] = $this->makeWorld();

        $this->withToken($this->token($student))->getJson('/api/reports/summary')->assertStatus(403);
    }

    public function test_technician_cannot_access_reports(): void
    {
        ['techA' => $tech] = $this->makeWorld();

        $this->withToken($this->token($tech))->getJson('/api/reports/summary')->assertStatus(403);
    }

    public function test_facility_service_manager_can_access_reports(): void
    {
        ['managerA' => $manager] = $this->makeWorld();

        $this->withToken($this->token($manager))
            ->getJson('/api/reports/summary')
            ->assertStatus(200)
            ->assertJsonStructure(['by_status', 'overdue', 'avg_resolution_hours']);
    }

    public function test_admin_can_access_reports(): void
    {
        ['admin' => $admin] = $this->makeWorld();

        $this->withToken($this->token($admin))->getJson('/api/reports/overdue')->assertStatus(200);
    }

    // ── Admin-only routes ────────────────────────────────────────────────────

    public function test_student_cannot_manage_users(): void
    {
        ['student' => $student] = $this->makeWorld();

        $this->withToken($this->token($student))->getJson('/api/admin/users')->assertStatus(403);
    }

    public function test_technician_and_facility_service_manager_cannot_manage_users(): void
    {
        // Both actors are expected to fail; running them in one method is safe
        // because every request asserts a denial.
        ['techA' => $tech, 'managerA' => $manager] = $this->makeWorld();

        $this->withToken($this->token($tech))->getJson('/api/admin/users')->assertStatus(403);
        $this->withToken($this->token($manager))->getJson('/api/admin/users')->assertStatus(403);
    }

    public function test_admin_can_list_users(): void
    {
        ['admin' => $admin] = $this->makeWorld();

        $this->withToken($this->token($admin))
            ->getJson('/api/admin/users')
            ->assertStatus(200)
            ->assertJsonStructure(['data']);
    }

    public function test_non_admin_roles_cannot_delete_tickets(): void
    {
        ['student' => $student, 'managerA' => $manager, 'ticketA' => $ticket] = $this->makeWorld();

        $this->withToken($this->token($student))
            ->deleteJson("/api/tickets/{$ticket->ticket_code}")
            ->assertStatus(403);

        $this->withToken($this->token($manager))
            ->deleteJson("/api/tickets/{$ticket->ticket_code}")
            ->assertStatus(403);

        $this->assertDatabaseHas('tickets', ['id' => $ticket->id]);
    }

    public function test_admin_delete_closes_ticket_and_audits_it(): void
    {
        ['admin' => $admin, 'ticketA' => $ticket] = $this->makeWorld();

        $this->withToken($this->token($admin))
            ->deleteJson("/api/tickets/{$ticket->ticket_code}")
            ->assertStatus(204);

        $ticket->refresh();

        // The audit trail is append-only, so deletion is an audited close:
        // the row persists, is terminal, and the action is logged.
        $this->assertSame('closed', $ticket->status->value);
        $this->assertNotNull($ticket->closed_at);

        $this->assertDatabaseHas('audit_logs', [
            'ticket_id' => $ticket->id,
            'action' => 'ticket.deleted',
        ]);
    }

    // ── SupportRequest listing scoping per role ──────────────────────────────────────

    public function test_student_only_sees_own_tickets(): void
    {
        ['student' => $student, 'ticketA' => $ticketA, 'ticketB' => $ticketB] = $this->makeWorld();

        $response = $this->withToken($this->token($student))->getJson('/api/tickets');

        $response->assertStatus(200);

        $codes = array_column($response->json('data'), 'ticket_code');

        $this->assertContains($ticketA->ticket_code, $codes);
        $this->assertNotContains($ticketB->ticket_code, $codes);
        $this->assertCount(1, $codes);
    }

    public function test_technician_only_sees_assigned_tickets(): void
    {
        ['techA' => $tech, 'ticketA' => $ticketA, 'ticketB' => $ticketB] = $this->makeWorld();

        $codes = array_column(
            $this->withToken($this->token($tech))->getJson('/api/tickets')->json('data'),
            'ticket_code'
        );

        $this->assertSame([$ticketA->ticket_code], $codes);
    }

    public function test_facility_service_manager_only_sees_own_department_tickets(): void
    {
        ['managerA' => $manager, 'ticketA' => $ticketA, 'ticketB' => $ticketB] = $this->makeWorld();

        $codes = array_column(
            $this->withToken($this->token($manager))->getJson('/api/tickets')->json('data'),
            'ticket_code'
        );

        $this->assertContains($ticketA->ticket_code, $codes);
        $this->assertNotContains($ticketB->ticket_code, $codes);
    }

    public function test_admin_sees_all_tickets(): void
    {
        ['admin' => $admin, 'ticketA' => $ticketA, 'ticketB' => $ticketB] = $this->makeWorld();

        $codes = array_column(
            $this->withToken($this->token($admin))->getJson('/api/tickets')->json('data'),
            'ticket_code'
        );

        $this->assertContains($ticketA->ticket_code, $codes);
        $this->assertContains($ticketB->ticket_code, $codes);
    }

    // ── SupportRequest detail authorization ─────────────────────────────────────────

    public function test_student_cannot_view_a_foreign_ticket(): void
    {
        ['student' => $student, 'ticketB' => $ticketB] = $this->makeWorld();

        $this->withToken($this->token($student))
            ->getJson("/api/tickets/{$ticketB->ticket_code}")
            ->assertStatus(403);
    }

    public function test_assigned_technician_can_view_ticket(): void
    {
        ['techB' => $tech, 'ticketB' => $ticketB] = $this->makeWorld();

        $this->withToken($this->token($tech))
            ->getJson("/api/tickets/{$ticketB->ticket_code}")
            ->assertStatus(200)
            ->assertJsonPath('ticket_code', $ticketB->ticket_code);
    }

    // ── Assignment route role gate ────────────────────────────────────────────

    public function test_technician_cannot_use_assignment_endpoint(): void
    {
        ['techA' => $tech, 'ticketA' => $ticket] = $this->makeWorld();

        $this->withToken($this->token($tech))
            ->postJson("/api/tickets/{$ticket->ticket_code}/assign", [
                'technician_id' => $tech->id,
            ])->assertStatus(403);
    }

    // ── Direct policy checks (role matrix) ──────────────────────────────────

    public function test_admin_role_passes_ticket_policy_gate(): void
    {
        ['admin' => $admin, 'ticketA' => $ticket] = $this->makeWorld();

        $this->assertTrue(Gate::forUser($admin)->allows('delete', $ticket));
        $this->assertTrue(Gate::forUser($admin)->allows('view', $ticket));
        $this->assertTrue(Gate::forUser($admin)->allows('assign', $ticket));
    }

    public function test_policy_denies_cross_department_facility_service_manager(): void
    {
        ['managerA' => $manager, 'ticketB' => $ticketB] = $this->makeWorld();

        $this->assertFalse(Gate::forUser($manager)->allows('view', $ticketB));
        $this->assertFalse(Gate::forUser($manager)->allows('assign', $ticketB));
        $this->assertTrue(Gate::forUser($manager)->denies('delete', $ticketB));
    }

    // ── Catalog endpoints ──────────────────────────────────────────────────

    public function test_student_can_read_catalog_departments_and_categories(): void
    {
        ['student' => $student, 'deptA' => $deptA] = $this->makeWorld();

        $this->withToken($this->token($student))
            ->getJson('/api/catalog/departments')
            ->assertStatus(200)
            ->assertJsonFragment(['id' => $deptA->id]);
    }

    public function test_student_cannot_list_technicians(): void
    {
        ['student' => $student] = $this->makeWorld();

        $this->withToken($this->token($student))
            ->getJson('/api/catalog/technicians')
            ->assertStatus(403);
    }

    public function test_facility_service_manager_can_list_technicians(): void
    {
        ['managerA' => $manager, 'deptA' => $deptA, 'techA' => $techA] = $this->makeWorld();

        $response = $this->withToken($this->token($manager))
            ->getJson("/api/catalog/technicians?department_id={$deptA->id}")
            ->assertStatus(200);

        $ids = array_column($response->json(), 'id');

        $this->assertContains($techA->id, $ids);
    }
}
