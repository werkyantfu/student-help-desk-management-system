<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\TicketStatus;
use App\Models\Ticket;
use Illuminate\Support\Collection;

class ReportExporter
{
    /**
     * @return array<string, mixed>
     */
    public function summary(?int $departmentId = null): array
    {
        $base = Ticket::query();

        if ($departmentId !== null) {
            $base = $base->forDepartment($departmentId);
        }

        $totals = (clone $base)->selectRaw('status, COUNT(*) as count')
            ->groupBy('status')
            ->pluck('count', 'status')
            ->toArray();

        $overdue = (clone $base)->overdue()->count();

        // Driver-portable average resolution time: pull only the timestamp
        // columns of resolved tickets and average the deltas in PHP, so the
        // same code path works on PostgreSQL and SQLite (tests).
        $resolved = (clone $base)
            ->whereNotNull('resolved_at')
            ->get(['resolved_at', 'created_at']);

        $avgResolutionHours = null;

        if ($resolved->isNotEmpty()) {
            $seconds = $resolved
                ->map(static fn (Ticket $t): float => (float) $t->resolved_at->diffInSeconds($t->created_at))
                ->sum();

            $avgResolutionHours = round($seconds / $resolved->count() / 3600, 1);
        }

        return [
            'by_status'            => $totals,
            'overdue'              => $overdue,
            'avg_resolution_hours' => $avgResolutionHours,
        ];
    }

    /**
     * @return Collection<int, Ticket>
     */
    public function overdueTickets(?int $departmentId = null): Collection
    {
        $query = Ticket::overdue()->with(['student', 'department', 'category', 'assignee']);

        if ($departmentId !== null) {
            $query = $query->forDepartment($departmentId);
        }

        return $query->orderBy('due_at')->get();
    }
}
