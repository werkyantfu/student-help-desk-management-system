<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Admin;

use App\Enums\Priority;
use App\Http\Requests\Admin\StoreCategoryRequest;
use App\Models\Category;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Validation\Rules\Enum;

class CategoryController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(Category::with('department')->orderBy('name')->get());
    }

    public function store(StoreCategoryRequest $request): JsonResponse
    {
        $category = Category::create($request->validated());

        return response()->json($category->load('department'), 201);
    }

    public function show(Category $category): JsonResponse
    {
        return response()->json($category->load('department'));
    }

    public function update(Request $request, Category $category): JsonResponse
    {
        $data = $request->validate([
            'department_id' => ['sometimes', 'integer', 'exists:departments,id'],
            'name' => ['sometimes', 'string', 'max:150'],
            'default_priority' => ['sometimes', new Enum(Priority::class)],
            'sla_hours' => ['sometimes', 'integer', 'min:1', 'max:720'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $category->update($data);

        return response()->json($category->fresh('department'));
    }

    public function destroy(Category $category): JsonResponse
    {
        $category->delete();

        return response()->json(null, 204);
    }
}
