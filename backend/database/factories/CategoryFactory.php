<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\Priority;
use App\Models\Category;
use App\Models\Department;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Category>
 */
class CategoryFactory extends Factory
{
    protected $model = Category::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'department_id'    => Department::factory(),
            'name'             => $this->faker->unique()->words(3, true),
            'default_priority' => Priority::Medium->value,
            'sla_hours'        => 8,
            'is_active'        => true,
        ];
    }
}
