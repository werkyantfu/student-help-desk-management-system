<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Enums\TicketStatus;
use App\Models\Ticket;
use Illuminate\Notifications\Notification;

/**
 * Sent to the ticket owner (student) whenever status changes.
 * Also sent to the assigned technician when status becomes PendingUser.
 */
class TicketStatusChangedNotification extends Notification
{
    public function __construct(
        private readonly Ticket $ticket,
        private readonly TicketStatus $from,
        private readonly TicketStatus $to,
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'type'        => 'ticket.status_changed',
            'ticket_id'   => $this->ticket->id,
            'ticket_code' => $this->ticket->ticket_code,
            'title'       => $this->ticket->title,
            'from_status' => $this->from->value,
            'to_status'   => $this->to->value,
        ];
    }
}
