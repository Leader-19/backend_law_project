<?php

namespace App\Interfaces\Backups;

use Illuminate\Support\Collection;
use ZipArchive;

interface BackupsInterface
{
    public function categories(): Collection;
    public function expandCategoryIds(array $categoryIds): array;
    public function categoryMetadata(array $categoryIds): Collection;
    public function chunkDocuments(array $categoryIds, callable $callback): void;
    public function databaseTables(): array;
    public function createTableStatement(string $tableName): string;
    public function quoteIdentifier(string $identifier): string;
    public function databaseRows(string $tableName): iterable;
    public function quoteValue(mixed $value): string;
    public function exportFiles(ZipArchive $zip, iterable $documents): array;
    public function recordCreated(array $metadata): void;
}
