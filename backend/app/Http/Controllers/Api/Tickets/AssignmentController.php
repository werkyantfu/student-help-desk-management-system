<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Tickets;

use App\Http\Controllers\Api\Controller;
use App\Http\Requests\Tickets\AssignTicketRequest;
use App\Models\Ticket;
use App\Models\User;
use App\Services\AssignmentService;
use App\Services\WorkflowService;
use Illuminate\Http\JsonResponse;

class AssignmentController extends Controller
{
    public function __construct(private readonly AssignmentService $assignments) {}

    public function __invoke(AssignTicketRequest $request, Ticket $ticket): JsonResponse
    {
        $this->authorize('assign', $ticket);

        /** @var User $technician */
        $technician = User::findOrFail($request->validated()['technician_id']);

        $this->assignments->assign($ticket, $technician, $request->user());

        return response()->json($ticket->fresh()->load('assignee'));
    }
}
