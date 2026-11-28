<?php

namespace App\Repositories\TextContents;

use App\Interfaces\TextContents\TextContentsInterface;
use App\Models\Category;
use App\Models\TextContent;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator;

class TextContentsRepository implements TextContentsInterface
{
    public function publicCategoryIds(): array
    {
        return Category::where('access_type', 'public')->pluck('id')->all();
    }

    public function findCategory(int|string $id): Category { return Category::findOrFail($id); }

    public function paginateApi(?array $categoryIds, bool $isAdmin, string $search, mixed $categoryId, int $perPage): LengthAwarePaginator
    {
        return TextContent::with('category:id,title')
            ->when(! $isAdmin, fn ($query) => $query->whereIn('category_id', $categoryIds ?? []))
            ->when($search !== '', fn ($query) => $query->where(fn ($nested) => $nested
                ->where('title', 'like', "%{$search}%")
                ->orWhere('body', 'like', "%{$search}%")))
            ->when($categoryId, fn ($query) => $query->where('category_id', $categoryId))
            ->orderByDesc('created_at')->paginate($perPage);
    }

    public function paginateForUser(User $user, int $perPage, int $page, string $search, ?int $categoryId): LengthAwarePaginator
    {
        $viewableIds = $user->hasRole('Admin') ? null : $user->getViewableCategoryIds();

        return TextContent::query()
            ->with('category')
            ->when($viewableIds !== null, fn ($query) => $query->whereIn('category_id', $viewableIds))
            ->when($search !== '', fn ($query) => $query->where(function ($nested) use ($search) {
                $nested->where('title', 'like', "%{$search}%")
                    ->orWhere('body', 'like', "%{$search}%");
            }))
            ->when($categoryId !== null, fn ($query) => $query->where('category_id', $categoryId))
            ->orderByDesc('created_at')
            ->paginate($perPage, ['*'], 'page', $page);
    }

    public function categories(): array
    {
        return Category::query()->orderBy('title')->get(['id', 'title', 'parent_id'])->all();
    }

    public function countForUser(int $userId): int
    {
        return TextContent::where('user_id', $userId)->count();
    }

    public function find(int|string $id): Model
    {
        return TextContent::with('category')->findOrFail($id);
    }

    public function store(array $data): Model
    {
        return TextContent::create($data);
    }

    public function update(int|string $id, array $data): Model
    {
        $content = TextContent::findOrFail($id);
        $content->update($data);

        return $content;
    }

    public function delete(int|string $id): void
    {
        TextContent::whereKey($id)->delete();
    }

    public function deleteMany(array $ids): void
    {
        TextContent::whereIn('id', $ids)->delete();
    }
}
