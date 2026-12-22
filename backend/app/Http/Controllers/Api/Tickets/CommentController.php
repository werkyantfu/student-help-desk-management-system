<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Tickets;

use App\Enums\Role;
use App\Http\Requests\Tickets\StoreCommentRequest;
use App\Models\Ticket;
use App\Services\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;

class CommentController extends Controller
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function index(Ticket $ticket): JsonResponse
    {
        $comments = $ticket->publicComments()->with('user')->orderBy('created_at')->get();

        return response()->json($comments);
    }

    public function store(StoreCommentRequest $request, Ticket $ticket): JsonResponse
    {
        $data = $request->validated();
        $user = $request->user();

        // Only staff may post internal notes.
        $isInternal = ($data['is_internal'] ?? false) && $user->role->isStaff();

        $comment = $ticket->comments()->create([
            'user_id'     => $user->id,
            'message'     => $data['message'],
            'is_internal' => $isInternal,
        ]);

        $this->audit->ticketAction($ticket->id, 'comment.added', $user, null, [
            'comment_id'  => $comment->id,
            'is_internal' => $isInternal,
        ]);

        return response()->json($comment->load('user'), 201);
    }
}
