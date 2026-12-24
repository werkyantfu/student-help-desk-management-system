<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Tickets;

use App\Http\Controllers\Api\Controller;
use App\Http\Requests\Tickets\ReopenTicketRequest;
use App\Models\Ticket;
use App\Services\WorkflowService;
use Illuminate\Http\JsonResponse;

class ReopenController extends Controller
{
    public function __construct(private readonly WorkflowService $workflow) {}

    public function __invoke(ReopenTicketRequest $request, Ticket $ticket): JsonResponse
    {
        $this->authorize('reopen', $ticket);

        $this->workflow->reopen($ticket, $request->user(), $request->validated()['reason']);

        return response()->json($ticket->fresh());
    }
}
