<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\SupportRequest;
use App\Models\SupportRequestComment;
use App\Models\User;
use Illuminate\Notifications\Notification;

/**
 * Sent when a new public comment is posted.
 *
 * Recipients (determined by NotificationService):
 *  - Student: when staff posts a comment.
 *  - Assigned technician: when student or facility service manager posts a comment.
 *  - Internal notes are NOT surfaced to students.
 */
class SupportRequestCommentedNotification extends Notification
{
    public function __construct(
        private readonly SupportRequest $ticket,
        private readonly SupportRequestComment $comment,
        private readonly User $author,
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
            'type' => 'ticket.commented',
            'ticket_id' => $this->ticket->id,
            'ticket_code' => $this->ticket->ticket_code,
            'title' => $this->ticket->title,
            'comment_id' => $this->comment->id,
            'is_internal' => $this->comment->is_internal,
            'author' => [
                'id' => $this->author->id,
                'full_name' => $this->author->full_name,
            ],
        ];
    }
}
