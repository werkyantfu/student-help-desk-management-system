<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthTest extends TestCase
{
    // ── Registration ──────────────────────────────────────────────────────────

    public function test_student_can_register(): void
    {
        $response = $this->postJson('/api/auth/register', [
            'university_id'         => 'STU-TEST-01',
            'full_name'             => 'Test Student',
            'email'                 => 'student@test.com',
            'password'              => 'Password@1',
            'password_confirmation' => 'Password@1',
        ]);

        $response->assertStatus(201)
                 ->assertJsonStructure(['user' => ['id', 'university_id', 'full_name', 'email', 'role', 'department_id', 'is_active'], 'token'])
                 ->assertJsonPath('user.role', 'student')
                 ->assertJson(['user' => ['is_active' => true]]);
    }

    public function test_registration_always_creates_student_role(): void
    {
        // Even if a client submits role=admin, they must get student back.
        $response = $this->postJson('/api/auth/register', [
            'university_id'         => 'STU-TEST-02',
            'full_name'             => 'Hacker',
            'email'                 => 'hacker@test.com',
            'password'              => 'Password@1',
            'password_confirmation' => 'Password@1',
            'role'                  => 'admin',  // should be ignored
        ]);

        $response->assertStatus(201)
                 ->assertJsonPath('user.role', 'student');
    }

    public function test_registration_requires_unique_email(): void
    {
        User::factory()->create(['email' => 'dup@test.com']);

        $this->postJson('/api/auth/register', [
            'university_id'         => 'STU-TEST-03',
            'full_name'             => 'Dup',
            'email'                 => 'dup@test.com',
            'password'              => 'Password@1',
            'password_confirmation' => 'Password@1',
        ])->assertStatus(422)->assertJsonValidationErrors(['email']);
    }

    // ── Login ─────────────────────────────────────────────────────────────────

    public function test_user_can_login_with_email(): void
    {
        $user = User::factory()->create([
            'email'    => 'login@test.com',
            'password' => Hash::make('Password@1'),
        ]);

        $response = $this->postJson('/api/auth/login', [
            'login'    => 'login@test.com',
            'password' => 'Password@1',
        ]);

        $response->assertStatus(200)
                 ->assertJsonStructure(['user', 'token'])
                 ->assertJsonPath('user.id', $user->id);
    }

    public function test_user_can_login_with_university_id(): void
    {
        $user = User::factory()->create([
            'university_id' => 'UNIV-999',
            'password'      => Hash::make('Password@1'),
        ]);

        $response = $this->postJson('/api/auth/login', [
            'login'    => 'UNIV-999',
            'password' => 'Password@1',
        ]);

        $response->assertStatus(200)
                 ->assertJsonPath('user.university_id', 'UNIV-999');
    }

    public function test_login_fails_with_wrong_password(): void
    {
        User::factory()->create(['email' => 'x@test.com', 'password' => Hash::make('Password@1')]);

        $this->postJson('/api/auth/login', ['login' => 'x@test.com', 'password' => 'wrong'])
             ->assertStatus(401)
             ->assertJsonPath('message', 'Invalid credentials.');
    }

    public function test_inactive_user_cannot_login(): void
    {
        User::factory()->inactive()->create([
            'email'    => 'inactive@test.com',
            'password' => Hash::make('Password@1'),
        ]);

        $this->postJson('/api/auth/login', ['login' => 'inactive@test.com', 'password' => 'Password@1'])
             ->assertStatus(403)
             ->assertJsonPath('message', 'Account is deactivated.');
    }

    // ── /me ───────────────────────────────────────────────────────────────────

    public function test_me_returns_current_user(): void
    {
        $user  = User::factory()->create();
        $token = $user->createToken('api')->plainTextToken;

        $this->withToken($token)
             ->getJson('/api/auth/me')
             ->assertStatus(200)
             ->assertJsonPath('user.id', $user->id)
             ->assertJsonStructure(['user' => ['id', 'university_id', 'full_name', 'email', 'role', 'department_id', 'is_active']]);
    }

    public function test_me_requires_authentication(): void
    {
        $this->getJson('/api/auth/me')->assertStatus(401);
    }

    // ── is_active enforcement on authenticated routes ─────────────────────────

    public function test_deactivated_user_cannot_access_me(): void
    {
        $user  = User::factory()->inactive()->create();
        $token = $user->createToken('api')->plainTextToken;

        $this->withToken($token)
             ->getJson('/api/auth/me')
             ->assertStatus(403);
    }

    // ── Logout ────────────────────────────────────────────────────────────────

    public function test_user_can_logout(): void
    {
        $user  = User::factory()->create();
        $token = $user->createToken('api')->plainTextToken;

        $this->withToken($token)
             ->postJson('/api/auth/logout')
             ->assertStatus(200)
             ->assertJsonPath('message', 'Logged out successfully.');

        // Confirm the token was actually deleted from the database.
        $this->assertDatabaseMissing('personal_access_tokens', [
            'tokenable_id'   => $user->id,
            'tokenable_type' => User::class,
        ]);
    }
}
