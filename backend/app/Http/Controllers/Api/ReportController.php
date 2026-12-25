<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Enums\Role;
use App\Services\ReportExporter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class ReportController extends Controller
{
    public function __construct(private readonly ReportExporter $exporter) {}

    public function summary(Request $request): JsonResponse
    {
        return response()->json($this->exporter->summary($this->scopedDepartmentId($request)));
    }

    public function overdue(Request $request): JsonResponse
    {
        return response()->json($this->exporter->overdueTickets($this->scopedDepartmentId($request)));
    }

    private function scopedDepartmentId(Request $request): ?int
    {
        $user = $request->user();

        if ($user !== null && $user->hasRole(Role::FacilityServiceManager)) {
            return $user->department_id;
        }

        return $request->filled('department_id')
            ? (int) $request->input('department_id')
            : null;
    }
}
