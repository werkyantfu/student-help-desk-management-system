<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\TicketStatus;
use App\Models\Department;
use App\Models\Ticket;
use App\Models\TicketComment;
use App\Models\User;
use App\Notifications\TicketAssignedNotification;
use App\Notifications\TicketCommentedNotification;
use App\Notifications\TicketOverdueNotification;
use App\Notifications\TicketReopenedNotification;
use App\Notifications\TicketStatusChangedNotification;
use App\Notifications\TicketSubmittedNotification;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Notification as NotificationFacade;

/**
 * Central service that decides WHO receives WHICH notification for each
 * ticket lifecycle event. All dispatches are synchronous (no ShouldQueue).
 *
 * Recipient rules
 * ───────────────
 * ticket.submitted       → department supervisor
 * ticket.assigned        → assigned technician + ticket student
 * ticket.status_changed  → ticket student; also technician if status = pending_user
 * ticket.commented       → student (public comment by staff)
 *                        → technician (comment by student/supervisor)
 *                        → internal notes are NOT sent to students
 * ticket.reopened        → department supervisor + assigned technician (if any)
 * ticket.overdue         → assigned technician + department supervisor
 */
class NotificationService
{
    // ── Public API ────────────────────────────────────────────────────────────

    public function ticketSubmitted(Ticket $ticket): void
    {
        $supervisor = $this->departmentSupervisor($ticket);

        if ($supervisor !== null) {
            $supervisor->notify(new TicketSubmittedNotification($ticket));
        }
    }

    public function ticketAssigned(Ticket $ticket, User $assignedTo): void
    {
        $notification = new TicketAssignedNotification($ticket, $assignedTo);

        // Notify the technician who was assigned.
        $assignedTo->notify($notification);

        // Also notify the student so they know work has started.
        $student = $ticket->student ?? User::find($ticket->student_id);
        if ($student !== null && $student->id !== $assignedTo->id) {
            $student->notify($notification);
        }
    }

    public function ticketStatusChanged(Ticket $ticket, TicketStatus $from, TicketStatus $to): void
    {
        $notification = new TicketStatusChangedNotification($ticket, $from, $to);

        // Always notify the student.
        $student = $ticket->student ?? User::find($ticket->student_id);
        $student?->notify($notification);

        // If the ticket is now waiting on the user, also remind the technician.
        if ($to === TicketStatus::PendingUser && $ticket->assigned_to !== null) {
            $technician = $ticket->assignee ?? User::find($ticket->assigned_to);
            $technician?->notify($notification);
        }
    }

    public function ticketCommented(Ticket $ticket, TicketComment $comment, User $author): void
    {
        $notification = new TicketCommentedNotification($ticket, $comment, $author);

        if ($comment->is_internal) {
            // Internal notes: only notify staff (supervisor + assigned technician).
            // The student must never see internal notes via notifications.
            $supervisor = $this->departmentSupervisor($ticket);
            if ($supervisor !== null && $supervisor->id !== $author->id) {
                $supervisor->notify($notification);
            }

            if ($ticket->assigned_to !== null) {
                $technician = $ticket->assignee ?? User::find($ticket->assigned_to);
                if ($technician !== null && $technician->id !== $author->id) {
                    $technician->notify($notification);
                }
            }

            return;
        }

        // Public comment: notify every participant except the author.
        $recipients = $this->publicCommentRecipients($ticket, $author);
        $this->sendToAll($recipients, $notification);
    }

    public function ticketReopened(Ticket $ticket, User $reopenedBy, string $reason): void
    {
        $notification = new TicketReopenedNotification($ticket, $reopenedBy, $reason);

        $supervisor = $this->departmentSupervisor($ticket);
        if ($supervisor !== null) {
            $supervisor->notify($notification);
        }

        if ($ticket->assigned_to !== null) {
            $technician = $ticket->assignee ?? User::find($ticket->assigned_to);
            $technician?->notify($notification);
        }
    }

    public function ticketOverdue(Ticket $ticket): void
    {
        $notification = new TicketOverdueNotification($ticket);

        $supervisor = $this->departmentSupervisor($ticket);
        if ($supervisor !== null) {
            $supervisor->notify($notification);
        }

        if ($ticket->assigned_to !== null) {
            $technician = $ticket->assignee ?? User::find($ticket->assigned_to);
            if ($technician !== null) {
                // Avoid duplicate if supervisor == technician (edge case).
                if ($supervisor === null || $technician->id !== $supervisor->id) {
                    $technician->notify($notification);
                }
            }
        }
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    private function departmentSupervisor(Ticket $ticket): ?User
    {
        /** @var Department|null $dept */
        $dept = $ticket->department ?? Department::find($ticket->department_id);

        if ($dept === null || $dept->supervisor_id === null) {
            return null;
        }

        return $dept->supervisor ?? User::find($dept->supervisor_id);
    }

    /**
     * Collect all users who should receive a public comment notification,
     * excluding the author (they don't need to be notified of their own comment).
     *
     * @return Collection<int, User>
     */
    private function publicCommentRecipients(Ticket $ticket, User $author): Collection
    {
        $ids = collect();

        // The student who owns the ticket.
        $ids->push($ticket->student_id);

        // The assigned technician (if any).
        if ($ticket->assigned_to !== null) {
            $ids->push($ticket->assigned_to);
        }

        // The department supervisor.
        $dept = $ticket->department ?? Department::find($ticket->department_id);
        if ($dept?->supervisor_id !== null) {
            $ids->push($dept->supervisor_id);
        }

        return User::whereIn('id', $ids->unique()->filter()->values())
            ->where('id', '!=', $author->id)
            ->get();
    }

    /**
     * @param  Collection<int, User>  $users
     */
    private function sendToAll(Collection $users, Notification $notification): void
    {
        NotificationFacade::send($users, $notification);
    }
}
