<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCategoryRequest;
use App\Http\Requests\UpdateCategoryRequest;
use App\Http\Resources\CategoryResource;
use App\Models\Category;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $categories = $request->user()
            ->categories()
            ->orderBy('name')
            ->get();

        return response()->json([
            'categories' => CategoryResource::collection($categories)->resolve(),
        ]);
    }

    public function store(StoreCategoryRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $user = $request->user();

        $category = $user->categories()->create([
            'name' => $validated['name'],
            'color' => $validated['color'] ?? '#64748B',
        ]);

        return response()->json([
            'message' => 'Category created successfully.',
            'category' => CategoryResource::make($category)->resolve(),
        ], 201);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $category = $this->findOwnedCategory($request, $id);

        return response()->json([
            'category' => CategoryResource::make($category)->resolve(),
        ]);
    }

    public function update(UpdateCategoryRequest $request, int $id): JsonResponse
    {
        $category = $this->findOwnedCategory($request, $id);
        $validated = $request->validated();

        $category->fill([
            'name' => $validated['name'] ?? $category->name,
            'color' => $validated['color'] ?? $category->color,
        ]);
        $category->save();

        return response()->json([
            'message' => 'Category updated successfully.',
            'category' => CategoryResource::make($category->fresh())->resolve(),
        ]);
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $category = $this->findOwnedCategory($request, $id);

        $category->delete();

        return response()->json([
            'message' => 'Category deleted successfully.',
        ]);
    }

    private function findOwnedCategory(Request $request, int $id): Category
    {
        return $request->user()->categories()->findOrFail($id);
    }
}
