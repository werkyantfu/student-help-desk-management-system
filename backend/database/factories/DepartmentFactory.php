<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Department;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Department>
 */
class DepartmentFactory extends Factory
{
    protected $model = Department::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name'          => $this->faker->unique()->words(2, true),
            'code'          => strtoupper($this->faker->unique()->bothify('??##')),
            'supervisor_id' => null,
            'is_active'     => true,
        ];
    }
}
