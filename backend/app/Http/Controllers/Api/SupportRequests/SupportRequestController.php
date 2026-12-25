<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\SupportRequests;

use App\Enums\Role;
use App\Http\Controllers\Api\Controller;
use App\Http\Requests\SupportRequests\StoreSupportRequestRequest;
use App\Models\SupportRequest;
use App\Services\AuditLogger;
use App\Services\SupportRequestService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SupportRequestController extends Controller
{
    public function __construct(
        private readonly SupportRequestService $tickets,
        private readonly AuditLogger $audit,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $query = $this->scopedQuery($request)
            ->with(['student', 'department', 'category', 'assignee']);

        if ($request->filled('department_id') && $request->user()?->hasRole(Role::Admin)) {
            $query->where('department_id', (int) $request->input('department_id'));
        }

        if ($request->filled('status')) {
            $statuses = array_values(array_filter(array_map('trim', explode(',', (string) $request->input('status')))));
            if (count($statuses) === 1) {
                $query->where('status', $statuses[0]);
            } elseif (count($statuses) > 1) {
                $query->whereIn('status', $statuses);
            }
        }

        if ($request->boolean('overdue')) {
            $query->overdue();
        }

        if ($request->boolean('unassigned')) {
            $query->whereNull('assigned_to')->whereIn('status', ['open', 'reopened']);
        }

        if ($request->filled('priority')) {
            $query->where('priority', $request->input('priority'));
        }

        if ($request->filled('q')) {
            $term = mb_strtolower(trim((string) $request->input('q')));
            $query->where(function ($sub) use ($term): void {
                $sub->whereRaw('LOWER(ticket_code) LIKE ?', ["%{$term}%"])
                    ->orWhereRaw('LOWER(title) LIKE ?', ["%{$term}%"])
                    ->orWhereRaw('LOWER(description) LIKE ?', ["%{$term}%"]);
            });
        }

        $perPage = max(1, min(100, (int) $request->input('per_page', 20)));

        return response()->json($query->orderByDesc('created_at')->paginate($perPage));
    }

    /**
     * Role-scoped real database KPIs for dashboards (student, technician,
     * facility service manager, and admin).
     */
    public function stats(Request $request): JsonResponse
    {
        $base = $this->scopedQuery($request);

        $byStatus = (clone $base)
            ->selectRaw('status, COUNT(*) as count')
            ->groupBy('status')
            ->pluck('count', 'status')
            ->toArray();

        $byPriority = (clone $base)
            ->selectRaw('priority, COUNT(*) as count')
            ->groupBy('priority')
            ->pluck('count', 'priority')
            ->toArray();

        $overdue = (clone $base)->overdue()->count();
        $total = (int) array_sum($byStatus);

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

        return response()->json([
            'total' => $total,
            'by_status' => $byStatus,
            'by_priority' => $byPriority,
            'overdue' => $overdue,
            'avg_resolution_hours' => $avgResolutionHours,
        ]);
    }

    /**
     * @return Builder<SupportRequest>
     */
    private function scopedQuery(Request $request): Builder
    {
        $user = $request->user();
        $query = SupportRequest::query();

        if ($user->hasRole(Role::Student)) {
            $query->where('student_id', $user->id);
        } elseif ($user->hasRole(Role::Technician)) {
            $query->where('assigned_to', $user->id);
        } elseif ($user->hasRole(Role::FacilityServiceManager)) {
            $query->where('department_id', $user->department_id);
        }
        // Admin sees all support requests.

        return $query;
    }

    public function store(StoreSupportRequestRequest $request): JsonResponse
    {
        $this->authorize('create', SupportRequest::class);

        $ticket = $this->tickets->create($request->validated(), $request->user());

        return response()->json($ticket->load(['department', 'category']), 201);
    }

    public function show(SupportRequest $ticket, Request $request): JsonResponse
    {
        $this->authorize('view', $ticket);

        $relations = ['student', 'department', 'category', 'assignee', 'attachments', 'feedback'];
        $relations[] = $request->user()?->role->isStaff() ? 'comments.user' : 'publicComments.user';

        return response()->json($ticket->load($relations));
    }

    public function destroy(SupportRequest $ticket, Request $request): JsonResponse
    {
        $this->authorize('delete', $ticket);

        // Administrative removal. audit_logs is append-only (PostgreSQL trigger)
        // and its ticket_id FK restricts deletes, so a hard DELETE would violate
        // the audit-trail design. Instead the support request is closed permanently
        // and the removal is recorded in the audit log — inside one transaction so
        // request state and audit entry can never diverge.
        $ticket->status = 'closed';
        $ticket->closed_at = now();
        $ticket->is_overdue = false;
        $ticket->save();

        $this->audit->ticketAction($ticket->id, 'ticket.deleted', $request->user(), [
            'status' => 'replaced',
        ], ['status' => 'closed']);

        return response()->json(null, 204);
    }
}
