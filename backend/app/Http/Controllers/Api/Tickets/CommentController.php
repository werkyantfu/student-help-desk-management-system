<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Tickets;

use App\Http\Controllers\Api\Controller;
use App\Http\Requests\Tickets\StoreCommentRequest;
use App\Models\Ticket;
use App\Models\TicketComment;
use App\Services\AuditLogger;
use App\Services\NotificationService;
use Illuminate\Http\JsonResponse;

class CommentController extends Controller
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly NotificationService $notifications,
    ) {}

    public function index(Ticket $ticket): JsonResponse
    {
        $this->authorize('viewAny', [TicketComment::class, $ticket]);

        $comments = $ticket->publicComments()->with('user')->orderBy('created_at')->get();

        return response()->json($comments);
    }

    public function store(StoreCommentRequest $request, Ticket $ticket): JsonResponse
    {
        $this->authorize('create', [TicketComment::class, $ticket]);

        $data = $request->validated();
        $user = $request->user();

        $comment = $ticket->comments()->create([
            'user_id'     => $user->id,
            'message'     => $data['message'],
            'is_internal' => $data['is_internal'] ?? false,
        ]);

        $this->audit->ticketAction($ticket->id, 'comment.added', $user, null, [
            'comment_id'  => $comment->id,
            'is_internal' => $comment->is_internal,
        ]);

        $this->notifications->ticketCommented($ticket, $comment, $user);

        return response()->json($comment->load('user'), 201);
    }
}
