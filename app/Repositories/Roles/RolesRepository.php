<?php

namespace App\Repositories\Roles;

use App\Interfaces\Roles\RolesInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RolesRepository implements RolesInterface
{
    public function paginate(int $perPage, string $search): LengthAwarePaginator
    {
        return Role::with('permissions')
            ->when($search !== '', fn ($query) => $query->where(fn ($nested) => $nested
                ->where('name', 'like', "%{$search}%")
                ->orWhereHas('permissions', fn ($permissions) => $permissions->where('name', 'like', "%{$search}%"))))
            ->orderBy('name')->paginate($perPage)->withQueryString();
    }
    public function permissionNames(): array { return Permission::pluck('name')->all(); }
    public function find(int|string $id): Role { return Role::with('permissions')->findOrFail($id); }
    public function create(array $data): Role { $role = Role::create(['name' => $data['name']]); $role->syncPermissions($data['permissions']); return $role; }
    public function update(Role $role, array $data): Role { $role->update(['name' => $data['name']]); $role->syncPermissions($data['permissions']); return $role; }
    public function delete(Role $role): void { $role->delete(); }
}
