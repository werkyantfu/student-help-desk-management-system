<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\SupportRequestStatus;
use App\Models\SupportRequest;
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

    public function transition(SupportRequest $ticket, SupportRequestStatus $to, User $actor): void
    {
        $from = $ticket->status;

        if (! $from->canTransitionTo($to)) {
            throw new UnprocessableEntityHttpException(
                "Cannot transition support request from {$from->value} to {$to->value}."
            );
        }

        DB::transaction(function () use ($ticket, $from, $to, $actor): void {
            $old = ['status' => $from->value];
            $new = ['status' => $to->value];

            $ticket->status = $to;

            if ($to === SupportRequestStatus::PendingUser) {
                $ticket->paused_at = now();
            }

            if ($to === SupportRequestStatus::Resolved) {
                $ticket->resolved_at = now();
            }

            if ($to === SupportRequestStatus::Closed) {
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
    // treat WorkflowService as the single support-request lifecycle entry point.

    public function assign(SupportRequest $ticket, User $technician, User $actor): void
    {
        $this->assignments->assign($ticket, $technician, $actor);
    }

    // ── Reopen ────────────────────────────────────────────────────────────────

    public function reopen(SupportRequest $ticket, User $actor, string $reason): void
    {
        if (! $ticket->status->canTransitionTo(SupportRequestStatus::Reopened)) {
            throw new UnprocessableEntityHttpException(
                "Support request cannot be reopened from status {$ticket->status->value}."
            );
        }

        DB::transaction(function () use ($ticket, $actor, $reason): void {
            $old = ['status' => $ticket->status->value];

            $ticket->status = SupportRequestStatus::Reopened;
            $ticket->resolved_at = null;
            $ticket->closed_at = null;
            $ticket->save();

            $this->sla->evaluate($ticket);

            $this->audit->ticketAction($ticket->id, 'ticket.reopened', $actor, $old, [
                'status' => SupportRequestStatus::Reopened->value,
                'reason' => $reason,
            ]);

            $this->notifications->ticketReopened($ticket, $actor, $reason);
        });
    }
}
