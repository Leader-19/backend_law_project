<?php

namespace App\Services\AdministratorBooks;

use App\Interfaces\AdministratorBooks\AdministratorBookCategoriesInterface;
use App\Models\AdministratorBookCategory;

class AdministratorBookCategoriesService
{
    public function __construct(private readonly AdministratorBookCategoriesInterface $repository) {}
    public function paginate(string $search) { return $this->repository->paginate($search); }
    public function create(array $data): AdministratorBookCategory { return $this->repository->create($data); }
    public function update(AdministratorBookCategory $category, array $data): AdministratorBookCategory { return $this->repository->update($category, $data); }
    public function bookCount(AdministratorBookCategory $category): int { return $this->repository->bookCount($category); }
    public function delete(AdministratorBookCategory $category): void { $this->repository->delete($category); }
}
