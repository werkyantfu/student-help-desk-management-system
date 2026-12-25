<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class AuditLog extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'audit_logs';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'entity_type',
        'entity_id',
        'ticket_id',
        'actor_id',
        'action',
        'old_value',
        'new_value',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'old_value' => 'array',
            'new_value' => 'array',
            'created_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (): never {
            throw new LogicException('Audit logs are immutable and cannot be updated.');
        });

        static::deleting(function (): never {
            throw new LogicException('Audit logs are immutable and cannot be deleted.');
        });
    }

    /**
     * @return BelongsTo<SupportRequest, $this>
     */
    public function ticket(): BelongsTo
    {
        return $this->belongsTo(SupportRequest::class, 'ticket_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeForEntity(Builder $query, string $entityType, string|int $entityId): Builder
    {
        return $query
            ->where('entity_type', $entityType)
            ->where('entity_id', (string) $entityId);
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeForTicket(Builder $query, int $ticketId): Builder
    {
        return $query->where('ticket_id', $ticketId);
    }
}
