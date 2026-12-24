<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Tickets;

use App\Http\Controllers\Api\Controller;
use App\Http\Requests\Tickets\StoreAttachmentRequest;
use App\Models\Attachment;
use App\Models\Ticket;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class AttachmentController extends Controller
{
    public function store(StoreAttachmentRequest $request, Ticket $ticket): JsonResponse
    {
        $this->authorize('create', [Attachment::class, $ticket]);

        $file = $request->file('file');
        $path = $file->store("tickets/{$ticket->ticket_code}", 'local');

        $attachment = $ticket->attachments()->create([
            'file_path'  => $path,
            'mime_type'  => $file->getMimeType(),
            'size_bytes' => $file->getSize(),
        ]);

        return response()->json($attachment, 201);
    }

    public function destroy(Request $request, Ticket $ticket, Attachment $attachment): JsonResponse
    {
        if ($attachment->ticket_id !== $ticket->id) {
            return response()->json(['message' => 'Attachment does not belong to this ticket.'], 404);
        }

        $this->authorize('delete', $attachment);

        Storage::disk('local')->delete($attachment->file_path);
        $attachment->delete();

        return response()->json(null, 204);
    }
}
