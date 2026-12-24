<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\Priority;
use App\Enums\TicketStatus;
use App\Models\Category;
use App\Models\Department;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Ticket>
 */
class TicketFactory extends Factory
{
    protected $model = Ticket::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $year = now()->year;
        static $seq = 0;
        $seq++;

        return [
            'ticket_code'   => sprintf('KIOT-%04d-%04d', $year, $seq),
            'student_id'    => User::factory()->student(),
            'department_id' => Department::factory(),
            'category_id'   => Category::factory(),
            'assigned_to'   => null,
            'title'         => $this->faker->sentence(6),
            'description'   => $this->faker->paragraph(),
            'building_room' => 'Block ' . $this->faker->buildingNumber(),
            'priority'      => Priority::Medium->value,
            'status'        => TicketStatus::Open->value,
            'due_at'        => now()->addHours(8),
            'is_overdue'    => false,
        ];
    }

    public function open(): static
    {
        return $this->state(['status' => TicketStatus::Open->value]);
    }

    public function assigned(int $technicianId): static
    {
        return $this->state([
            'status'      => TicketStatus::Assigned->value,
            'assigned_to' => $technicianId,
        ]);
    }

    public function inProgress(int $technicianId): static
    {
        return $this->state([
            'status'      => TicketStatus::InProgress->value,
            'assigned_to' => $technicianId,
        ]);
    }

    public function resolved(): static
    {
        return $this->state([
            'status'      => TicketStatus::Resolved->value,
            'resolved_at' => now(),
        ]);
    }
}
