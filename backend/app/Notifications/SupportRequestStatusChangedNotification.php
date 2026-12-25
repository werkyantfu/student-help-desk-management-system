<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Enums\SupportRequestStatus;
use App\Models\SupportRequest;
use Illuminate\Notifications\Notification;

/**
 * Sent to the support request owner (student) whenever status changes.
 * Also sent to the assigned technician when status becomes PendingUser.
 */
class SupportRequestStatusChangedNotification extends Notification
{
    public function __construct(
        private readonly SupportRequest $ticket,
        private readonly SupportRequestStatus $from,
        private readonly SupportRequestStatus $to,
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
            'type' => 'ticket.status_changed',
            'ticket_id' => $this->ticket->id,
            'ticket_code' => $this->ticket->ticket_code,
            'title' => $this->ticket->title,
            'from_status' => $this->from->value,
            'to_status' => $this->to->value,
        ];
    }
}
