<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\Role;
use App\Models\Ticket;
use App\Models\User;

/**
 * Authorization rules for Ticket resources.
 *
 * Role matrix:
 *  - Student    : view/create their own tickets; reopen their own resolved ticket.
 *  - Technician : view/update tickets assigned to them (same department).
 *  - Supervisor : view/update/assign any ticket in their department.
 *  - Admin      : full access.
 */
class TicketPolicy
{
    // ── Global bypass ────────────────────────────────────────────────────────

    public function before(User $user, string $ability): ?bool
    {
        // Admins pass every check automatically.
        if ($user->hasRole(Role::Admin)) {
            return true;
        }

        return null; // fall through to individual methods
    }

    // ── Abilities ────────────────────────────────────────────────────────────

    /**
     * Any authenticated + active user can create a ticket (student only in practice
     * because StoreTicketRequest::authorize() already restricts to Role::Student,
     * but we keep the policy loose so the request is the single gate).
     */
    public function create(User $user): bool
    {
        return true;
    }

    /**
     * Who can view a single ticket:
     *  - The student who submitted it.
     *  - A technician assigned to the ticket.
     *  - A supervisor whose department owns the ticket.
     */
    public function view(User $user, Ticket $ticket): bool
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
     * Who can change a ticket's status:
     *  - Technician assigned to the ticket.
     *  - Supervisor of the department.
     */
    public function updateStatus(User $user, Ticket $ticket): bool
    {
        return match ($user->role) {
            Role::Technician => $ticket->assigned_to === $user->id,
            Role::Supervisor => $ticket->department_id === $user->department_id,
            default          => false,
        };
    }

    /**
     * Who can assign a technician to a ticket:
     *  - Supervisor of the department.
     *  (Admins bypass via `before`.)
     */
    public function assign(User $user, Ticket $ticket): bool
    {
        return $user->hasRole(Role::Supervisor)
            && $ticket->department_id === $user->department_id;
    }

    /**
     * Who can reopen a ticket:
     *  - Only the student who submitted it.
     */
    public function reopen(User $user, Ticket $ticket): bool
    {
        return $user->hasRole(Role::Student)
            && $ticket->student_id === $user->id;
    }

    /**
     * Who can hard-delete a ticket:
     *  - Admins only (bypass handled by `before`).
     */
    public function delete(User $user, Ticket $ticket): bool
    {
        // `before` already returns true for admins.
        // Nobody else may delete.
        return false;
    }
}
