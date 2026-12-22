<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Tickets;

use App\Enums\TicketStatus;
use App\Http\Requests\Tickets\StoreFeedbackRequest;
use App\Models\Ticket;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;

class FeedbackController extends Controller
{
    public function store(StoreFeedbackRequest $request, Ticket $ticket): JsonResponse
    {
        if (! in_array($ticket->status, [TicketStatus::Resolved, TicketStatus::Closed], true)) {
            return response()->json(['message' => 'Feedback can only be submitted for resolved or closed tickets.'], 422);
        }

        if ($ticket->feedback()->exists()) {
            return response()->json(['message' => 'Feedback already submitted for this ticket.'], 409);
        }

        $feedback = $ticket->feedback()->create([
            'student_id' => $request->user()->id,
            'rating'     => $request->validated()['rating'],
            'comment'    => $request->validated()['comment'] ?? null,
        ]);

        return response()->json($feedback, 201);
    }
}
