<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Tickets;

use App\Http\Requests\Tickets\AssignTicketRequest;
use App\Models\Ticket;
use App\Models\User;
use App\Services\WorkflowService;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;

class AssignmentController extends Controller
{
    public function __construct(private readonly WorkflowService $workflow) {}

    public function __invoke(AssignTicketRequest $request, Ticket $ticket): JsonResponse
    {
        /** @var User $technician */
        $technician = User::findOrFail($request->validated()['technician_id']);

        $this->workflow->assign($ticket, $technician, $request->user());

        return response()->json($ticket->fresh()->load('assignee'));
    }
}
