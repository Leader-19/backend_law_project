<?php

namespace App\Http\Controllers;

use App\Http\Requests\Users\StoreUserCategoryAssignmentsRequest;
use App\Http\Requests\Users\StoreUserRequest;
use App\Http\Requests\Users\UpdateUserRequest;
use App\Http\Requests\Users\UserCategoryIndexRequest;
use App\Http\Requests\Users\UserIndexRequest;
use App\Models\User;
use App\Services\Users\UsersService;
use Inertia\Inertia;

class UserController extends Controller
{
    public function __construct(private readonly UsersService $users) {}
    /**
     * Display a listing of the resource.
     */
    public function index(UserIndexRequest $request)
    {
        $this->authorize('viewAny', User::class);

        $perPage = (int) $request->validated('per_page', 15);
        $search = trim((string) $request->validated('search', ''));
        $users = $this->users->paginate($perPage, $search);

        return Inertia::render('Users/Index', [
            'users' => $users->items(),
            'pagination' => [
                'current_page' => $users->currentPage(),
                'last_page' => $users->lastPage(),
                'per_page' => $users->perPage(),
                'total' => $users->total(),
            ],
            'filters' => [
                'search' => $search,
            ],
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $this->authorize('create', User::class);

        return Inertia::render('Users/Create', [
            'roles' => $this->users->roleNames(),
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreUserRequest $request)
    {
        $this->authorize('create', User::class);
        $data = $request->validated();
        $this->users->create($data, $data['roles'] ?? [], $request->user()->hasRole('Admin'));

        return to_route('users.index');
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $user = $this->users->find($id);
        $this->authorize('view', $user);

        return Inertia::render('Users/Show', [
            'user' => $user->load('roles'),
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        $user = $this->users->find($id);
        $this->authorize('update', $user);

        return Inertia::render('Users/Update', [
            'user' => $user,
            'userRoles' => $user->roles()->pluck('name')->all(),
            'roles' => $this->users->roleNames(),
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateUserRequest $request, string $id)
    {
        $user = $this->users->find($id);
        $this->authorize('update', $user);
        $data = $request->validated();
        $this->users->update($user, $data, $data['roles'] ?? [], $request->user()->hasRole('Admin'));

        return to_route('users.index');
    }

    /**
     * Display user category assignments.
     */
    public function categories(UserCategoryIndexRequest $request)
    {
        $this->authorize('viewAny', User::class);
        $perPage = (int) $request->validated('per_page', 10);
        $search = trim((string) $request->validated('search', ''));
        $users = $this->users->categoryUsers($perPage, $search, (int) $request->user()->id);

        return Inertia::render('Users/UserCategories', [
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

    /**
     * Display user category assignment matrix.
     */
    public function categoryAssignments(Request $request)
    {
        $this->authorize('assignCategories', User::class);
        return Inertia::render('Users/UserCategoryAssignment', $this->users->categoryAssignmentMatrix((int) $request->user()->id) + [
            'permissions' => ['view', 'create', 'edit', 'delete', 'manage'],
        ]);
    }

    /**
     * Bulk store category assignments for users.
     */
    public function storeCategoryAssignments(StoreUserCategoryAssignmentsRequest $request)
    {
        $this->authorize('assignCategories', User::class);
        $validated = $request->validated();

        if (! $request->user()->hasRole('Admin')) {
            abort_if(
                collect($validated['assignments'])->pluck('permissions')->flatten()->contains(fn ($permission) => $permission !== 'view'),
                403,
                'Only administrators can grant elevated category permissions.',
            );
        }

        $this->users->assignCategories($validated['assignments']);

        return back()->with('success', 'Category assignments updated successfully!');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $this->authorize('delete', [User::class, $id]);
        $this->users->delete($this->users->find($id));

        return to_route('users.index');
    }
}
