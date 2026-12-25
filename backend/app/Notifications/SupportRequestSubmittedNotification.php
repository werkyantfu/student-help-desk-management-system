<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\SupportRequest;
use Illuminate\Notifications\Notification;

/**
 * Sent to the department facility service manager when a new support request is submitted.
 */
class SupportRequestSubmittedNotification extends Notification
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
        $departmentName = $this->ticket->department?->name;

        return [
            'type' => 'support_request.submitted',
            'ticket_id' => $this->ticket->id,
            'ticket_code' => $this->ticket->ticket_code,
            'support_request_code' => $this->ticket->ticket_code,
            'title' => $this->ticket->title,
            'message' => $departmentName
                ? "New support request {$this->ticket->ticket_code} submitted to {$departmentName}: {$this->ticket->title}"
                : "New support request {$this->ticket->ticket_code}: {$this->ticket->title}",
            'department_id' => $this->ticket->department_id,
            'department_name' => $departmentName,
            'priority' => $this->ticket->priority->value,
            'submitted_by' => $this->ticket->student_id,
        ];
    }
}
