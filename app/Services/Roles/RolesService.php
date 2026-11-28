<?php

namespace App\Services\Roles;

use App\Interfaces\Roles\RolesInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;

class RolesService
{
    public function __construct(private readonly RolesInterface $repository) {}
    public function paginate(int $perPage, string $search): LengthAwarePaginator { return $this->repository->paginate($perPage, $search); }
    public function permissionNames(): array { return $this->repository->permissionNames(); }
    public function find(int|string $id): Role { return $this->repository->find($id); }
    public function create(array $data): Role { return DB::transaction(fn () => $this->repository->create($data)); }
    public function update(Role $role, array $data): Role { return DB::transaction(fn () => $this->repository->update($role, $data)); }
    public function delete(Role $role): void { $this->repository->delete($role); }
}
