<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\Role;
use App\Enums\SupportRequestStatus;
use App\Models\Department;
use App\Models\SupportRequest;
use App\Models\SupportRequestComment;
use App\Models\User;
use App\Notifications\SupportRequestAssignedNotification;
use App\Notifications\SupportRequestCommentedNotification;
use App\Notifications\SupportRequestOverdueNotification;
use App\Notifications\SupportRequestReopenedNotification;
use App\Notifications\SupportRequestStatusChangedNotification;
use App\Notifications\SupportRequestSubmittedNotification;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Notification as NotificationFacade;

/**
 * Central service that decides WHO receives WHICH notification for each
 * support request lifecycle event. All dispatches are synchronous (no ShouldQueue).
 *
 * Recipient rules
 * ───────────────
 * ticket.submitted       → department facility service manager
 * ticket.assigned        → assigned technician + support request student
 * ticket.status_changed  → support request student; also technician if status = pending_user
 * ticket.commented       → student (public comment by staff)
 *                        → technician (comment by student/facility service manager)
 *                        → internal notes are NOT sent to students
 * ticket.reopened        → department facility service manager + assigned technician (if any)
 * ticket.overdue         → assigned technician + department facility service manager
 */
class NotificationService
{
    // ── Public API ────────────────────────────────────────────────────────────

    public function ticketSubmitted(SupportRequest $ticket): void
    {
        $ticket->loadMissing('department');
        $notification = new SupportRequestSubmittedNotification($ticket);

        $manager = $this->departmentFacilityServiceManager($ticket);

        if ($manager !== null) {
            $manager->notify($notification);
        } else {
            // Fallback: if the department has no assigned Facility Service Manager,
            // alert active System Administrators so no request goes unnoticed.
            $admins = $this->activeAdmins();
            if ($admins->isNotEmpty()) {
                $this->sendToAll($admins, $notification);
            }
        }

        // Also send a real confirmation notification to the submitting student.
        $student = $ticket->student ?? User::find($ticket->student_id);
        if ($student !== null && ($manager === null || $student->id !== $manager->id)) {
            $student->notify($notification);
        }
    }

    public function ticketAssigned(SupportRequest $ticket, User $assignedTo): void
    {
        $notification = new SupportRequestAssignedNotification($ticket, $assignedTo);

        // Notify the technician who was assigned.
        $assignedTo->notify($notification);

        // Also notify the student so they know work has started.
        $student = $ticket->student ?? User::find($ticket->student_id);
        if ($student !== null && $student->id !== $assignedTo->id) {
            $student->notify($notification);
        }
    }

    public function ticketStatusChanged(SupportRequest $ticket, SupportRequestStatus $from, SupportRequestStatus $to): void
    {
        $notification = new SupportRequestStatusChangedNotification($ticket, $from, $to);

        // Always notify the student.
        $student = $ticket->student ?? User::find($ticket->student_id);
        $student?->notify($notification);

        // If the ticket is now waiting on the user, also remind the technician.
        if ($to === SupportRequestStatus::PendingUser && $ticket->assigned_to !== null) {
            $technician = $ticket->assignee ?? User::find($ticket->assigned_to);
            $technician?->notify($notification);
        }
    }

    public function ticketCommented(SupportRequest $ticket, SupportRequestComment $comment, User $author): void
    {
        $notification = new SupportRequestCommentedNotification($ticket, $comment, $author);

        if ($comment->is_internal) {
            // Internal notes: only notify staff (facility service manager + assigned technician).
            // The student must never see internal notes via notifications.
            $manager = $this->departmentFacilityServiceManager($ticket);
            if ($manager !== null && $manager->id !== $author->id) {
                $manager->notify($notification);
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

    public function ticketReopened(SupportRequest $ticket, User $reopenedBy, string $reason): void
    {
        $notification = new SupportRequestReopenedNotification($ticket, $reopenedBy, $reason);

        $manager = $this->departmentFacilityServiceManager($ticket);
        if ($manager !== null) {
            $manager->notify($notification);
        } else {
            $admins = $this->activeAdmins();
            if ($admins->isNotEmpty()) {
                $this->sendToAll($admins, $notification);
            }
        }

        if ($ticket->assigned_to !== null) {
            $technician = $ticket->assignee ?? User::find($ticket->assigned_to);
            $technician?->notify($notification);
        }
    }

    public function ticketOverdue(SupportRequest $ticket): void
    {
        $notification = new SupportRequestOverdueNotification($ticket);

        $manager = $this->departmentFacilityServiceManager($ticket);
        if ($manager !== null) {
            $manager->notify($notification);
        } else {
            $admins = $this->activeAdmins();
            if ($admins->isNotEmpty()) {
                $this->sendToAll($admins, $notification);
            }
        }

        if ($ticket->assigned_to !== null) {
            $technician = $ticket->assignee ?? User::find($ticket->assigned_to);
            if ($technician !== null) {
                // Avoid duplicate if facility service manager == technician (edge case).
                if ($manager === null || $technician->id !== $manager->id) {
                    $technician->notify($notification);
                }
            }
        }
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    /**
     * @return Collection<int, User>
     */
    private function activeAdmins(): Collection
    {
        return User::where('role', Role::Admin->value)
            ->where('is_active', true)
            ->get();
    }

    private function departmentFacilityServiceManager(SupportRequest $ticket): ?User
    {
        /** @var Department|null $dept */
        $dept = $ticket->department ?? Department::find($ticket->department_id);

        if ($dept === null || $dept->facility_service_manager_id === null) {
            return null;
        }

        return $dept->facilityServiceManager ?? User::find($dept->facility_service_manager_id);
    }

    /**
     * Collect all users who should receive a public comment notification,
     * excluding the author (they don't need to be notified of their own comment).
     *
     * @return Collection<int, User>
     */
    private function publicCommentRecipients(SupportRequest $ticket, User $author): Collection
    {
        $ids = collect();

        // The student who owns the ticket.
        $ids->push($ticket->student_id);

        // The assigned technician (if any).
        if ($ticket->assigned_to !== null) {
            $ids->push($ticket->assigned_to);
        }

        // The department facility service manager.
        $dept = $ticket->department ?? Department::find($ticket->department_id);
        if ($dept?->facility_service_manager_id !== null) {
            $ids->push($dept->facility_service_manager_id);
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
