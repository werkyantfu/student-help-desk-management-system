<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\Role;
use App\Models\Feedback;
use App\Models\SupportRequest;
use App\Models\User;

/**
 * Authorization rules for Feedback resources.
 *
 * Rules:
 *  - Create feedback : only the student who owns the ticket (and ticket is Resolved/Closed).
 *  - View feedback   : the student who submitted it, facility service manager/admin of the department.
 */
class FeedbackPolicy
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
     * Only the ticket's own student may submit feedback.
     * Business rules (resolved/closed status check, duplicate prevention)
     * remain in the controller.
     */
    public function create(User $user, SupportRequest $ticket): bool
    {
        return $user->hasRole(Role::Student)
            && $ticket->student_id === $user->id;
    }

    /**
     * Who can read a feedback record:
     *  - The student who left it.
     *  - Facility Service Manager of the ticket's department.
     */
    public function view(User $user, Feedback $feedback): bool
    {
        $ticket = $feedback->ticket;

        return match ($user->role) {
            Role::Student => $feedback->student_id === $user->id,
            Role::FacilityServiceManager => $ticket->department_id === $user->department_id,
            default => false,
        };
    }
}
