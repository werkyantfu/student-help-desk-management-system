<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Tickets;

use App\Http\Requests\Tickets\ReopenTicketRequest;
use App\Models\Ticket;
use App\Services\WorkflowService;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;

class ReopenController extends Controller
{
    public function __construct(private readonly WorkflowService $workflow) {}

    public function __invoke(ReopenTicketRequest $request, Ticket $ticket): JsonResponse
    {
        $this->workflow->reopen($ticket, $request->user(), $request->validated()['reason']);

        return response()->json($ticket->fresh());
    }
}
