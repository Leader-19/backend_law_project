<?php

namespace App\Interfaces\Users;

use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface UsersInterface
{
    public function paginate(int $perPage, string $search, ?int $excludeId = null): LengthAwarePaginator;

    public function roles(): array;

    public function find(int|string $id): User;

    public function create(array $data, array $roleNames): User;

    public function update(User $user, array $data, array $roleNames): User;

    public function categories(): Collection;

    public function categoryAssignmentMatrix(int $excludeUserId): array;

    public function syncCategoryAssignment(int $userId, int $categoryId, string $permission): void;

    public function delete(User $user): void;
}
