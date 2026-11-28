<?php

namespace App\Repositories\Categories;

use App\Interfaces\Categories\ApiCategoriesInterface;
use App\Models\Category;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use App\Support\CategoryCache;

class ApiCategoriesRepository implements ApiCategoriesInterface
{
    public function tree(?User $user): ?array
    {
        $isAdmin = $user?->hasRole('Admin') ?? false;
        $viewableIds = $isAdmin ? null : ($user?->getViewableCategoryIds()
            ?? Category::where('access_type', 'public')->pluck('id')->all());
        if (! $isAdmin && empty($viewableIds)) return [];

        $cacheKey = 'v'.CategoryCache::version().'.'.($isAdmin ? 'api.categories.tree.admin' : 'api.categories.tree.'.md5(implode(',', $viewableIds)));
        return Cache::remember($cacheKey, now()->addMinutes(10), function () use ($isAdmin, $viewableIds) {
            $categories = Category::query()
                ->withCount('documents')
                ->when(! $isAdmin, fn ($query) => $query->whereIn('id', $viewableIds))
                ->orderBy('title')
                ->get(['id', 'title', 'description', 'parent_id', 'access_type']);
            return $this->buildTree($categories);
        });
    }

    public function forUser(User $user): Collection
    {
        $ids = $user->getViewableCategoryIds();
        return empty($ids) ? collect() : Category::whereIn('id', $ids)->orderBy('title')
            ->get(['id', 'title', 'description', 'parent_id', 'access_type']);
    }

    public function details(Category $category, User $user): array
    {
        $category->loadMissing('parent:id,title')->loadCount('documents');
        $viewableIds = $user->hasRole('Admin') ? null : $user->getViewableCategoryIds();
        $children = Category::where('parent_id', $category->id)
            ->when($viewableIds !== null, fn ($query) => $query->whereIn('id', $viewableIds))
            ->withCount('documents')->orderBy('title')
            ->get(['id', 'title', 'description', 'parent_id', 'access_type']);
        $documents = $category->documents()
            ->select('id', 'doc_name', 'doc_title', 'description', 'doc_upload', 'image', 'category_id', 'created_at')
            ->latest()->limit(20)->get();

        return compact('category', 'children', 'documents');
    }

    public function create(array $data, int $userId): Category
    {
        $category = Category::create([...$data, 'access_type' => $data['access_type'] ?? 'plan', 'user_id' => $userId]);
        $this->clearTreeCache();
        return $category;
    }

    public function find(string $id): Category { return Category::findOrFail($id); }

    public function update(Category $category, array $data): Category
    {
        $category->update($data);
        $this->clearTreeCache();
        return $category->fresh();
    }

    public function delete(Category $category): void
    {
        $category->delete();
        $this->clearTreeCache();
    }

    private function clearTreeCache(): void { CategoryCache::invalidate(); }

    private function buildTree(Collection $categories, $parentId = null): array
    {
        return $categories->filter(fn ($category) => $parentId === null
                ? ($category->parent_id === null || ! $categories->contains('id', $category->parent_id))
                : $category->parent_id === $parentId)
            ->values()->map(fn ($category) => [
                'id' => $category->id,
                'title' => $category->title,
                'description' => $category->description,
                'parent_id' => $category->parent_id,
                'access_type' => $category->access_type,
                'documents_count' => $category->documents_count,
                'documents' => [],
                'subcategories' => $this->buildTree($categories, $category->id),
            ])->all();
    }
}
