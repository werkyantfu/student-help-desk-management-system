<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Enums\Role;
use App\Models\Category;
use App\Models\Department;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

/**
 * Read-only catalog endpoints used by the frontend forms.
 *
 * Departments and categories are needed by every authenticated role (the
 * support request submission form is student-facing), so exposing them only
 * under the admin API would break role separation. Only active rows are
 * returned, and nothing here can mutate data.
 */
class CatalogController extends Controller
{
    public function departments(): JsonResponse
    {
        return response()->json(
            Department::where('is_active', true)->orderBy('name')->get(['id', 'code', 'name'])
        );
    }

    public function categories(Request $request): JsonResponse
    {
        $query = Category::where('is_active', true)->orderBy('name');

        if ($request->filled('department_id')) {
            $query->where('department_id', (int) $request->input('department_id'));
        }

        return response()->json(
            $query->get(['id', 'department_id', 'name', 'default_priority', 'sla_hours'])
        );
    }

    /**
     * Active technicians, optionally scoped to a department. Used by the
     * facility service manager assignment control; therefore restricted to staff roles
     * that may assign support requests (facility_service_manager, admin) at the route level.
     */
    public function technicians(Request $request): JsonResponse
    {
        $query = User::where('role', Role::Technician->value)
            ->where('is_active', true)
            ->orderBy('full_name');

        if ($request->filled('department_id')) {
            $query->where('department_id', (int) $request->input('department_id'));
        }

        return response()->json(
            $query->get(['id', 'full_name', 'department_id'])
        );
    }
}
