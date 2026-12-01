<?php

namespace App\Http\Controllers\Api;

use App\Models\Category;
use Illuminate\Http\JsonResponse;

class CategoryController extends ApiController
{
    /**
     * GET /api/v1/categories
     * Список жанров с родительским жанром и количеством фильмов.
     */
    public function index(): JsonResponse
    {
        $categories = Category::query()
            ->with('parent')
            ->withCount('films') // удалённые фильмы не считаются (SoftDeletes)
            ->orderBy('id')
            ->get()
            ->map(fn (Category $category) => [
                'id' => $category->id,
                'name' => $category->name,
                'parentCategory' => $category->parent
                    ? ['id' => $category->parent->id, 'name' => $category->parent->name]
                    : null,
                'filmCount' => $category->films_count,
            ]);

        return response()->json(['categories' => $categories]);
    }
}
