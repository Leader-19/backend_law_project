<?php

namespace App\Interfaces\Categories;

use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator;
use App\Models\Category;
use Illuminate\Support\Collection as BaseCollection;

interface CategoriesInterface
{
    public function getAll(): EloquentCollection;

    public function getPaginated(int $perPage = 10, array $parentIds = []): LengthAwarePaginator;

    public function getTree(): EloquentCollection;

    public function getChildren(int $parentId): EloquentCollection;

    public function store(array $data): Model;

    public function find(int|string $id): Model;

    public function update(int|string $id, array $data): Model;

    public function delete(int|string $id): bool;

    public function paginateVisible(int $perPage, array $parentIds, ?array $viewableIds): LengthAwarePaginator;

    public function parents(?array $viewableIds): BaseCollection;

    public function detailData(Category $category, ?array $viewableIds): array;

    public function dashboardData(Category $category, int $userId, bool $isAdmin): array;

    public function parentCandidates(array $excludedIds): BaseCollection;

    public function descendantIds(int $categoryId): array;

    public function findMany(array $ids): BaseCollection;

    public function userPermissionsForCategories(int $userId, array $categoryIds): array;
}
