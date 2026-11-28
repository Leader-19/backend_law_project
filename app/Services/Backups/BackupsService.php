<?php

namespace App\Services\Backups;

use App\Interfaces\Backups\BackupsInterface;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;
use ZipArchive;

class BackupsService
{
    public function __construct(private readonly BackupsInterface $repository) {}

    public function categories() { return $this->repository->categories(); }

    public function download(array $categoryIds, bool $includeDatabase): StreamedResponse
    {
        set_time_limit(0);
        $name = 'backup_'.now()->format('Y-m-d_H-i-s').'_'.Str::lower(Str::random(6));
        $tempDirectory = storage_path('app/private/backups/'.$name);
        $zipPath = sys_get_temp_dir().DIRECTORY_SEPARATOR.$name.'.zip';
        File::makeDirectory($tempDirectory, 0700, true, true);
        $zip = new ZipArchive;
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            File::deleteDirectory($tempDirectory);
            throw new \RuntimeException('Unable to create the backup archive.');
        }

        $metadataHandle = null;
        $zipClosed = false;
        try {
            $expandedCategoryIds = $this->repository->expandCategoryIds($categoryIds);
            $documentCount = 0;
            $export = ['file_count' => 0, 'missing_file_count' => 0, 'missing_files' => []];
            $metadataPath = $tempDirectory.DIRECTORY_SEPARATOR.'category-data.json';
            $metadataHandle = fopen($metadataPath, 'wb');
            if ($metadataHandle === false) throw new \RuntimeException('Unable to create category metadata.');
            $categories = $this->repository->categoryMetadata($expandedCategoryIds);
            fwrite($metadataHandle, '{"categories":'.json_encode($categories, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR).',"documents":[');
            $isFirstMetadata = true;

            $this->repository->chunkDocuments($expandedCategoryIds, function ($documents) use ($zip, $metadataHandle, &$isFirstMetadata, &$export, &$documentCount) {
                $result = $this->repository->exportFiles($zip, $documents);
                $export['file_count'] += $result['file_count'];
                $export['missing_file_count'] += $result['missing_file_count'];
                $remainingSamples = max(0, 1000 - count($export['missing_files']));
                if ($remainingSamples > 0) $export['missing_files'] = array_merge($export['missing_files'], array_slice($result['missing_files'], 0, $remainingSamples));
                foreach ($documents as $document) {
                    $json = json_encode($document->only(['id', 'category_id', 'doc_name', 'doc_title', 'doc_upload', 'image', 'description', 'created_at', 'updated_at']), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
                    fwrite($metadataHandle, ($isFirstMetadata ? '' : ',').$json);
                    $isFirstMetadata = false;
                }
                $documentCount += $documents->count();
            });

            fwrite($metadataHandle, "]}\n");
            fclose($metadataHandle);
            $metadataHandle = null;
            if ($includeDatabase) {
                $this->exportDatabase($tempDirectory);
                if (! $zip->addFile($tempDirectory.DIRECTORY_SEPARATOR.'database.sql', 'database.sql')) throw new \RuntimeException('Unable to add the database dump to the backup archive.');
            }

            $this->writeManifest($tempDirectory, $categoryIds, $expandedCategoryIds, $documentCount, $export['missing_files'], $export['missing_file_count'], $includeDatabase);
            if (! $zip->addFile($metadataPath, 'category-data.json') || ! $zip->addFile($tempDirectory.DIRECTORY_SEPARATOR.'manifest.json', 'manifest.json')) {
                throw new \RuntimeException('Unable to add backup metadata to the archive.');
            }
            if (! $zip->close()) throw new \RuntimeException('Unable to finalize the backup archive.');
            $zipClosed = true;
            $this->repository->recordCreated([
                'requested_category_ids' => $categoryIds,
                'includes_database' => $includeDatabase,
                'document_count' => $documentCount,
                'file_count' => $export['file_count'],
                'missing_file_count' => $export['missing_file_count'],
                'missing_file_samples_truncated' => $export['missing_file_count'] > count($export['missing_files']),
            ]);
        } catch (\Throwable $exception) {
            if (is_resource($metadataHandle)) fclose($metadataHandle);
            if (! $zipClosed) $zip->close();
            File::deleteDirectory($tempDirectory);
            if (File::exists($zipPath)) File::delete($zipPath);
            throw $exception;
        }

        return response()->streamDownload(function () use ($zipPath, $tempDirectory) {
            $handle = false;
            try {
                $handle = fopen($zipPath, 'rb');
                if ($handle === false) throw new \RuntimeException('Unable to read the completed backup archive.');
                while (! feof($handle)) {
                    $chunk = fread($handle, 1024 * 1024);
                    if ($chunk === false) throw new \RuntimeException('Failed while streaming the backup archive.');
                    echo $chunk;
                    flush();
                }
            } finally {
                if (is_resource($handle)) fclose($handle);
                File::deleteDirectory($tempDirectory);
                File::delete($zipPath);
            }
        }, $name.'.zip', [
            'Content-Type' => 'application/zip',
            'Content-Length' => (string) filesize($zipPath),
            'Cache-Control' => 'private, no-store',
            'X-Accel-Buffering' => 'no',
        ]);
    }

    private function exportDatabase(string $directory): void
    {
        $handle = fopen($directory.DIRECTORY_SEPARATOR.'database.sql', 'wb');
        if ($handle === false) throw new \RuntimeException('Unable to create the database backup file.');
        try {
            fwrite($handle, "-- SPRITUP database backup\n");
            fwrite($handle, '-- Generated: '.now()->format('Y-m-d H:i:s T')."\n\nSET FOREIGN_KEY_CHECKS=0;\n\n");
            foreach ($this->repository->databaseTables() as $table) {
                $quotedTable = $this->repository->quoteIdentifier($table);
                fwrite($handle, "DROP TABLE IF EXISTS {$quotedTable};\n".$this->repository->createTableStatement($table).";\n\n");
                $columns = [];
                $rows = [];
                foreach ($this->repository->databaseRows($table) as $row) {
                    $values = (array) $row;
                    if ($columns === []) $columns = array_map($this->repository->quoteIdentifier(...), array_keys($values));
                    $rows[] = '('.implode(', ', array_map($this->repository->quoteValue(...), array_values($values))).')';
                    if (count($rows) >= 200) {
                        fwrite($handle, "INSERT INTO {$quotedTable} (".implode(', ', $columns).') VALUES '.implode(",\n", $rows).";\n");
                        $rows = [];
                    }
                }
                if ($rows !== []) fwrite($handle, "INSERT INTO {$quotedTable} (".implode(', ', $columns).') VALUES '.implode(",\n", $rows).";\n");
                fwrite($handle, "\n");
            }
            fwrite($handle, "SET FOREIGN_KEY_CHECKS=1;\n");
        } finally {
            fclose($handle);
        }
    }

    private function writeManifest(string $directory, array $requested, array $expanded, int $documents, array $missing, int $missingCount, bool $includesDatabase): void
    {
        file_put_contents($directory.DIRECTORY_SEPARATOR.'manifest.json', json_encode([
            'created_at' => now()->toIso8601String(),
            'requested_category_ids' => $requested,
            'included_category_ids' => $expanded,
            'includes_database' => $includesDatabase,
            'document_count' => $documents,
            'missing_file_count' => $missingCount,
            'missing_files' => $missing,
            'missing_file_samples_truncated' => $missingCount > count($missing),
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
    }
}
