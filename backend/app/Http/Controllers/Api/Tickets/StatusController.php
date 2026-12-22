<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Tickets;

use App\Enums\TicketStatus;
use App\Http\Requests\Tickets\UpdateStatusRequest;
use App\Models\Ticket;
use App\Services\WorkflowService;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;

class StatusController extends Controller
{
    public function __construct(private readonly WorkflowService $workflow) {}

    public function __invoke(UpdateStatusRequest $request, Ticket $ticket): JsonResponse
    {
        $to = TicketStatus::from($request->validated()['status']);

        $this->workflow->transition($ticket, $to, $request->user());

        return response()->json($ticket->fresh());
    }
}
