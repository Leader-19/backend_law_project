<?php

namespace App\Interfaces\AdministratorBooks;

use App\Models\AdministratorBookCategory;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface AdministratorBookCategoriesInterface
{
    public function paginate(string $search): LengthAwarePaginator;
    public function create(array $data): AdministratorBookCategory;
    public function update(AdministratorBookCategory $category, array $data): AdministratorBookCategory;
    public function bookCount(AdministratorBookCategory $category): int;
    public function delete(AdministratorBookCategory $category): void;
}
