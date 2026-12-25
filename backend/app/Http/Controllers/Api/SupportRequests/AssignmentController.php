<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\SupportRequests;

use App\Http\Controllers\Api\Controller;
use App\Http\Requests\SupportRequests\AssignSupportRequestRequest;
use App\Models\SupportRequest;
use App\Models\User;
use App\Services\AssignmentService;
use Illuminate\Http\JsonResponse;

class AssignmentController extends Controller
{
    public function __construct(private readonly AssignmentService $assignments) {}

    public function __invoke(AssignSupportRequestRequest $request, SupportRequest $ticket): JsonResponse
    {
        $this->authorize('assign', $ticket);

        /** @var User $technician */
        $technician = User::findOrFail($request->validated()['technician_id']);

        $this->assignments->assign($ticket, $technician, $request->user());

        return response()->json(
            $ticket->fresh(['student', 'department', 'category', 'assignee', 'attachments', 'feedback'])
        );
    }
}
