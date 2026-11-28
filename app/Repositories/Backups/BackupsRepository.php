<?php

namespace App\Repositories\Backups;

use App\Interfaces\Backups\BackupsInterface;
use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\Document;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use ZipArchive;

class BackupsRepository implements BackupsInterface
{
    public function categories(): Collection
    {
        return Category::query()->whereNull('parent_id')->with(['children:id,parent_id,title'])
            ->orderBy('title')->get(['id', 'title', 'parent_id']);
    }

    public function expandCategoryIds(array $categoryIds): array
    {
        if ($categoryIds === []) return [];
        $ids = collect($categoryIds)->map(fn ($id) => (int) $id)->unique()->values();
        $pending = $ids->all();
        while ($pending !== []) {
            $children = Category::whereIn('parent_id', $pending)->pluck('id');
            $newIds = $children->diff($ids)->values();
            if ($newIds->isEmpty()) break;
            $ids = $ids->merge($newIds)->unique()->values();
            $pending = $newIds->all();
        }
        return $ids->all();
    }

    public function categoryMetadata(array $categoryIds): Collection
    {
        return Category::whereIn('id', $categoryIds)->get(['id', 'parent_id', 'title', 'description', 'created_at', 'updated_at']);
    }

    public function chunkDocuments(array $categoryIds, callable $callback): void
    {
        Document::query()->whereIn('category_id', $categoryIds)->with('category:id,title')->select([
            'id', 'category_id', 'doc_name', 'doc_title', 'doc_upload', 'image', 'description', 'created_at', 'updated_at',
        ])->orderBy('id')->chunkById(200, $callback);
    }

    public function databaseTables(): array
    {
        return match (DB::getDriverName()) {
            'mysql', 'mariadb' => array_map(fn (object $table) => (string) array_values((array) $table)[0], DB::select("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'")),
            'sqlite' => array_map(fn (object $table) => $table->name, DB::select("SELECT name FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%' ORDER BY name")),
            default => throw new \RuntimeException('Full database backup currently supports MySQL/MariaDB and SQLite. Use your database provider\'s native backup tool for '.DB::getDriverName().'.'),
        };
    }

    public function createTableStatement(string $tableName): string
    {
        return match (DB::getDriverName()) {
            'mysql', 'mariadb' => (string) (array_values((array) DB::select('SHOW CREATE TABLE '.$this->quoteIdentifier($tableName))[0])[1] ?? ''),
            'sqlite' => (string) (DB::selectOne("SELECT sql FROM sqlite_master WHERE type = 'table' AND name = ?", [$tableName])->sql ?? ''),
            default => throw new \LogicException('Unsupported database driver.'),
        };
    }

    public function quoteIdentifier(string $identifier): string
    {
        $quote = DB::getDriverName() === 'sqlite' ? '"' : '`';
        return $quote.str_replace($quote, $quote.$quote, $identifier).$quote;
    }

    public function databaseRows(string $tableName): iterable { return DB::table($tableName)->cursor(); }
    public function quoteValue(mixed $value): string { return $value === null ? 'NULL' : DB::getPdo()->quote((string) $value); }

    public function exportFiles(ZipArchive $zip, iterable $documents): array
    {
        $fileCount = 0;
        $missingFiles = [];
        $public = Storage::disk('public');
        $s3 = Storage::disk('s3');
        foreach ($documents as $document) {
            $category = $document->category?->title ?? 'uncategorized';
            $directory = 'categories/'.$document->category_id.'_'.$this->sanitizeName($category);
            foreach ([
                ['path' => $document->doc_upload, 'suffix' => '', 'label' => 'document'],
                ['path' => $document->image, 'suffix' => '_image', 'label' => 'image'],
            ] as $item) {
                $path = $item['path'];
                if (! $path) continue;
                $extension = pathinfo($path, PATHINFO_EXTENSION);
                $filename = $document->id.'_'.$this->sanitizeName($document->doc_name).$item['suffix'].'.'.$extension;
                $entry = $directory.'/'.$filename;
                if ($s3->exists($path)) {
                    $zip->addFromString($entry, $s3->get($path));
                    $fileCount++;
                } elseif ($public->exists($path)) {
                    if (! $zip->addFile($public->path($path), $entry)) {
                        $message = $item['label'] === 'image'
                            ? "Unable to add the image for document {$document->id} to the backup archive."
                            : "Unable to add document {$document->id} to the backup archive.";
                        throw new \RuntimeException($message);
                    }
                    $fileCount++;
                } else {
                    $missingFiles[] = $path;
                }
            }
        }
        return ['file_count' => $fileCount, 'missing_file_count' => count($missingFiles), 'missing_files' => $missingFiles];
    }

    public function recordCreated(array $metadata): void
    {
        ActivityLog::record('backup_created', 'Backup archive created', null, $metadata);
    }

    private function sanitizeName(string $name): string
    {
        $safe = preg_replace('/[^a-zA-Z0-9_\-\s]/', '_', $name) ?? 'file';
        return mb_substr(trim($safe), 0, 80) ?: 'file';
    }
}
