<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Admin;

use App\Models\AuditLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class AuditLogController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $logs = AuditLog::with('actor')
            ->when($request->filled('entity_type'), fn ($q) => $q->where('entity_type', $request->input('entity_type')))
            ->when($request->filled('ticket_id'), fn ($q) => $q->forTicket((int) $request->input('ticket_id')))
            ->orderByDesc('created_at')
            ->paginate(50);

        return response()->json($logs);
    }

    public function forTicket(int $ticketId): JsonResponse
    {
        $logs = AuditLog::with('actor')
            ->forTicket($ticketId)
            ->orderBy('created_at')
            ->get();

        return response()->json($logs);
    }
}
