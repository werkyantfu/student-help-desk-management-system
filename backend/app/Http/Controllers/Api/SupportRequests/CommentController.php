<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\SupportRequests;

use App\Http\Controllers\Api\Controller;
use App\Http\Requests\SupportRequests\StoreCommentRequest;
use App\Models\SupportRequest;
use App\Models\SupportRequestComment;
use App\Services\AuditLogger;
use App\Services\NotificationService;
use Illuminate\Http\JsonResponse;

use Illuminate\Http\Request;

class CommentController extends Controller
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly NotificationService $notifications,
    ) {}

    public function index(Request $request, SupportRequest $ticket): JsonResponse
    {
        $this->authorize('viewAny', [SupportRequestComment::class, $ticket]);

        $query = $request->user()?->role->isStaff()
            ? $ticket->comments()
            : $ticket->publicComments();

        $comments = $query->with('user')->orderBy('created_at')->get();

        return response()->json($comments);
    }

    public function store(StoreCommentRequest $request, SupportRequest $ticket): JsonResponse
    {
        $this->authorize('create', [SupportRequestComment::class, $ticket]);

        $data = $request->validated();
        $user = $request->user();

        $comment = $ticket->comments()->create([
            'user_id' => $user->id,
            'message' => $data['message'],
            'is_internal' => $data['is_internal'] ?? false,
        ]);

        $this->audit->ticketAction($ticket->id, 'comment.added', $user, null, [
            'comment_id' => $comment->id,
            'is_internal' => $comment->is_internal,
        ]);

        $this->notifications->ticketCommented($ticket, $comment, $user);

        return response()->json($comment->load('user'), 201);
    }
}
