<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Attachment extends Model
{
    use HasFactory;

    public const UPDATED_AT = null;

    public const MAX_SIZE_BYTES = 5_242_880;

    /**
     * @var list<string>
     */
    public const ALLOWED_MIME_TYPES = [
        'image/jpeg',
        'image/png',
        'application/pdf',
    ];

    protected $table = 'attachments';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'ticket_id',
        'comment_id',
        'file_path',
        'mime_type',
        'size_bytes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'size_bytes' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<SupportRequest, $this>
     */
    public function ticket(): BelongsTo
    {
        return $this->belongsTo(SupportRequest::class, 'ticket_id');
    }

    /**
     * @return BelongsTo<SupportRequestComment, $this>
     */
    public function comment(): BelongsTo
    {
        return $this->belongsTo(SupportRequestComment::class, 'comment_id');
    }

    public function isInternal(): bool
    {
        return $this->comment !== null && $this->comment->is_internal;
    }
}
