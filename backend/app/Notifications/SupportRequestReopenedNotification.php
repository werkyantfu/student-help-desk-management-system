<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\SupportRequest;
use App\Models\User;
use Illuminate\Notifications\Notification;

/**
 * Sent to the department facility service manager (and assigned technician if any)
 * when a student reopens a resolved/closed support request.
 */
class SupportRequestReopenedNotification extends Notification
{
    public function __construct(
        private readonly SupportRequest $ticket,
        private readonly User $reopenedBy,
        private readonly string $reason,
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
            'type' => 'ticket.reopened',
            'ticket_id' => $this->ticket->id,
            'ticket_code' => $this->ticket->ticket_code,
            'title' => $this->ticket->title,
            'reason' => $this->reason,
            'reopened_by' => [
                'id' => $this->reopenedBy->id,
                'full_name' => $this->reopenedBy->full_name,
            ],
        ];
    }
}
