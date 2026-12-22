<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\TicketStatus;
use App\Models\Category;
use App\Models\Ticket;
use Carbon\CarbonImmutable;

class SlaService
{
    public function dueAt(Category $category, CarbonImmutable $from): CarbonImmutable
    {
        return $from->addHours($category->sla_hours);
    }

    /**
     * Re-evaluate whether a ticket is overdue and persist the flag.
     * Call this from the scheduler or after each status change.
     */
    public function evaluate(Ticket $ticket): void
    {
        if ($ticket->status->isTerminal()) {
            $ticket->is_overdue = false;
            $ticket->save();

            return;
        }

        // SLA clock is paused while status is pending_user.
        if ($ticket->status->pausesSla()) {
            $ticket->is_overdue = false;
            $ticket->save();

            return;
        }

        $ticket->is_overdue = now()->isAfter($ticket->due_at);
        $ticket->save();
    }

    /**
     * Auto-close tickets that have been resolved for more than 72 hours.
     */
    public function autoClose(): int
    {
        return Ticket::withStatus(TicketStatus::Resolved)
            ->where('resolved_at', '<=', now()->subHours(72))
            ->update([
                'status'    => TicketStatus::Closed->value,
                'closed_at' => now(),
            ]);
    }
}
