<?php

namespace App\Services\Categories;

use App\Interfaces\Categories\CategoryUsersInterface;
use App\Models\Category;
use Illuminate\Support\Facades\DB;

class CategoryUsersService
{
    public function __construct(private readonly CategoryUsersInterface $repository) {}
    public function indexData(Category $category, int $perPage, string $search, int $excludeUserId): array { return $this->repository->indexData($category, $perPage, $search, $excludeUserId); }
    public function assignMany(Category $category, array $assignments): void { DB::transaction(function () use ($category, $assignments) { foreach ($assignments as $assignment) { $this->repository->assign($category, (int) $assignment['user_id'], implode(',', $assignment['permissions'])); } }); }
    public function assign(Category $category, int $userId, string $permission): void { $this->repository->assign($category, $userId, $permission); }
    public function update(Category $category, int $userId, string $permission): void { $this->repository->update($category, $userId, $permission); }
    public function remove(Category $category, int $userId): void { $this->repository->remove($category, $userId); }
    public function assignTeam(Category $category, int $roleId, string $permission): void { $this->repository->assignTeam($category, $roleId, $permission); }
    public function updateTeam(Category $category, int $roleId, string $permission): void { $this->repository->updateTeam($category, $roleId, $permission); }
    public function removeTeam(Category $category, int $roleId): void { $this->repository->removeTeam($category, $roleId); }
}
