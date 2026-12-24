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
        private readonly NotificationService $notifications,
        private readonly AssignmentService $assignments,
    ) {}

    // ── Status transition ─────────────────────────────────────────────────────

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

            // Audit log — written inside the transaction so it rolls back on failure.
            $this->audit->ticketAction($ticket->id, "status.{$to->value}", $actor, $old, $new);

            // Database notifications — also inside the transaction so a notification
            // row is never persisted for a rolled-back state change.
            $this->notifications->ticketStatusChanged($ticket, $from, $to);
        });
    }

    // ── Assignment ────────────────────────────────────────────────────────────
    // Delegated to AssignmentService; kept as a facade for callers/tests that
    // treat WorkflowService as the single ticket-lifecycle entry point.

    public function assign(Ticket $ticket, User $technician, User $actor): void
    {
        $this->assignments->assign($ticket, $technician, $actor);
    }

    // ── Reopen ────────────────────────────────────────────────────────────────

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

            $this->notifications->ticketReopened($ticket, $actor, $reason);
        });
    }
}
