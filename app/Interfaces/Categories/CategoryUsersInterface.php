<?php

namespace App\Interfaces\Categories;

use App\Models\Category;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Paginator;
use Spatie\Permission\Models\Role;

interface CategoryUsersInterface
{
    public function indexData(Category $category, int $perPage, string $search, int $excludeUserId): array;
    public function assign(Category $category, int $userId, string $permission): void;
    public function update(Category $category, int $userId, string $permission): void;
    public function remove(Category $category, int $userId): void;
    public function assignTeam(Category $category, int $roleId, string $permission): void;
    public function updateTeam(Category $category, int $roleId, string $permission): void;
    public function removeTeam(Category $category, int $roleId): void;
}
