<?php

namespace App\Interfaces\AdministratorBooks;

use App\Models\AdministratorBook;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface AdministratorBooksInterface
{
    public function paginate(string $search, int|string|null $categoryId): LengthAwarePaginator;
    public function categories(): Collection;
    public function plans(): Collection;
    public function create(array $data, ?string $filePath): AdministratorBook;
    public function update(AdministratorBook $book, array $data, ?string $filePath): AdministratorBook;
    public function delete(AdministratorBook $book): void;
}
