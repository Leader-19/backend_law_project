<?php

namespace App\Services\TextContents;

use App\Interfaces\TextContents\TextContentsInterface;
use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;

class TextContentsService
{
    public function __construct(private readonly TextContentsInterface $repository) {}

    public function indexData(User $user, int $perPage, int $page, string $search, ?int $categoryId): array
    {
        $contents = $this->repository->paginateForUser($user, $perPage, $page, $search, $categoryId);
        $quota = null;

        if (! $user->hasRole('Admin') && ($limit = $user->textContentLimit()) !== null) {
            $used = $this->repository->countForUser($user->id);
            $quota = [
                'used' => $used,
                'limit' => $limit,
                'remaining' => max(0, $limit - $used),
            ];
        }

        return [
            'textContents' => $contents->items(),
            'categories' => $this->repository->categories(),
            'pagination' => [
                'current_page' => $contents->currentPage(),
                'last_page' => $contents->lastPage(),
                'per_page' => $contents->perPage(),
                'total' => $contents->total(),
            ],
            'quota' => $quota,
        ];
    }

    public function categories(): array
    {
        return $this->repository->categories();
    }

    public function find(int|string $id)
    {
        return $this->repository->find($id);
    }

    public function create(array $data, int $userId)
    {
        return $this->repository->store($data + ['user_id' => $userId]);
    }

    public function update(int|string $id, array $data)
    {
        return $this->repository->update($id, $data);
    }

    public function delete(int|string $id): void
    {
        $this->repository->delete($id);
    }

    public function bulkDelete(array $ids): void
    {
        $this->repository->deleteMany($ids);
    }

    public function publicCategoryIds(): array { return $this->repository->publicCategoryIds(); }

    public function findCategory(int|string $id) { return $this->repository->findCategory($id); }

    public function apiPaginate(?array $categoryIds, bool $isAdmin, string $search, mixed $categoryId, int $perPage): LengthAwarePaginator
    {
        return $this->repository->paginateApi($categoryIds, $isAdmin, $search, $categoryId, $perPage);
    }
}
