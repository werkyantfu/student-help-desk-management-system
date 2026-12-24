<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\Ticket;
use Illuminate\Notifications\Notification;

/**
 * Sent to the department supervisor when a new ticket is submitted.
 */
class TicketSubmittedNotification extends Notification
{
    public function __construct(private readonly Ticket $ticket) {}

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
            'type'          => 'ticket.submitted',
            'ticket_id'     => $this->ticket->id,
            'ticket_code'   => $this->ticket->ticket_code,
            'title'         => $this->ticket->title,
            'department_id' => $this->ticket->department_id,
            'priority'      => $this->ticket->priority->value,
            'submitted_by'  => $this->ticket->student_id,
        ];
    }
}
