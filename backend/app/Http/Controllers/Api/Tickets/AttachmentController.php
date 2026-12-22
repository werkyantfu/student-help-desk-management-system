<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Tickets;

use App\Models\Attachment;
use App\Models\Ticket;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Storage;

class AttachmentController extends Controller
{
    public function store(Request $request, Ticket $ticket): JsonResponse
    {
        $request->validate([
            'file' => [
                'required',
                'file',
                'max:5120',
                'mimes:jpeg,png,pdf',
            ],
        ]);

        $file = $request->file('file');
        $path = $file->store("tickets/{$ticket->ticket_code}", 'local');

        $attachment = $ticket->attachments()->create([
            'file_path'  => $path,
            'mime_type'  => $file->getMimeType(),
            'size_bytes' => $file->getSize(),
        ]);

        return response()->json($attachment, 201);
    }

    public function destroy(Ticket $ticket, Attachment $attachment): JsonResponse
    {
        if ($attachment->ticket_id !== $ticket->id) {
            return response()->json(['message' => 'Attachment does not belong to this ticket.'], 404);
        }

        Storage::disk('local')->delete($attachment->file_path);
        $attachment->delete();

        return response()->json(null, 204);
    }
}
