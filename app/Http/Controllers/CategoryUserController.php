<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\User;
use App\Http\Requests\Categories\CategoryPermissionRequest;
use App\Http\Requests\Categories\CategoryUserIndexRequest;
use App\Http\Requests\Categories\StoreCategoryTeamRequest;
use App\Http\Requests\Categories\StoreCategoryUserRequest;
use App\Services\Categories\CategoryUsersService;
use Inertia\Inertia;

class CategoryUserController extends Controller
{
    public function __construct(private readonly CategoryUsersService $users) {}

    public function index(CategoryUserIndexRequest $request, Category $category)
    {
        $this->authorize('manage', $category);

        $filters = $request->validated();
        $perPage = (int) ($filters['per_page'] ?? 10);
        $search = trim((string) ($filters['search'] ?? ''));
        $data = $this->users->indexData($category, $perPage, $search, (int) $request->user()->id);

        return Inertia::render('Category/CategoryPermissions', [
            'category' => $category->only(['id', 'title', 'description']),
            ...$data,
            'filters' => [
                'search' => $search,
                'per_page' => $perPage,
            ],
            'permissions' => ['view', 'create', 'edit', 'delete', 'manage'],
        ]);
    }

    public function store(StoreCategoryUserRequest $request, Category $category)
    {
        $this->authorize('manage', $category);

        if ($request->has('assignments')) {
            $validated = $request->validated();
            $this->users->assignMany($category, $validated['assignments']);

            return back()->with('success', 'Permissions assigned successfully!');
        }

        $validated = $request->validated();
        $this->users->assign($category, (int) $validated['user_id'], $validated['permission']);

        return back()->with('success', 'Permission assigned successfully!');
    }

    public function update(CategoryPermissionRequest $request, Category $category, User $user)
    {
        $this->authorize('manage', $category);

        $this->users->update($category, (int) $user->id, $request->validated('permission'));

        return back()->with('success', 'Permission updated successfully!');
    }

    public function destroy(Category $category, User $user)
    {
        $this->authorize('manage', $category);
        $this->users->remove($category, (int) $user->id);

        return back()->with('success', 'Permission removed successfully!');
    }

    public function storeTeam(StoreCategoryTeamRequest $request, Category $category)
    {
        $this->authorize('manage', $category);

        $validated = $request->validated();
        $this->users->assignTeam($category, (int) $validated['role_id'], $validated['permission']);

        return back()->with('success', 'Team permission assigned successfully!');
    }

    public function updateTeam(CategoryPermissionRequest $request, Category $category, \Spatie\Permission\Models\Role $role)
    {
        $this->authorize('manage', $category);

        $this->users->updateTeam($category, (int) $role->id, $request->validated('permission'));

        return back()->with('success', 'Team permission updated successfully!');
    }

    public function destroyTeam(Category $category, \Spatie\Permission\Models\Role $role)
    {
        $this->authorize('manage', $category);
        $this->users->removeTeam($category, (int) $role->id);

        return back()->with('success', 'Team permission removed successfully!');
    }
}
