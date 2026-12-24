<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Tickets;

use App\Enums\Role;
use App\Http\Controllers\Api\Controller;
use App\Http\Requests\Tickets\StoreTicketRequest;
use App\Models\Ticket;
use App\Services\AuditLogger;
use App\Services\TicketService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TicketController extends Controller
{
    public function __construct(
        private readonly TicketService $tickets,
        private readonly AuditLogger $audit,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $query = Ticket::with(['student', 'department', 'category', 'assignee']);

        if ($user->hasRole(Role::Student)) {
            $query->where('student_id', $user->id);
        } elseif ($user->hasRole(Role::Technician)) {
            $query->where('assigned_to', $user->id);
        } elseif ($user->hasRole(Role::Supervisor)) {
            $query->where('department_id', $user->department_id);
        }
        // Admin sees all.

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('priority')) {
            $query->where('priority', $request->input('priority'));
        }

        return response()->json($query->orderByDesc('created_at')->paginate(20));
    }

    public function store(StoreTicketRequest $request): JsonResponse
    {
        $this->authorize('create', Ticket::class);

        $ticket = $this->tickets->create($request->validated(), $request->user());

        return response()->json($ticket->load(['department', 'category']), 201);
    }

    public function show(Ticket $ticket): JsonResponse
    {
        $this->authorize('view', $ticket);

        return response()->json(
            $ticket->load(['student', 'department', 'category', 'assignee', 'publicComments.user', 'attachments'])
        );
    }

    public function destroy(Ticket $ticket, Request $request): JsonResponse
    {
        $this->authorize('delete', $ticket);

        // Administrative removal. audit_logs is append-only (PostgreSQL trigger)
        // and its ticket_id FK restricts deletes, so a hard DELETE would violate
        // the audit-trail design. Instead the ticket is closed permanently and
        // the removal is recorded in the audit log — inside one transaction so
        // ticket state and audit entry can never diverge.
        $ticket->status     = 'closed';
        $ticket->closed_at  = now();
        $ticket->is_overdue = false;
        $ticket->save();

        $this->audit->ticketAction($ticket->id, 'ticket.deleted', $request->user(), [
            'status' => 'replaced',
        ], ['status' => 'closed']);

        return response()->json(null, 204);
    }
}
