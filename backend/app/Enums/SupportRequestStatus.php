<?php

declare(strict_types=1);

namespace App\Enums;

enum SupportRequestStatus: string
{
    case Open = 'open';
    case Assigned = 'assigned';
    case InProgress = 'in_progress';
    case PendingUser = 'pending_user';
    case Resolved = 'resolved';
    case Closed = 'closed';
    case Reopened = 'reopened';

    public function label(): string
    {
        return match ($this) {
            self::Open => 'Open',
            self::Assigned => 'Assigned',
            self::InProgress => 'In Progress',
            self::PendingUser => 'Pending User',
            self::Resolved => 'Resolved',
            self::Closed => 'Closed',
            self::Reopened => 'Reopened',
        };
    }

    /**
     * @return list<self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Open => [self::Assigned],
            self::Assigned => [self::InProgress],
            self::InProgress => [self::PendingUser, self::Resolved],
            self::PendingUser => [self::InProgress],
            self::Resolved => [self::Closed, self::Reopened],
            self::Reopened => [self::Assigned],
            self::Closed => [],
        };
    }

    public function canTransitionTo(self $target): bool
    {
        return in_array($target, $this->allowedTransitions(), true);
    }

    public function pausesSla(): bool
    {
        return $this === self::PendingUser;
    }

    public function isTerminal(): bool
    {
        return $this === self::Closed;
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
