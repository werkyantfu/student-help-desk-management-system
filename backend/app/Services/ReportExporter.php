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

        $avgResolutionHours = (clone $base)
            ->whereNotNull('resolved_at')
            ->selectRaw('AVG(EXTRACT(EPOCH FROM (resolved_at - created_at)) / 3600) as avg_hours')
            ->value('avg_hours');

        return [
            'by_status'            => $totals,
            'overdue'              => $overdue,
            'avg_resolution_hours' => $avgResolutionHours !== null
                ? round((float) $avgResolutionHours, 1)
                : null,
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
