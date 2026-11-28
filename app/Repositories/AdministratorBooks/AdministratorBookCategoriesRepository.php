<?php

namespace App\Repositories\AdministratorBooks;

use App\Interfaces\AdministratorBooks\AdministratorBookCategoriesInterface;
use App\Models\AdministratorBookCategory;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class AdministratorBookCategoriesRepository implements AdministratorBookCategoriesInterface
{
    public function paginate(string $search): LengthAwarePaginator { return AdministratorBookCategory::withCount('books')->when($search !== '', fn ($q) => $q->where('name', 'like', "%{$search}%"))->orderBy('name')->paginate(15)->withQueryString(); }
    public function create(array $data): AdministratorBookCategory { return AdministratorBookCategory::create($data); }
    public function update(AdministratorBookCategory $category, array $data): AdministratorBookCategory { $category->update($data); return $category; }
    public function bookCount(AdministratorBookCategory $category): int { return $category->books()->count(); }
    public function delete(AdministratorBookCategory $category): void { $category->delete(); }
}
