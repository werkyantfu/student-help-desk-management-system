<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected $model = User::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'university_id' => strtoupper($this->faker->unique()->bothify('??-####')),
            'full_name'     => $this->faker->name(),
            'email'         => $this->faker->unique()->safeEmail(),
            'password'      => Hash::make('Password@1'),
            'role'          => Role::Student->value,
            'is_active'     => true,
            'department_id' => null,
        ];
    }

    public function student(): static
    {
        return $this->state(['role' => Role::Student->value, 'department_id' => null]);
    }

    public function technician(int $departmentId): static
    {
        return $this->state(['role' => Role::Technician->value, 'department_id' => $departmentId]);
    }

    public function supervisor(int $departmentId): static
    {
        return $this->state(['role' => Role::Supervisor->value, 'department_id' => $departmentId]);
    }

    public function admin(): static
    {
        return $this->state(['role' => Role::Admin->value, 'department_id' => null]);
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }
}
