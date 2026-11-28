<?php

namespace App\Repositories\CategoryManagement;

use App\Interfaces\CategoryManagement\CategoryManagementInterface;
use App\Models\Category;
use App\Models\Document;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use App\Support\CategoryCache;

class CategoryManagementRepository implements CategoryManagementInterface
{
    public function index(User $user, array $filters): array
    {
        $isAdmin = $user->hasRole('Admin');
        $viewableIds = $isAdmin ? null : $user->getViewableCategoryIds();
        $cacheKey = 'v'.CategoryCache::version().'.'.($isAdmin ? 'categories.tree.admin' : 'categories.tree.'.$user->id);

        $categories = Cache::remember($cacheKey, now()->addMinutes(15), function () use ($isAdmin, $viewableIds) {
            $all = Category::query()
                ->when(! $isAdmin, fn ($query) => $query->whereIn('id', $viewableIds))
                ->orderBy('title')
                ->get(['id', 'title', 'description', 'parent_id']);

            return $this->buildTree($all);
        });

        $search = trim((string) ($filters['search'] ?? ''));
        $documents = Document::query()
            ->with(['category:id,title', 'user:id,name'])
            ->when(! $isAdmin, fn ($query) => $query->whereIn('category_id', $viewableIds))
            ->when($filters['category_id'] ?? null, fn ($query, $id) => $query->where('category_id', $id))
            ->when($search !== '', fn ($query) => $query->where(fn ($inner) => $inner
                ->where('doc_name', 'like', "%{$search}%")
                ->orWhere('doc_title', 'like', "%{$search}%")))
            ->latest()
            ->paginate($filters['per_page'] ?? 10, ['*'], 'page', $filters['page'] ?? 1);

        return compact('categories', 'documents');
    }

    private function buildTree(Collection $categories, $parentId = null): Collection
    {
        return $categories
            ->filter(fn ($category) => $parentId === null
                ? ($category->parent_id === null || ! $categories->contains('id', $category->parent_id))
                : $category->parent_id === $parentId)
            ->values()
            ->map(function ($category) use ($categories) {
                $category->children = $this->buildTree($categories, $category->id);
                return $category;
            });
    }
}
