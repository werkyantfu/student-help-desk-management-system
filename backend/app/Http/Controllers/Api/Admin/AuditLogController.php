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
        $perPage = max(1, min(100, (int) $request->input('per_page', 25)));

        $logs = AuditLog::with('actor')
            ->when($request->filled('entity_type'), fn ($q) => $q->where('entity_type', $request->input('entity_type')))
            ->when($request->filled('ticket_id'), fn ($q) => $q->forTicket((int) $request->input('ticket_id')))
            ->when($request->filled('action'), function ($q) use ($request): void {
                $term = mb_strtolower(trim((string) $request->input('action')));
                $q->whereRaw('LOWER(action) LIKE ?', ["%{$term}%"]);
            })
            ->when($request->filled('q'), function ($q) use ($request): void {
                $term = mb_strtolower(trim((string) $request->input('q')));
                $q->where(function ($sub) use ($term): void {
                    $sub->whereRaw('LOWER(action) LIKE ?', ["%{$term}%"])
                        ->orWhereRaw('LOWER(entity_type) LIKE ?', ["%{$term}%"]);
                });
            })
            ->orderByDesc('created_at')
            ->paginate($perPage);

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
