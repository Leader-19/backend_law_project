<?php

namespace App\Repositories\Categories;

use App\Interfaces\Categories\CategoriesInterface;
use App\Models\Category;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use App\Models\Document;
use Illuminate\Support\Collection as BaseCollection;
use App\Support\CategoryCache;

class CategoriesRepository implements CategoriesInterface
{
    public function getAll(): Collection
    {
        return Category::all();
    }

    public function getPaginated(int $perPage = 10, array $parentIds = []): LengthAwarePaginator
    {
        $query = Category::with('parent')->withCount('documents');

        if ($parentIds !== []) {
            $query->whereIn('parent_id', $parentIds);
        }

        return $query->paginate($perPage);
    }

    public function getTree(): Collection
    {
        return Category::with('childrenRecursive')->whereNull('parent_id')->get();
    }

    public function getChildren(int $parentId): Collection
    {
        return Category::with('documents')->where('parent_id', $parentId)->get();
    }

    public function store(array $data): Model
    {
        return Category::create($data);
    }

    public function find(int|string $id): Model
    {
        return Category::with('childrenRecursive')->findOrFail($id);
    }

    public function update(int|string $id, array $data): Model
    {
        $category = Category::findOrFail($id);
        $data['description'] = $data['description'] ?? '';
        $category->update($data);

        return $category;
    }

    public function delete(int|string $id): bool
    {
        return (bool) Category::destroy($id);
    }

    public function paginateVisible(int $perPage, array $parentIds, ?array $viewableIds): LengthAwarePaginator
    {
        return Category::query()->with('parent:id,title')->withCount('documents')
            ->when($viewableIds !== null, fn ($query) => $query->whereIn('id', $viewableIds))
            ->when($parentIds !== [], fn ($query) => $query->whereIn('parent_id', $parentIds))
            ->orderBy('title')->paginate($perPage);
    }

    public function parents(?array $viewableIds): BaseCollection
    {
        $key = 'v'.CategoryCache::version().'.'.($viewableIds === null ? 'categories.parents.admin' : 'categories.parents.'.md5(implode(',', $viewableIds)));
        return Cache::remember($key, now()->addMinutes(30), fn () => Category::query()
            ->when($viewableIds !== null, fn ($query) => $query->whereIn('id', $viewableIds))
            ->orderBy('title')->get(['id', 'title', 'parent_id']));
    }

    public function detailData(Category $category, ?array $viewableIds): array
    {
        $documents = Document::where('category_id', $category->id)->with('user:id,name')->latest()->paginate(10);
        $subcategories = Category::where('parent_id', $category->id)
            ->when($viewableIds !== null, fn ($query) => $query->whereIn('id', $viewableIds))
            ->withCount('documents')->orderBy('title')->get(['id', 'title', 'description', 'parent_id']);
        $key = 'v'.CategoryCache::version().'.'.($viewableIds === null ? 'categories.tree.admin' : 'categories.tree.'.md5(implode(',', $viewableIds)));
        $categories = Cache::remember($key, now()->addMinutes(15), fn () => Category::whereNull('parent_id')
            ->when($viewableIds !== null, fn ($query) => $query->whereIn('id', $viewableIds))
            ->with('childrenRecursive')->orderBy('title')->get());
        return ['documents' => $documents, 'subcategories' => $subcategories, 'categories' => $categories];
    }

    public function dashboardData(Category $category, int $userId, bool $isAdmin): array
    {
        $documents = Document::where('category_id', $category->id)->with('user:id,name')->latest()->paginate(10);
        $category->loadCount('documents');
        $permissions = $isAdmin ? ['manage'] : $category->users()->where('user_id', $userId)->pluck('permission')->all();
        return ['category' => $category, 'documents' => $documents, 'user_permissions' => $permissions];
    }

    public function parentCandidates(array $excludedIds): BaseCollection
    {
        return Category::whereNotIn('id', $excludedIds)->orderBy('title')->get(['id', 'title', 'parent_id']);
    }

    public function descendantIds(int $categoryId): array
    {
        $ids = [$categoryId];
        $pending = [$categoryId];
        while ($pending !== []) {
            $children = Category::whereIn('parent_id', $pending)->pluck('id')->all();
            $pending = array_values(array_diff($children, $ids));
            $ids = array_values(array_unique(array_merge($ids, $children)));
        }
        return $ids;
    }

    public function findMany(array $ids): BaseCollection
    {
        return Category::whereIn('id', $ids)->get();
    }

    public function userPermissionsForCategories(int $userId, array $categoryIds): array
    {
        return DB::table('category_user')->where('user_id', $userId)->whereIn('category_id', $categoryIds)
            ->get(['category_id', 'permission'])->groupBy('category_id')
            ->map(fn ($rows) => $rows->pluck('permission')->all())->all();
    }
}
