<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;

class AuditLogger
{
    /**
     * @param  array<string, mixed>|null  $old
     * @param  array<string, mixed>|null  $new
     */
    public function log(
        string $entityType,
        string|int $entityId,
        string $action,
        ?User $actor = null,
        ?int $ticketId = null,
        ?array $old = null,
        ?array $new = null,
    ): AuditLog {
        return AuditLog::create([
            'entity_type' => $entityType,
            'entity_id'   => (string) $entityId,
            'action'      => $action,
            'actor_id'    => $actor?->id,
            'ticket_id'   => $ticketId,
            'old_value'   => $old,
            'new_value'   => $new,
        ]);
    }

    public function ticketAction(
        int $ticketId,
        string $action,
        ?User $actor = null,
        ?array $old = null,
        ?array $new = null,
    ): AuditLog {
        return $this->log('ticket', $ticketId, $action, $actor, $ticketId, $old, $new);
    }
}
