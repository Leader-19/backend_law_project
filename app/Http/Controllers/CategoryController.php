<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Document;
use App\Http\Requests\Categories\BulkDestroyCategoriesRequest;
use App\Http\Requests\Categories\CategoryIndexRequest;
use App\Http\Requests\Categories\StoreCategoryRequest;
use App\Http\Requests\Categories\UpdateCategoryRequest;
use App\Services\Categories\CategoriesService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class CategoryController extends Controller
{
    public function __construct(
        protected CategoriesService $service
    ) {}

    /**
     * Cached parent list for selectors.
     */
    private function getParents(?array $viewableIds = null)
    {
        return $this->service->parents($viewableIds);
    }

    public function index(CategoryIndexRequest $request)
    {
        $this->authorize('viewAny', Category::class);

        $filters = $request->validated();
        $perPage = (int) ($filters['per_page'] ?? 10);
        $parentIds = $filters['parent_ids'] ?? [];

        $user = $request->user();
        $isAdmin = $user->hasRole('Admin');
        $viewableIds = $isAdmin ? null : $user->getViewableCategoryIds();

        $paginated = $this->service->paginateVisible($perPage, $parentIds, $viewableIds)
            ->appends($request->except('page'));

        // Avoid N+1: load current user's permissions in one query
        $userPermissions = [];
        if (! $isAdmin) {
            $categoryIds = collect($paginated->items())->pluck('id')->all();
            $userPermissions = $this->service->userPermissionsForCategories((int) $user->id, $categoryIds);
        }

        $categories = collect($paginated->items())->map(function ($category) use ($isAdmin, $userPermissions, $viewableIds) {
            return [
                'id' => $category->id,
                'title' => $category->title,
                'description' => $category->description,
                'access_type' => $category->access_type,
                'parent_id' => $category->parent_id,
                'parent_title' => ($isAdmin || in_array($category->parent_id, $viewableIds ?? [], true))
                    ? $category->parent?->title
                    : null,
                'documents_count' => $category->documents_count ?? 0,
                'user_permissions' => $isAdmin
                    ? ['manage']
                    : ($userPermissions[$category->id] ?? ['view']),
            ];
        })->toArray();

        return Inertia::render('Category/CategoryIndex', [
            'categories' => $categories,
            'parents' => $this->getParents($viewableIds),
            'selectedParentIds' => $parentIds,
            'pagination' => [
                'current_page' => $paginated->currentPage(),
                'last_page' => $paginated->lastPage(),
                'per_page' => $paginated->perPage(),
                'total' => $paginated->total(),
            ],
        ]);
    }

    public function create()
    {
        $this->authorize('create', Category::class);

        return Inertia::render('Category/CategoryCreate', [
            'parents' => $this->getParents(),
        ]);
    }

    public function store(StoreCategoryRequest $request)
    {
        $this->authorize('create', Category::class);

        $this->service->store($request->validated(), (int) $request->user()->id);

        $this->service->clearCaches();

        return redirect()->route('categories.index')
            ->with('success', 'Category created successfully!');
    }

    public function show(Request $request, Category $category)
    {
        $this->authorize('view', $category);

        $user = $request->user();
        $isAdmin = $user->hasRole('Admin');
        $viewableIds = $isAdmin ? null : $user->getViewableCategoryIds();

        $data = $this->service->detailData($category, $viewableIds);
        $documents = $data['documents'];

        return Inertia::render('Category/CategoryDetails', [
            'category' => $category,
            'categories' => $data['categories'],
            'documents' => $documents->items(),
            'subcategories' => $data['subcategories'],
            'pagination' => [
                'current_page' => $documents->currentPage(),
                'last_page' => $documents->lastPage(),
                'per_page' => $documents->perPage(),
                'total' => $documents->total(),
            ],
        ]);
    }

    public function dashboard(Request $request, Category $category)
    {
        $this->authorize('view', $category);

        $user = $request->user();
        $isAdmin = $user->hasRole('Admin');

        $data = $this->service->dashboardData($category, (int) $user->id, $isAdmin);
        $category = $data['category'];
        $documents = $data['documents'];

        return Inertia::render('Category/CategoryDashboard', [
            'category' => [
                'id' => $category->id,
                'title' => $category->title,
                'description' => $category->description,
                'access_type' => $category->access_type,
                'parent_id' => $category->parent_id,
                'documents_count' => $category->documents_count,
            ],
            'documents' => $documents->items(),
            'pagination' => [
                'current_page' => $documents->currentPage(),
                'last_page' => $documents->lastPage(),
                'per_page' => $documents->perPage(),
                'total' => $documents->total(),
            ],
            'user_permissions' => $data['user_permissions'],
        ]);
    }

    public function edit(string $id)
    {
        $category = $this->service->find($id);
        $this->authorize('update', $category);

        $excludeIds = $this->service->descendantIds((int) $id);

        return Inertia::render('Category/CategoryUpdate', [
            'category' => $category,
            'parents' => $this->service->parentCandidates($excludeIds),
        ]);
    }

    public function update(UpdateCategoryRequest $request, string $id)
    {
        $category = $this->service->find($id);
        $this->authorize('update', $category);

        $this->service->update($request->validated(), $id);

        $this->service->clearCaches();

        return redirect()->route('categories.index')
            ->with('success', 'Category updated successfully!');
    }

    public function destroy(string $id)
    {
        $category = $this->service->find($id);
        $this->authorize('delete', $category);

        $this->service->delete($id);

        $this->service->clearCaches();

        return redirect()->route('categories.index')
            ->with('success', 'Category deleted successfully!');
    }

    public function bulkDestroy(BulkDestroyCategoriesRequest $request)
    {
        $validated = $request->validated();

        $categories = $this->service->findMany($validated['ids']);

        foreach ($categories as $category) {
            $this->authorize('delete', $category);
            $this->service->delete($category->id);
        }

        $this->service->clearCaches();

        return redirect()->route('categories.index')
            ->with('success', 'Selected categories deleted successfully!');
    }

}
