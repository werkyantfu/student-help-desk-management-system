<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\TicketStatus;
use App\Http\Requests\Tickets\StoreTicketRequest;
use App\Models\Category;
use App\Models\Ticket;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Ticket creation orchestration.
 *
 * Runs inside a single DB transaction: atomic code allocation, SLA computation,
 * row creation, audit entry and the "submitted" notification all succeed or
 * roll back together.
 */
class TicketService
{
    public function __construct(
        private readonly TicketCodeService $codes,
        private readonly SlaService $sla,
        private readonly AuditLogger $audit,
        private readonly NotificationService $notifications,
    ) {}

    /**
     * @param  array<string, mixed>  $data  validated StoreTicketRequest payload
     */
    public function create(array $data, User $student): Ticket
    {
        return DB::transaction(function () use ($data, $student): Ticket {
            $code = $this->codes->next();

            /** @var Category $category */
            $category = Category::lockForUpdate()->findOrFail($data['category_id']);
            $dueAt    = $this->sla->dueAt($category, CarbonImmutable::now());

            $ticket = Ticket::create([
                'ticket_code'   => $code,
                'student_id'    => $student->id,
                'department_id' => $data['department_id'],
                'category_id'   => $data['category_id'],
                'title'         => $data['title'],
                'description'   => $data['description'],
                'building_room' => $data['building_room'],
                'priority'      => $data['priority'] ?? $category->default_priority->value,
                'status'        => TicketStatus::Open,
                'due_at'        => $dueAt,
            ]);

            // Audit log written inside the transaction — rolls back with the ticket.
            $this->audit->ticketAction($ticket->id, 'ticket.created', $student);

            // Notify the department supervisor inside the same transaction.
            $this->notifications->ticketSubmitted($ticket);

            return $ticket;
        });
    }
}
