<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Enums\SupportRequestStatus;
use App\Models\SupportRequest;
use App\Services\AuditLogger;
use App\Services\SlaService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class AutoCloseResolvedSupportRequestsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 300;

    public function __construct(
        private readonly ?int $departmentId = null,
    ) {}

    public function handle(SlaService $sla, AuditLogger $audit): void
    {
        $query = SupportRequest::withStatus(SupportRequestStatus::Resolved)
            ->where('resolved_at', '<=', now()->subHours(72));

        if ($this->departmentId !== null) {
            $query->where('department_id', $this->departmentId);
        }

        // Snapshot the ids first: bulk updates cannot report per-row audit entries.
        $ids = (clone $query)->pluck('id');

        $closed = $sla->autoClose();

        foreach ($ids as $ticketId) {
            $audit->ticketAction((int) $ticketId, 'ticket.auto_closed');
        }

        if ($closed > 0) {
            Log::info("Auto-close: {$closed} resolved support request(s) closed after 72 hours.");
        }
    }
}
