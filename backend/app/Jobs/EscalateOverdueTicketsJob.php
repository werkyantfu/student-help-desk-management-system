<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Services\AuditLogger;
use App\Services\NotificationService;
use App\Services\SlaService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class EscalateOverdueTicketsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 300;

    public function __construct(
        private readonly ?int $departmentId = null,
    ) {}

    public function handle(SlaService $sla, NotificationService $notifications, AuditLogger $audit): void
    {
        $query = Ticket::query()
            ->where('is_overdue', false)
            ->where('due_at', '<', now())
            ->whereIn('status', [
                TicketStatus::Open->value,
                TicketStatus::Assigned->value,
                TicketStatus::InProgress->value,
                TicketStatus::Reopened->value,
            ]);

        if ($this->departmentId !== null) {
            $query->where('department_id', $this->departmentId);
        }

        $escalated = 0;

        $query->chunkById(200, function ($tickets) use ($sla, $notifications, $audit, &$escalated): void {
            foreach ($tickets as $ticket) {
                $sla->evaluate($ticket);

                $ticket->refresh();

                if (! $ticket->is_overdue) {
                    continue;
                }

                $audit->ticketAction($ticket->id, 'ticket.escalated');
                $notifications->ticketOverdue($ticket);

                $escalated++;
            }
        });

        if ($escalated > 0) {
            Log::info("SLA escalation: {$escalated} ticket(s) marked overdue and escalated.");
        }
    }
}
