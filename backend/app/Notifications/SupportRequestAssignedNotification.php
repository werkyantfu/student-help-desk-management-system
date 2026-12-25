<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\SupportRequest;
use App\Models\User;
use Illuminate\Notifications\Notification;

/**
 * Sent to:
 *  - The assigned technician (they have new work).
 *  - The student who owns the support request (their request has been picked up).
 */
class SupportRequestAssignedNotification extends Notification
{
    public function __construct(
        private readonly SupportRequest $ticket,
        private readonly User $assignedTo,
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
            'type' => 'ticket.assigned',
            'ticket_id' => $this->ticket->id,
            'ticket_code' => $this->ticket->ticket_code,
            'title' => $this->ticket->title,
            'assigned_to' => [
                'id' => $this->assignedTo->id,
                'full_name' => $this->assignedTo->full_name,
            ],
        ];
    }
}
