<?php

namespace App\Services\AdministratorBooks;

use App\Interfaces\AdministratorBooks\AdministratorBooksInterface;
use App\Models\AdministratorBook;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class AdministratorBooksService
{
    public function __construct(private readonly AdministratorBooksInterface $repository) {}
    public function paginate(string $search, int|string|null $categoryId) { return $this->repository->paginate($search, $categoryId); }
    public function categories() { return $this->repository->categories(); }
    public function plans() { return $this->repository->plans(); }
    public function create(array $data, ?UploadedFile $file): AdministratorBook
    {
        unset($data['file']);
        $path = $file?->store('administrator-books', 'public');
        try { return DB::transaction(fn () => $this->repository->create($data, $path)); }
        catch (\Throwable $exception) { if ($path) { Storage::disk('public')->delete($path); } throw $exception; }
    }
    public function update(AdministratorBook $book, array $data, ?UploadedFile $file): AdministratorBook
    {
        unset($data['file']);
        $oldPath = $book->file_path;
        $newPath = $file?->store('administrator-books', 'public');
        try { $updated = DB::transaction(fn () => $this->repository->update($book, $data, $newPath)); }
        catch (\Throwable $exception) { if ($newPath) { Storage::disk('public')->delete($newPath); } throw $exception; }
        if ($newPath && $oldPath && $oldPath !== $newPath) { Storage::disk('public')->delete($oldPath); }
        return $updated;
    }
    public function delete(AdministratorBook $book): void
    {
        DB::transaction(fn () => $this->repository->delete($book));
        if ($book->file_path) { Storage::disk('public')->delete($book->file_path); }
    }

    public function download(AdministratorBook $book)
    {
        return Storage::disk('public')->download($book->file_path);
    }
}
