<?php

namespace App\Interfaces\Roles;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Spatie\Permission\Models\Role;

interface RolesInterface
{
    public function paginate(int $perPage, string $search): LengthAwarePaginator;
    public function permissionNames(): array;
    public function find(int|string $id): Role;
    public function create(array $data): Role;
    public function update(Role $role, array $data): Role;
    public function delete(Role $role): void;
}
