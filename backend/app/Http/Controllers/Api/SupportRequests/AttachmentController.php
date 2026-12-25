<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\SupportRequests;

use App\Http\Controllers\Api\Controller;
use App\Http\Requests\SupportRequests\StoreAttachmentRequest;
use App\Models\Attachment;
use App\Models\SupportRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AttachmentController extends Controller
{
    public function store(StoreAttachmentRequest $request, SupportRequest $ticket): JsonResponse
    {
        $this->authorize('create', [Attachment::class, $ticket]);

        $file = $request->file('file');
        $path = $file->store("tickets/{$ticket->ticket_code}", 'local');

        $attachment = $ticket->attachments()->create([
            'file_path' => $path,
            'mime_type' => $file->getMimeType(),
            'size_bytes' => $file->getSize(),
        ]);

        return response()->json($attachment, 201);
    }

    public function download(SupportRequest $ticket, Attachment $attachment): StreamedResponse|JsonResponse
    {
        if ($attachment->ticket_id !== $ticket->id) {
            return response()->json(['message' => 'Attachment does not belong to this support request.'], 404);
        }

        $this->authorize('view', $attachment);

        if (! Storage::disk('local')->exists($attachment->file_path)) {
            return response()->json(['message' => 'File not found on server.'], 404);
        }

        return Storage::disk('local')->download(
            $attachment->file_path,
            basename($attachment->file_path),
            ['Content-Type' => $attachment->mime_type ?? 'application/octet-stream']
        );
    }

    public function destroy(Request $request, SupportRequest $ticket, Attachment $attachment): JsonResponse
    {
        if ($attachment->ticket_id !== $ticket->id) {
            return response()->json(['message' => 'Attachment does not belong to this support request.'], 404);
        }

        $this->authorize('delete', $attachment);

        Storage::disk('local')->delete($attachment->file_path);
        $attachment->delete();

        return response()->json(null, 204);
    }
}
