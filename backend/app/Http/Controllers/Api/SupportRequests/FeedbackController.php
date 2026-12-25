<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\SupportRequests;

use App\Http\Controllers\Api\Controller;
use App\Http\Requests\SupportRequests\StoreFeedbackRequest;
use App\Models\Feedback;
use App\Models\SupportRequest;
use Illuminate\Http\JsonResponse;

class FeedbackController extends Controller
{
    public function store(StoreFeedbackRequest $request, SupportRequest $ticket): JsonResponse
    {
        $this->authorize('create', [Feedback::class, $ticket]);

        $feedback = $ticket->feedback()->create([
            'student_id' => $request->user()->id,
            'rating' => $request->validated()['rating'],
            'comment' => $request->validated()['comment'] ?? null,
        ]);

        return response()->json($feedback, 201);
    }
}
