<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Services\ReportExporter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class ReportController extends Controller
{
    public function __construct(private readonly ReportExporter $exporter) {}

    public function summary(Request $request): JsonResponse
    {
        $departmentId = $request->filled('department_id')
            ? (int) $request->input('department_id')
            : null;

        return response()->json($this->exporter->summary($departmentId));
    }

    public function overdue(Request $request): JsonResponse
    {
        $departmentId = $request->filled('department_id')
            ? (int) $request->input('department_id')
            : null;

        return response()->json($this->exporter->overdueTickets($departmentId));
    }
}
