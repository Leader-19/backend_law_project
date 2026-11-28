<?php

namespace App\Services\Categories;

use App\Interfaces\Categories\ApiCategoriesInterface;
use App\Models\Category;
use App\Models\User;

class ApiCategoriesService
{
    public function __construct(private readonly ApiCategoriesInterface $repository) {}
    public function tree(?User $user): ?array { return $this->repository->tree($user); }
    public function forUser(User $user) { return $this->repository->forUser($user); }
    public function details(Category $category, User $user): array { return $this->repository->details($category, $user); }
    public function create(array $data, int $userId): Category { return $this->repository->create($data, $userId); }
    public function find(string $id): Category { return $this->repository->find($id); }
    public function update(Category $category, array $data): Category { return $this->repository->update($category, $data); }
    public function delete(Category $category): void { $this->repository->delete($category); }
}
