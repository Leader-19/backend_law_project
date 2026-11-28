<?php

namespace App\Services\Categories;

use App\Interfaces\Categories\CategoriesInterface;
use App\Models\Category;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use App\Support\CategoryCache;

class CategoriesService
{
    protected $repo;

    public function __construct(CategoriesInterface $repo)
    {
        $this->repo = $repo;
    }

    public function getAll()
    {
        return $this->repo->getAll();
    }

    public function getPaginated($perPage = 10, $parentIds = [])
    {
        return $this->repo->getPaginated($perPage, $parentIds);
    }

    public function getTree()
    {
        return $this->repo->getTree();
    }

    public function getChildren($parentId)
    {
        return $this->repo->getChildren($parentId);
    }

    public function paginateVisible(int $perPage, array $parentIds, ?array $viewableIds): LengthAwarePaginator
    {
        return $this->repo->paginateVisible($perPage, $parentIds, $viewableIds);
    }

    public function parents(?array $viewableIds): Collection
    {
        return $this->repo->parents($viewableIds);
    }

    public function detailData(Category $category, ?array $viewableIds): array
    {
        return $this->repo->detailData($category, $viewableIds);
    }

    public function dashboardData(Category $category, int $userId, bool $isAdmin): array
    {
        return $this->repo->dashboardData($category, $userId, $isAdmin);
    }

    public function parentCandidates(array $excludedIds): Collection
    {
        return $this->repo->parentCandidates($excludedIds);
    }

    public function descendantIds(int $categoryId): array
    {
        return $this->repo->descendantIds($categoryId);
    }

    public function findMany(array $ids): Collection
    {
        return $this->repo->findMany($ids);
    }

    public function userPermissionsForCategories(int $userId, array $categoryIds): array
    {
        return $this->repo->userPermissionsForCategories($userId, $categoryIds);
    }

    public function clearCaches(): void
    {
        CategoryCache::invalidate();
    }

    public function store(array $data, int $userId)
    {
        return $this->repo->store($data + ['user_id' => $userId]);
    }

    public function find($id)
    {
        return $this->repo->find($id);
    }

    public function update(array $data, $id)
    {
        return $this->repo->update($id, $data + [
            'description' => null,
            'parent_id' => null,
        ]);
    }

    public function delete($id)
    {
        return $this->repo->delete($id);
    }
}
