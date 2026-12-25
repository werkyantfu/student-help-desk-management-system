<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Priority;
use App\Enums\SupportRequestStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class SupportRequest extends Model
{
    use HasFactory;

    protected $table = 'tickets';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'ticket_code',
        'student_id',
        'department_id',
        'category_id',
        'assigned_to',
        'title',
        'description',
        'building_room',
        'priority',
        'status',
        'due_at',
        'paused_at',
        'is_overdue',
        'resolved_at',
        'closed_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'priority' => Priority::class,
            'status' => SupportRequestStatus::class,
            'due_at' => 'datetime',
            'paused_at' => 'datetime',
            'is_overdue' => 'boolean',
            'resolved_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'ticket_code';
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    /**
     * @return BelongsTo<Department, $this>
     */
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    /**
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    /**
     * @return HasMany<SupportRequestComment, $this>
     */
    public function comments(): HasMany
    {
        return $this->hasMany(SupportRequestComment::class, 'ticket_id');
    }

    /**
     * @return HasMany<SupportRequestComment, $this>
     */
    public function publicComments(): HasMany
    {
        return $this->hasMany(SupportRequestComment::class, 'ticket_id')->where('is_internal', false);
    }

    /**
     * @return HasMany<Attachment, $this>
     */
    public function attachments(): HasMany
    {
        return $this->hasMany(Attachment::class, 'ticket_id');
    }

    /**
     * @return HasOne<Feedback, $this>
     */
    public function feedback(): HasOne
    {
        return $this->hasOne(Feedback::class, 'ticket_id');
    }

    /**
     * @return HasMany<AuditLog, $this>
     */
    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class, 'ticket_id');
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeOverdue(Builder $query): Builder
    {
        return $query->where('is_overdue', true);
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeForDepartment(Builder $query, int $departmentId): Builder
    {
        return $query->where('department_id', $departmentId);
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeWithStatus(Builder $query, SupportRequestStatus $status): Builder
    {
        return $query->where('status', $status->value);
    }
}
