<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Department;
use App\Models\SupportRequest;
use Illuminate\Support\Collection;

class ReportExporter
{
    /**
     * @return array<string, mixed>
     */
    public function summary(?int $departmentId = null): array
    {
        $base = SupportRequest::query();

        if ($departmentId !== null) {
            $base = $base->forDepartment($departmentId);
        }

        $totals = (clone $base)->selectRaw('status, COUNT(*) as count')
            ->groupBy('status')
            ->pluck('count', 'status')
            ->toArray();

        $byPriority = (clone $base)->selectRaw('priority, COUNT(*) as count')
            ->groupBy('priority')
            ->pluck('count', 'priority')
            ->toArray();

        $overdue = (clone $base)->overdue()->count();
        $unassigned = (clone $base)
            ->whereNull('assigned_to')
            ->whereIn('status', ['open', 'reopened'])
            ->count();
        $total = (int) array_sum($totals);

        $department = $departmentId !== null
            ? Department::query()->find($departmentId, ['id', 'code', 'name'])
            : null;

        $unmanagedDepartmentsCount = $departmentId === null
            ? Department::query()->where('is_active', true)->whereNull('facility_service_manager_id')->count()
            : 0;

        // Driver-portable average resolution time: pull only the timestamp
        // columns of resolved support requests and average the deltas in PHP,
        // so the same code path works on PostgreSQL and SQLite (tests).
        $resolved = (clone $base)
            ->whereNotNull('resolved_at')
            ->get(['resolved_at', 'created_at']);

        $avgResolutionHours = null;

        if ($resolved->isNotEmpty()) {
            $seconds = $resolved
                ->map(static fn (SupportRequest $t): float => (float) $t->resolved_at->diffInSeconds($t->created_at))
                ->sum();

            $avgResolutionHours = round($seconds / $resolved->count() / 3600, 1);
        }

        // Real agent performance aggregation across all matching support requests.
        $byAgent = (clone $base)
            ->whereNotNull('assigned_to')
            ->with('assignee:id,full_name')
            ->get(['assigned_to', 'status'])
            ->groupBy('assigned_to')
            ->map(static function (Collection $group): array {
                /** @var SupportRequest|null $first */
                $first = $group->first();
                $count = $group->count();
                $resolvedCount = $group->filter(
                    static fn (SupportRequest $t): bool => in_array($t->status->value, ['resolved', 'closed'], true)
                )->count();

                return [
                    'id' => (int) ($first?->assigned_to ?? 0),
                    'name' => $first?->assignee?->full_name ?? 'Unknown Technician',
                    'total' => $count,
                    'resolved' => $resolvedCount,
                    'pending' => $count - $resolvedCount,
                    'rate' => $count > 0 ? (int) round(($resolvedCount / $count) * 100) : 0,
                ];
            })
            ->sortByDesc('total')
            ->values()
            ->all();

        return [
            'total' => $total,
            'unassigned' => $unassigned,
            'department' => $department,
            'unmanaged_departments_count' => $unmanagedDepartmentsCount,
            'by_status' => $totals,
            'by_priority' => $byPriority,
            'overdue' => $overdue,
            'avg_resolution_hours' => $avgResolutionHours,
            'by_agent' => $byAgent,
        ];
    }

    /**
     * @return Collection<int, SupportRequest>
     */
    public function overdueTickets(?int $departmentId = null): Collection
    {
        $query = SupportRequest::overdue()->with(['student', 'department', 'category', 'assignee']);

        if ($departmentId !== null) {
            $query = $query->forDepartment($departmentId);
        }

        return $query->orderBy('due_at')->get();
    }
}
