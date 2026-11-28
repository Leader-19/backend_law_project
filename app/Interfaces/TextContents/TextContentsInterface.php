<?php

namespace App\Interfaces\TextContents;

use App\Models\User;
use App\Models\Category;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator;

interface TextContentsInterface
{
    public function paginateForUser(User $user, int $perPage, int $page, string $search, ?int $categoryId): LengthAwarePaginator;

    public function categories(): array;

    public function countForUser(int $userId): int;

    public function find(int|string $id): Model;

    public function store(array $data): Model;

    public function update(int|string $id, array $data): Model;

    public function delete(int|string $id): void;

    public function deleteMany(array $ids): void;

    public function publicCategoryIds(): array;

    public function findCategory(int|string $id): Category;

    public function paginateApi(?array $categoryIds, bool $isAdmin, string $search, mixed $categoryId, int $perPage): LengthAwarePaginator;
}
