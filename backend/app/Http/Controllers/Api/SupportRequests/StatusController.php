<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\SupportRequests;

use App\Enums\SupportRequestStatus;
use App\Http\Controllers\Api\Controller;
use App\Http\Requests\SupportRequests\UpdateStatusRequest;
use App\Models\SupportRequest;
use App\Services\WorkflowService;
use Illuminate\Http\JsonResponse;

class StatusController extends Controller
{
    public function __construct(private readonly WorkflowService $workflow) {}

    public function __invoke(UpdateStatusRequest $request, SupportRequest $ticket): JsonResponse
    {
        $this->authorize('updateStatus', $ticket);

        $to = SupportRequestStatus::from($request->validated()['status']);

        $this->workflow->transition($ticket, $to, $request->user());

        return response()->json(
            $ticket->fresh(['student', 'department', 'category', 'assignee', 'attachments', 'feedback'])
        );
    }
}
