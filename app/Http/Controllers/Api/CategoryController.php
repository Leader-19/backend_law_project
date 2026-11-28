<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\Api\CategoryRequest;
use App\Services\Categories\ApiCategoriesService;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    public function __construct(private readonly ApiCategoriesService $categories) {}

    public function index(Request $request)
    {
        $categories = $this->categories->tree($request->user());

        return response()->json([
            'status' => 'success',
            'categories' => $categories,
        ]);
    }

    public function myCategories(Request $request)
    {
        $user = $request->user();

        if (! $user) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        $categories = $this->categories->forUser($user);
        if ($categories->isEmpty()) {
            return response()->json([
                'status' => 'success',
                'categories' => [],
            ]);
        }

        return response()->json([
            'status' => 'success',
            'categories' => $categories,
        ]);
    }

    public function show(Request $request, string $id)
    {
        $user = $request->user();
        $category = $this->categories->find($id);

        if (! $user->hasRole('Admin') && ! $user->hasCategoryPermission('view', $category)) {
            return response()->json(['status' => 'error', 'message' => 'You do not have access to view this category.'], 403);
        }

        $details = $this->categories->details($category, $user);
        $subcategories = $details['children'];
        $documents = $details['documents'];

        return response()->json([
            'status' => 'success',
            'category' => [
                'id' => $category->id,
                'title' => $category->title,
                'description' => $category->description,
                'parent_id' => $category->parent_id,
                'access_type' => $category->access_type,
                'parent' => $category->parent ? [
                    'id' => $category->parent->id,
                    'title' => $category->parent->title,
                ] : null,
                'documents_count' => $category->documents_count,
                'documents' => $documents,
                'subcategories' => $subcategories->map(fn ($sub) => [
                    'id' => $sub->id,
                    'title' => $sub->title,
                    'description' => $sub->description,
                    'parent_id' => $sub->parent_id,
                    'access_type' => $sub->access_type,
                    'documents_count' => $sub->documents_count,
                ]),
            ],
        ]);
    }

    public function store(CategoryRequest $request)
    {
        $category = $this->categories->create($request->validated(), $request->user()->id);

        return response()->json([
            'status' => 'success',
            'message' => 'Category created successfully.',
            'category' => $category,
        ], 201);
    }

    public function update(CategoryRequest $request, string $id)
    {
        $category = $this->categories->find($id);
        $this->authorize('update', $category);

        $category = $this->categories->update($category, $request->validated());

        return response()->json([
            'status' => 'success',
            'message' => 'Category updated successfully.',
            'category' => $category,
        ]);
    }

    public function destroy(string $id)
    {
        $category = $this->categories->find($id);
        $this->authorize('delete', $category);

        $this->categories->delete($category);

        return response()->noContent();
    }

}
