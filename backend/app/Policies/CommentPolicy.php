<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\Role;
use App\Models\Ticket;
use App\Models\TicketComment;
use App\Models\User;

/**
 * Authorization rules for TicketComment resources.
 *
 * Rules:
 *  - View public comments  : anyone who can view the parent ticket.
 *  - View internal notes   : staff (technician, supervisor, admin) only.
 *  - Create a comment      : anyone who can view the parent ticket.
 *  - Mark a comment internal : staff only.
 */
class CommentPolicy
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
     * Can the user list/view public comments on a ticket?
     * Mirrors TicketPolicy::view — requires the same access to the parent ticket.
     */
    public function viewAny(User $user, Ticket $ticket): bool
    {
        return match ($user->role) {
            Role::Student    => $ticket->student_id === $user->id,
            Role::Technician => $ticket->assigned_to === $user->id
                                || $ticket->department_id === $user->department_id,
            Role::Supervisor => $ticket->department_id === $user->department_id,
            default          => false,
        };
    }

    /**
     * Can the user read this specific comment (including internal notes)?
     * Public comments follow the same access rules as the ticket itself.
     * Internal notes are staff-only.
     */
    public function view(User $user, TicketComment $comment): bool
    {
        $ticket = $comment->ticket;

        // Internal notes: staff only.
        if ($comment->is_internal && ! $user->role->isStaff()) {
            return false;
        }

        return match ($user->role) {
            Role::Student    => $ticket->student_id === $user->id,
            Role::Technician => $ticket->assigned_to === $user->id
                                || $ticket->department_id === $user->department_id,
            Role::Supervisor => $ticket->department_id === $user->department_id,
            default          => false,
        };
    }

    /**
     * Can the user post a comment on a ticket?
     * Same access as viewing. The controller strips is_internal for non-staff.
     */
    public function create(User $user, Ticket $ticket): bool
    {
        return match ($user->role) {
            Role::Student    => $ticket->student_id === $user->id,
            Role::Technician => $ticket->assigned_to === $user->id
                                || $ticket->department_id === $user->department_id,
            Role::Supervisor => $ticket->department_id === $user->department_id,
            default          => false,
        };
    }
}
