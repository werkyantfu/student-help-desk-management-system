<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\SupportRequest;
use Illuminate\Notifications\Notification;

/**
 * Sent by the SLA scheduler when a support request passes its due_at deadline.
 * Recipients: assigned technician + department facility service manager.
 */
class SupportRequestOverdueNotification extends Notification
{
    public function __construct(private readonly SupportRequest $ticket) {}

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
            'type' => 'ticket.overdue',
            'ticket_id' => $this->ticket->id,
            'ticket_code' => $this->ticket->ticket_code,
            'title' => $this->ticket->title,
            'department_id' => $this->ticket->department_id,
            'due_at' => $this->ticket->due_at?->toISOString(),
            'assigned_to' => $this->ticket->assigned_to,
        ];
    }
}
