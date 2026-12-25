<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\KnowledgeBase;

use App\Models\KnowledgeBaseArticle;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class ArticleController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = KnowledgeBaseArticle::with(['department', 'author']);

        // Non-staff sees only published articles.
        if (! $request->user()?->role->isStaff()) {
            $query->published();
        }

        if ($request->filled('department_id')) {
            $query->forDepartment((int) $request->input('department_id'));
        }

        if ($request->filled('q')) {
            $term = mb_strtolower(trim((string) $request->input('q')));
            $query->where(function ($sub) use ($term): void {
                $sub->whereRaw('LOWER(title) LIKE ?', ["%{$term}%"])
                    ->orWhereRaw('LOWER(body) LIKE ?', ["%{$term}%"]);
            });
        }

        $perPage = max(1, min(100, (int) $request->input('per_page', 12)));

        return response()->json($query->orderByDesc('updated_at')->paginate($perPage));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'department_id' => ['required', 'integer', 'exists:departments,id'],
            'title' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string'],
            'is_published' => ['sometimes', 'boolean'],
        ]);

        $article = KnowledgeBaseArticle::create([
            ...$data,
            'author_id' => $request->user()->id,
        ]);

        return response()->json($article, 201);
    }

    public function show(Request $request, KnowledgeBaseArticle $article): JsonResponse
    {
        if (! $article->is_published && ! $request->user()?->role->isStaff()) {
            return response()->json(['message' => 'Article not found.'], 404);
        }

        return response()->json($article->load(['department', 'author']));
    }

    public function update(Request $request, KnowledgeBaseArticle $article): JsonResponse
    {
        $data = $request->validate([
            'title' => ['sometimes', 'string', 'max:255'],
            'body' => ['sometimes', 'string'],
            'is_published' => ['sometimes', 'boolean'],
        ]);

        $article->update($data);

        return response()->json($article->fresh());
    }

    public function destroy(KnowledgeBaseArticle $article): JsonResponse
    {
        $article->delete();

        return response()->json(null, 204);
    }
}
