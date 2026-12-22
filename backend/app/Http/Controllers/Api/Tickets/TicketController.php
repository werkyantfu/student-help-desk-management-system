<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Tickets;

use App\Enums\Role;
use App\Http\Requests\Tickets\StoreTicketRequest;
use App\Models\Category;
use App\Models\Ticket;
use App\Services\AuditLogger;
use App\Services\SlaService;
use App\Services\TicketCodeService;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class TicketController extends Controller
{
    public function __construct(
        private readonly TicketCodeService $codes,
        private readonly SlaService $sla,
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

        $tickets = $query->orderByDesc('created_at')->paginate(20);

        return response()->json($tickets);
    }

    public function store(StoreTicketRequest $request): JsonResponse
    {
        $data = $request->validated();

        /** @var Category $category */
        $category = Category::findOrFail($data['category_id']);

        $code  = $this->codes->next();
        $dueAt = $this->sla->dueAt($category, CarbonImmutable::now());

        $ticket = Ticket::create([
            'ticket_code'   => $code,
            'student_id'    => $request->user()->id,
            'department_id' => $data['department_id'],
            'category_id'   => $data['category_id'],
            'title'         => $data['title'],
            'description'   => $data['description'],
            'building_room' => $data['building_room'],
            'priority'      => $data['priority'] ?? $category->default_priority->value,
            'due_at'        => $dueAt,
        ]);

        $this->audit->ticketAction($ticket->id, 'ticket.created', $request->user());

        return response()->json($ticket->load(['department', 'category']), 201);
    }

    public function show(Ticket $ticket): JsonResponse
    {
        return response()->json(
            $ticket->load(['student', 'department', 'category', 'assignee', 'publicComments.user', 'attachments'])
        );
    }

    public function destroy(Ticket $ticket, Request $request): JsonResponse
    {
        $this->audit->ticketAction($ticket->id, 'ticket.deleted', $request->user());
        $ticket->delete();

        return response()->json(null, 204);
    }
}
