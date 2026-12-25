<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Role;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'university_id',
        'full_name',
        'email',
        'password',
        'role',
        'department_id',
        'is_active',
        'email_verified_at',
        'failed_attempts',
        'locked_until',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'role' => Role::class,
            'is_active' => 'boolean',
            'email_verified_at' => 'datetime',
            'failed_attempts' => 'integer',
            'locked_until' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * @return BelongsTo<Department, $this>
     */
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    /**
     * @return HasOne<Department, $this>
     */
    public function managedDepartment(): HasOne
    {
        return $this->hasOne(Department::class, 'facility_service_manager_id');
    }

    /**
     * @return HasMany<SupportRequest, $this>
     */
    public function submittedTickets(): HasMany
    {
        return $this->hasMany(SupportRequest::class, 'student_id');
    }

    /**
     * @return HasMany<SupportRequest, $this>
     */
    public function assignedTickets(): HasMany
    {
        return $this->hasMany(SupportRequest::class, 'assigned_to');
    }

    /**
     * @return HasMany<SupportRequestComment, $this>
     */
    public function comments(): HasMany
    {
        return $this->hasMany(SupportRequestComment::class);
    }

    /**
     * @return HasMany<Feedback, $this>
     */
    public function feedback(): HasMany
    {
        return $this->hasMany(Feedback::class, 'student_id');
    }

    /**
     * @return HasMany<KnowledgeBaseArticle, $this>
     */
    public function knowledgeBaseArticles(): HasMany
    {
        return $this->hasMany(KnowledgeBaseArticle::class, 'author_id');
    }

    /**
     * @return HasMany<AuditLog, $this>
     */
    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class, 'actor_id');
    }

    public function hasRole(Role ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    public function isLocked(): bool
    {
        return $this->locked_until !== null && $this->locked_until->isFuture();
    }
}
