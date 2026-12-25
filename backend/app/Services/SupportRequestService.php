<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\SupportRequestStatus;
use App\Http\Requests\SupportRequests\StoreSupportRequestRequest;
use App\Models\Category;
use App\Models\SupportRequest;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Support request creation orchestration.
 *
 * Runs inside a single DB transaction: atomic code allocation, SLA computation,
 * row creation, audit entry and the "submitted" notification all succeed or
 * roll back together.
 */
class SupportRequestService
{
    public function __construct(
        private readonly SupportRequestCodeService $codes,
        private readonly SlaService $sla,
        private readonly AuditLogger $audit,
        private readonly NotificationService $notifications,
    ) {}

    /**
     * @param  array<string, mixed>  $data  validated StoreSupportRequestRequest payload
     */
    public function create(array $data, User $student): SupportRequest
    {
        return DB::transaction(function () use ($data, $student): SupportRequest {
            $code = $this->codes->next();

            /** @var Category $category */
            $category = Category::lockForUpdate()->findOrFail($data['category_id']);
            $dueAt = $this->sla->dueAt($category, CarbonImmutable::now());

            $ticket = SupportRequest::create([
                'ticket_code' => $code,
                'student_id' => $student->id,
                'department_id' => $data['department_id'],
                'category_id' => $data['category_id'],
                'title' => $data['title'],
                'description' => $data['description'],
                'building_room' => $data['building_room'],
                'priority' => $data['priority'] ?? $category->default_priority->value,
                'status' => SupportRequestStatus::Open,
                'due_at' => $dueAt,
            ]);

            // Audit log written inside the transaction — rolls back with the ticket.
            $this->audit->ticketAction($ticket->id, 'ticket.created', $student);

            // Notify the department facility service manager inside the same transaction.
            $this->notifications->ticketSubmitted($ticket);

            return $ticket;
        });
    }
}
