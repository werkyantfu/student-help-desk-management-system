<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

class WorkflowService
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly SlaService $sla,
    ) {}

    public function transition(Ticket $ticket, TicketStatus $to, User $actor): void
    {
        $from = $ticket->status;

        if (! $from->canTransitionTo($to)) {
            throw new UnprocessableEntityHttpException(
                "Cannot transition ticket from {$from->value} to {$to->value}."
            );
        }

        DB::transaction(function () use ($ticket, $from, $to, $actor): void {
            $old = ['status' => $from->value];
            $new = ['status' => $to->value];

            $ticket->status = $to;

            if ($to === TicketStatus::PendingUser) {
                $ticket->paused_at = now();
            }

            if ($to === TicketStatus::Resolved) {
                $ticket->resolved_at = now();
            }

            if ($to === TicketStatus::Closed) {
                $ticket->closed_at = now();
            }

            $ticket->save();

            $this->sla->evaluate($ticket);

            $this->audit->ticketAction($ticket->id, "status.{$to->value}", $actor, $old, $new);
        });
    }

    public function assign(Ticket $ticket, User $technician, User $actor): void
    {
        DB::transaction(function () use ($ticket, $technician, $actor): void {
            $old = ['assigned_to' => $ticket->assigned_to, 'status' => $ticket->status->value];

            $ticket->assigned_to = $technician->id;

            if ($ticket->status === TicketStatus::Open || $ticket->status === TicketStatus::Reopened) {
                $ticket->status = TicketStatus::Assigned;
            }

            $ticket->save();

            $this->audit->ticketAction($ticket->id, 'ticket.assigned', $actor, $old, [
                'assigned_to' => $technician->id,
                'status'      => $ticket->status->value,
            ]);
        });
    }

    public function reopen(Ticket $ticket, User $actor, string $reason): void
    {
        if (! $ticket->status->canTransitionTo(TicketStatus::Reopened)) {
            throw new UnprocessableEntityHttpException(
                "Ticket cannot be reopened from status {$ticket->status->value}."
            );
        }

        DB::transaction(function () use ($ticket, $actor, $reason): void {
            $old = ['status' => $ticket->status->value];
            $ticket->status      = TicketStatus::Reopened;
            $ticket->resolved_at = null;
            $ticket->closed_at   = null;
            $ticket->save();

            $this->sla->evaluate($ticket);

            $this->audit->ticketAction($ticket->id, 'ticket.reopened', $actor, $old, [
                'status' => TicketStatus::Reopened->value,
                'reason' => $reason,
            ]);
        });
    }
}
