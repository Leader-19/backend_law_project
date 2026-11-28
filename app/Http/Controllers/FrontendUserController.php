<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Http\Requests\Users\AssignFrontendUserPlanRequest;
use App\Http\Requests\Users\FrontendUserCategoriesIndexRequest;
use App\Http\Requests\Users\FrontendUserIndexRequest;
use App\Http\Requests\Users\StoreFrontendUserCategoriesRequest;
use App\Http\Requests\Users\UpdateFrontendUserRequest;
use App\Services\Users\FrontendUsersService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class FrontendUserController extends Controller
{
    public function __construct(private readonly FrontendUsersService $users) {}

    public function index(FrontendUserIndexRequest $request)
    {
        $this->authorize('viewAny', User::class);

        $perPage = $request->validated('per_page', 10);
        $search = trim((string) $request->validated('search', ''));

        $users = $this->users->paginate($perPage, $search)
            ->through(function ($user) {
                return [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'avatar_url' => $user->avatar_url,
                    'roles' => $user->roles->pluck('name'),
                    'created_at' => $user->created_at?->diffForHumans(),
                ];
            });

        return Inertia::render('Users/FrontendIndex', [
            'users' => $users->items(),
            'pagination' => [
                'current_page' => $users->currentPage(),
                'last_page' => $users->lastPage(),
                'per_page' => $users->perPage(),
                'total' => $users->total(),
            ],
            'filters' => ['search' => $search, 'per_page' => $perPage],
        ]);
    }

    public function show(Request $request, string $id)
    {
        $user = $this->users->find($id, ['roles', 'categoryPermissions', 'activeSubscriptions.plan']);

        $this->authorize('view', $user);

        return Inertia::render('Users/FrontendShow', [
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'avatar_url' => $user->avatar_url,
                'roles' => $user->roles->pluck('name'),
                'registration_source' => $user->registration_source,
                'categories' => $user->categoryPermissions
                    ->map(fn ($cat) => [
                        'id' => $cat->id,
                        'title' => $cat->title,
                        'permission' => $cat->pivot->permission,
                    ]),
                'subscriptions' => $user->activeSubscriptions->map(fn ($sub) => [
                    'id' => $sub->id,
                    'status' => $sub->status,
                    'starts_at' => $sub->starts_at?->format('Y-m-d'),
                    'ends_at' => $sub->ends_at?->format('Y-m-d'),
                    'plan' => $sub->plan ? [
                        'id' => $sub->plan->id,
                        'name' => $sub->plan->name,
                        'slug' => $sub->plan->slug,
                        'price' => $sub->plan->price,
                        'currency' => $sub->plan->currency,
                        'max_categories' => $sub->plan->max_categories,
                        'max_documents' => $sub->plan->max_documents,
                        'max_text_contents' => $sub->plan->max_text_contents,
                        'max_storage_mb' => $sub->plan->max_storage_mb,
                    ] : null,
                ]),
                'created_at' => $user->created_at?->diffForHumans(),
            ],
        ]);
    }

    public function edit(Request $request, string $id)
    {
        $user = $this->users->find($id, ['roles']);
        $this->authorize('update', $user);

        return Inertia::render('Users/FrontendUpdate', [
            'user' => $user,
            'userRoles' => $user->roles->pluck('name')->all(),
            'roles' => $this->users->roleNames(),
        ]);
    }

    public function update(UpdateFrontendUserRequest $request, string $id)
    {
        $user = $this->users->find($id);
        $this->authorize('update', $user);

        $validated = $request->validated();

        $this->users->update($user, $validated, $request->user()->hasRole('Admin'));

        return to_route('frontend-users.index')
            ->with('success', 'Frontend user updated successfully!');
    }

    public function destroy(string $id)
    {
        $user = $this->users->find($id);
        $this->authorize('delete', $user);
        $this->users->delete($user);

        return to_route('frontend-users.index')
            ->with('success', 'Frontend user deleted successfully!');
    }

    public function categories(FrontendUserCategoriesIndexRequest $request, string $id)
    {
        $user = $this->users->find($id);
        $this->authorize('view', $user);
        $perPage = $request->validated('per_page', 10);

        $categoryData = $this->users->categoriesFor($user, $perPage);
        $assignedCategories = $categoryData['assigned'];

        return Inertia::render('Users/FrontendCategories', [
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
            ],
            'assignedCategories' => $assignedCategories->items(),
            'allCategories' => $categoryData['all'],
            'availablePermissions' => ['view', 'create', 'edit', 'delete', 'manage'],
            'pagination' => [
                'current_page' => $assignedCategories->currentPage(),
                'last_page' => $assignedCategories->lastPage(),
                'per_page' => $assignedCategories->perPage(),
                'total' => $assignedCategories->total(),
            ],
            'filters' => ['per_page' => $perPage],
        ]);
    }

    public function storeCategories(StoreFrontendUserCategoriesRequest $request, string $id)
    {
        $user = $this->users->find($id);
        $this->authorize('assignCategories', $user);

        $validated = $request->validated();

        if (! $request->user()->hasRole('Admin')) {
            abort_if(
                collect($validated['assignments'])->pluck('permissions')->flatten()->contains(fn ($permission) => $permission !== 'view'),
                403,
                'Only administrators can grant elevated category permissions.',
            );
        }

        $this->users->assignCategories($user, $validated['assignments']);

        return to_route('frontend-users.categories', $user->id)
            ->with('success', 'Categories assigned successfully!');
    }

    public function removeCategory(Request $request, string $userId, string $categoryId)
    {
        $user = $this->users->find($userId);
        $this->authorize('assignCategories', $user);
        $category = $this->users->findCategory($categoryId);
        $this->users->removeCategory($user, $category);

        return to_route('frontend-users.categories', $user->id)
            ->with('success', 'Category removed successfully!');
    }

    public function assignPlan(AssignFrontendUserPlanRequest $request, string $id)
    {
        $user = $this->users->find($id);
        $this->authorize('assignPlan', $user);

        $validated = $request->validated();

        $plan = $this->users->findPlan($validated['subscription_plan_id']);
        $updated = $this->users->assignPlan($user, $plan, $validated);

        if ($updated) {
            return to_route('frontend-users.show', $user->id)
                ->with('success', 'Subscription updated successfully!');
        }

        return to_route('frontend-users.show', $user->id)
            ->with('success', 'Plan assigned successfully!');
    }

    public function cancelPlan(Request $request, string $id)
    {
        $user = $this->users->find($id);
        $this->authorize('assignPlan', $user);

        $this->users->cancelPlan($user);

        return to_route('frontend-users.show', $user->id)
            ->with('success', 'Subscription cancelled successfully!');
    }

}
