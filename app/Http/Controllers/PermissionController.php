<?php

namespace App\Http\Controllers;

use App\Services\RoutePermissionService;
use App\Http\Requests\Permissions\PermissionIndexRequest;
use App\Services\Permissions\PermissionsService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class PermissionController extends Controller
{
    public function __construct(private readonly PermissionsService $permissions) {}

    public function index(PermissionIndexRequest $request)
    {
        $filters = $request->validated();
        $search = trim((string) ($filters['search'] ?? ''));

        $permissions = $this->permissions->paginate($search, $filters['per_page'] ?? 20);

        return Inertia::render('Permissions/Index', [
            'permissions' => $permissions,
            'filters' => ['search' => $search],
        ]);
    }

    public function scan(RoutePermissionService $permissions)
    {
        $created = $permissions->sync();

        return to_route('permissions.index')
            ->with('success', "Permission scan completed. {$created} new permission(s) created.");
    }
}
