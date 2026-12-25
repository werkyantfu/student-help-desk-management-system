<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\SupportRequests;

use App\Http\Controllers\Api\Controller;
use App\Http\Requests\SupportRequests\ReopenSupportRequestRequest;
use App\Models\SupportRequest;
use App\Services\WorkflowService;
use Illuminate\Http\JsonResponse;

class ReopenController extends Controller
{
    public function __construct(private readonly WorkflowService $workflow) {}

    public function __invoke(ReopenSupportRequestRequest $request, SupportRequest $ticket): JsonResponse
    {
        $this->authorize('reopen', $ticket);

        $this->workflow->reopen($ticket, $request->user(), $request->validated()['reason']);

        return response()->json(
            $ticket->fresh(['student', 'department', 'category', 'assignee', 'attachments', 'feedback'])
        );
    }
}
