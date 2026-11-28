<?php

namespace App\Interfaces\Categories;

use App\Models\Category;
use App\Models\User;
use Illuminate\Support\Collection;

interface ApiCategoriesInterface
{
    public function tree(?User $user): ?array;
    public function forUser(User $user): Collection;
    public function details(Category $category, User $user): array;
    public function create(array $data, int $userId): Category;
    public function find(string $id): Category;
    public function update(Category $category, array $data): Category;
    public function delete(Category $category): void;
}
