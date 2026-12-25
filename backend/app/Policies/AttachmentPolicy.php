<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\Role;
use App\Models\Attachment;
use App\Models\SupportRequest;
use App\Models\User;

/**
 * Authorization rules for Attachment resources.
 *
 * Rules:
 *  - Upload an attachment  : anyone who can post a comment (has access to the ticket).
 *  - Delete an attachment  : the uploader, or facility service manager of the department, or admin.
 *  - View an attachment    : same as ticket visibility; internal attachments are staff-only.
 */
class AttachmentPolicy
{
    // ── Global bypass ────────────────────────────────────────────────────────

    public function before(User $user, string $ability): ?bool
    {
        if ($user->hasRole(Role::Admin)) {
            return true;
        }

        return null;
    }

    // ── Abilities ────────────────────────────────────────────────────────────

    /**
     * Can the user upload a file to this ticket?
     */
    public function create(User $user, SupportRequest $ticket): bool
    {
        return match ($user->role) {
            Role::Student => $ticket->student_id === $user->id,
            Role::Technician => $ticket->assigned_to === $user->id
                                || $ticket->department_id === $user->department_id,
            Role::FacilityServiceManager => $ticket->department_id === $user->department_id,
            default => false,
        };
    }

    /**
     * Can the user delete a specific attachment?
     *  - The uploader (tracked via the parent comment's user_id if linked, or student_id).
     *  - Facility Service Manager of the ticket's department.
     *
     * Note: "uploader" for direct ticket attachments is assumed to be the ticket owner;
     * for comment-linked attachments the comment author is the owner.
     */
    public function delete(User $user, Attachment $attachment): bool
    {
        $ticket = $attachment->ticket;

        if ($user->hasRole(Role::FacilityServiceManager)) {
            return $ticket->department_id === $user->department_id;
        }

        if ($user->hasRole(Role::Technician)) {
            // A technician may delete attachments they themselves uploaded.
            // If the attachment is linked to a comment, the comment author must be them.
            if ($attachment->comment_id !== null) {
                return $attachment->comment->user_id === $user->id;
            }

            // Direct ticket attachment: technician must be assigned to the ticket.
            return $ticket->assigned_to === $user->id;
        }

        if ($user->hasRole(Role::Student)) {
            // Students may only delete their own ticket's direct (non-internal) attachments.
            if ($attachment->comment_id !== null) {
                return $attachment->comment->user_id === $user->id
                    && ! $attachment->comment->is_internal;
            }

            return $ticket->student_id === $user->id;
        }

        return false;
    }

    /**
     * Can the user view an attachment?
     * Internal attachments (linked to is_internal comments) are staff-only.
     */
    public function view(User $user, Attachment $attachment): bool
    {
        $ticket = $attachment->ticket;

        // Block non-staff from internal attachments.
        if ($attachment->isInternal() && ! $user->role->isStaff()) {
            return false;
        }

        return match ($user->role) {
            Role::Student => $ticket->student_id === $user->id,
            Role::Technician => $ticket->assigned_to === $user->id
                                || $ticket->department_id === $user->department_id,
            Role::FacilityServiceManager => $ticket->department_id === $user->department_id,
            default => false,
        };
    }
}
