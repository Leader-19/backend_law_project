<?php

namespace App\Http\Controllers;

use App\Http\Requests\Roles\RoleIndexRequest;
use App\Http\Requests\Roles\SaveRoleRequest;
use App\Services\Roles\RolesService;
use Inertia\Inertia;

class RoleController extends Controller
{
    public function __construct(private readonly RolesService $roles) {}
    /**
     * Display a listing of the resource.
     */
    public function index(RoleIndexRequest $request)
    {
        $perPage = (int) $request->validated('per_page', 15);
        $search = trim((string) $request->validated('search', ''));
        $roles = $this->roles->paginate($perPage, $search);

        return Inertia::render('Roles/Index', [
            'roles' => $roles->getCollection()->map(fn ($role) => [
                'id' => $role->id,
                'name' => $role->name,
                'permissions' => array_values($role->permissions->map(fn ($p) => ['id' => $p->id, 'name' => $p->name])->values()->all()),
            ])->all(),
            'pagination' => [
                'current_page' => $roles->currentPage(),
                'last_page' => $roles->lastPage(),
                'per_page' => $roles->perPage(),
                'total' => $roles->total(),
            ],
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return Inertia::render('Roles/Create', [
            'permissions' => $this->roles->permissionNames(),
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(SaveRoleRequest $request)
    {
        $this->roles->create($request->validated());

        return to_route('roles.index');

    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $role = $this->roles->find($id);

        return Inertia::render('Roles/Show', [
            'role' => $role,
            'rolePermissions' => $role->permissions()->pluck('name')->all(),
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        $role = $this->roles->find($id);

        return Inertia::render('Roles/Edit', [
            'role' => $role,
            'rolePermissions' => $role->permissions()->pluck('name')->all(),
            'permissions' => $this->roles->permissionNames(),
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(SaveRoleRequest $request, string $id)
    {
        $role = $this->roles->find($id);
        $this->roles->update($role, $request->validated());

        return to_route('roles.index');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $role = $this->roles->find($id);
        $this->authorize('delete', $role);
        $this->roles->delete($role);

        return to_route('roles.index');
    }
}
