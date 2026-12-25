<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\SupportRequestStatus;
use App\Models\SupportRequest;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * SupportRequest assignment orchestration.
 *
 * Sets the assignee, moves open/reopened tickets into the "assigned" state,
 * writes the audit trail and notifies the technician plus the student — all
 * inside one transaction.
 */
class AssignmentService
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly NotificationService $notifications,
    ) {}

    public function assign(SupportRequest $ticket, User $technician, User $actor): void
    {
        DB::transaction(function () use ($ticket, $technician, $actor): void {
            $old = [
                'assigned_to' => $ticket->assigned_to,
                'status' => $ticket->status->value,
            ];

            $ticket->assigned_to = $technician->id;

            if ($ticket->status === SupportRequestStatus::Open || $ticket->status === SupportRequestStatus::Reopened) {
                $ticket->status = SupportRequestStatus::Assigned;
            }

            $ticket->save();

            $this->audit->ticketAction($ticket->id, 'ticket.assigned', $actor, $old, [
                'assigned_to' => $technician->id,
                'status' => $ticket->status->value,
            ]);

            $this->notifications->ticketAssigned($ticket, $technician);
        });
    }
}
