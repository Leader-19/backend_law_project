<?php

namespace App\Repositories\Permissions;

use App\Interfaces\Permissions\PermissionsInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Spatie\Permission\Models\Permission;

class PermissionsRepository implements PermissionsInterface
{
    public function paginate(string $search, int $perPage): LengthAwarePaginator
    {
        return Permission::query()
            ->withCount('roles')
            ->when($search !== '', fn ($query) => $query->where('name', 'like', "%{$search}%"))
            ->orderBy('name')
            ->paginate($perPage, ['id', 'name', 'guard_name', 'created_at'])
            ->withQueryString();
    }
}
