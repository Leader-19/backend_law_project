<?php

namespace App\Services\Documents;

use App\Interfaces\Documents\DocumentsInterface;
use App\Models\Category;
use App\Models\User;
use App\Services\ActivityLogs\ActivityLogsService;
use App\Services\DocumentLimitService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use App\Support\CategoryCache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class DocumentsService
{
    private const MAX_ZIP_FILES = 100;

    private const MAX_ZIP_UNCOMPRESSED_BYTES = 2 * 1024 * 1024 * 1024;

    protected $repo;

    public function __construct(
        DocumentsInterface $repo,
        private readonly DocumentUploadQueue $uploadQueue,
        private readonly DocumentLimitService $documentLimits,
        private readonly ActivityLogsService $activityLogs,
    ) {
        $this->repo = $repo;
    }

    public function getAll()
    {
        return $this->repo->getAll();
    }

    public function categories(?array $viewableIds = null): Collection
    {
        $version = CategoryCache::version();
        $key = 'categories.list.v'.$version.'.'.($viewableIds === null ? 'admin' : md5(implode(',', $viewableIds)));
        return Cache::remember($key, now()->addMinutes(30), fn () => $this->repo->categories($viewableIds));
    }

    public function findCategory(int|string $id) { return $this->repo->findCategory($id); }

    public function findMany(array $ids): Collection { return $this->repo->findMany($ids); }

    public function clearCategoryCache(): void
    {
        CategoryCache::invalidate();
    }

    public function getPaginated($perPage = 10, $page = 1, $search = '', $categoryIds = [], $searchType = 'all')
    {
        return $this->repo->getPaginated($perPage, $page, (string) ($search ?? ''), $categoryIds, $searchType);
    }

    public function store(array $data, User $user, ?UploadedFile $documentFile = null, ?UploadedFile $imageFile = null)
    {
        $path = null;
        $imagePath = null;

        if ($documentFile) {
            $filename = safe_filename($documentFile->getClientOriginalName());
            $path = $documentFile->storeAs('documents', $filename, 's3');
        }

        if ($imageFile) {
            $imageName = safe_filename($imageFile->getClientOriginalName(), 'image');
            $imagePath = $imageFile->storeAs('documents/images', $imageName, 's3');
        }

        return $this->repo->store([
            'user_id' => $user->id,
            'category_id' => $data['category_id'],
            'doc_name' => $data['doc_name'],
            'doc_title' => $data['doc_title'],
            'doc_upload' => $path,
            'image' => $imagePath,
            'description' => $data['description'] ?? null,
        ]);
    }

    public function queueSingleUpload(User $user, array $data, UploadedFile $documentFile, ?UploadedFile $imageFile = null): void
    {
        $this->documentLimits->ensureCanCreate($user);
        $this->uploadQueue->dispatch($documentFile, [
            'user_id' => $user->id,
            'category_id' => (int) $data['category_id'],
            'doc_name' => $data['doc_name'],
            'doc_title' => $data['doc_title'],
            'description' => $data['description'] ?? null,
        ], $imageFile);
        $this->clearCategoryCache();
    }

    public function queueBatchUploads(User $user, Category $category, array $data, array $files): int
    {
        $count = count($files);
        $this->documentLimits->ensureCanCreate($user, $count);
        $this->documentLimits->ensureBatchCanCreate($user, $count);

        $queued = 0;
        foreach ($files as $file) {
            $name = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
            $this->uploadQueue->dispatch($file, [
                'user_id' => $user->id,
                'category_id' => (int) $data['category_id'],
                'doc_name' => $name,
                'doc_title' => $name,
                'description' => $data['description'] ?: null,
            ]);
            $queued++;
        }

        $this->activityLogs->record(
            'documents_batch_queued',
            "{$queued} documents queued for import",
            $category,
            ['requested_count' => $count, 'queued_count' => $queued],
        );
        $this->clearCategoryCache();

        return $queued;
    }

    public function queueZipUpload(User $user, Category $category, array $data, UploadedFile $archive, int $supportedFileCount): void
    {
        $this->documentLimits->ensureBatchCanCreate($user, $supportedFileCount);
        $this->uploadQueue->dispatchZip(
            $archive,
            (int) $user->id,
            (int) $data['category_id'],
            $data['description'] ?: null,
        );
        $this->activityLogs->record(
            'documents_zip_queued',
            'ZIP document import queued for background processing',
            $category,
            ['supported_file_count' => $supportedFileCount, 'archive_name' => $archive->getClientOriginalName()],
        );
        $this->clearCategoryCache();
    }

    public function find($id)
    {
        return $this->repo->find($id);
    }

    public function update($id, array $data, ?UploadedFile $documentFile = null, ?UploadedFile $imageFile = null)
    {
        $document = $this->repo->find($id);

        $attributes = [
            'doc_name' => $data['doc_name'],
            'doc_title' => $data['doc_title'],
            'description' => $data['description'] ?? null,
            'category_id' => $data['category_id'],
        ];

        if ($documentFile) {
            if ($document->doc_upload) {
                Storage::disk('s3')->delete($document->doc_upload);
            }

            $filename = safe_filename($documentFile->getClientOriginalName());
            $attributes['doc_upload'] = $documentFile->storeAs('documents', $filename, 's3');
        }

        if ($imageFile) {
            if ($document->image) {
                Storage::disk('s3')->delete($document->image);
            }

            $imageName = safe_filename($imageFile->getClientOriginalName(), 'image');
            $attributes['image'] = $imageFile->storeAs('documents/images', $imageName, 's3');
        }

        return $this->repo->update($id, $attributes);
    }

    public function delete($id)
    {
        $document = $this->repo->find($id);

        if ($document->doc_upload) {
            Storage::disk('s3')->delete($document->doc_upload);
        }

        if ($document->image) {
            Storage::disk('s3')->delete($document->image);
        }

        return $this->repo->delete($id);
    }

    /**
     * Batch-store multiple files. Returns [count, failures] where failures
     * is an array of ['file' => name, 'error' => message] entries.
     */
    public function storeBatch($validated): array
    {
        $userId = auth()->id();
        $count = 0;
        $failures = [];

        DB::transaction(function () use ($validated, $userId, &$count, &$failures) {
            foreach ($validated['doc_upload'] as $file) {
                try {
                    $filename = safe_filename($file->getClientOriginalName());
                    $path = $file->storeAs('documents', $filename, 's3');

                    $this->repo->store([
                        'user_id' => $userId,
                        'category_id' => $validated['category_id'],
                        'doc_name' => pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME),
                        'doc_title' => pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME),
                        'doc_upload' => $path,
                        'image' => null,
                        'description' => $validated['description'] ?: null,
                    ]);

                    $count++;
                } catch (\Throwable $e) {
                    $failures[] = [
                        'file' => $file->getClientOriginalName(),
                        'error' => $e->getMessage(),
                    ];
                }
            }
        });

        return ['count' => $count, 'failures' => $failures];
    }

    /**
     * Batch-store files extracted from a ZIP archive.
     * Returns [count, failures].
     */
    public function storeBatchZip($zipFile, $categoryId, $description = '', ?int $userId = null): array
    {
        $userId ??= auth()->id();
        $count = 0;
        $failures = [];

        $zip = new \ZipArchive;
        $tempDir = sys_get_temp_dir().'/doc_import_'.uniqid();

        if (! file_exists($tempDir)) {
            mkdir($tempDir, 0777, true);
        }

        $zipPath = $zipFile->getRealPath();

        if ($zip->open($zipPath) !== true) {
            throw new \RuntimeException('Unable to open the ZIP file.');
        }

        $files = [];
        $skipped = 0;

        $uncompressedBytes = 0;
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $stat = $zip->statIndex($i);
            $name = $stat['name'];

            if ($stat['size'] === 0) {
                continue;
            }

            $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
            $allowedExts = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx'];

            if (! in_array($ext, $allowedExts)) {
                $skipped++;

                continue;
            }

            if (count($files) >= self::MAX_ZIP_FILES || $uncompressedBytes + $stat['size'] > self::MAX_ZIP_UNCOMPRESSED_BYTES) {
                $failures[] = [
                    'file' => $name,
                    'error' => 'ZIP import limit exceeded.',
                ];

                continue;
            }

            $source = $zip->getStream($name);
            if ($source === false) {
                $failures[] = ['file' => $name, 'error' => 'Unable to read ZIP entry.'];

                continue;
            }

            $safeName = safe_filename(pathinfo($name, PATHINFO_BASENAME));
            $destPath = $tempDir.'/'.$safeName;

            $destination = fopen($destPath, 'wb');
            if ($destination === false) {
                fclose($source);
                $failures[] = ['file' => $name, 'error' => 'Unable to create temporary file.'];

                continue;
            }
            stream_copy_to_stream($source, $destination);
            fclose($source);
            fclose($destination);
            $uncompressedBytes += $stat['size'];

            $files[] = [
                'path' => $destPath,
                'original_name' => pathinfo($name, PATHINFO_FILENAME),
                'display_name' => $name,
            ];
        }

        $zip->close();

        DB::transaction(function () use ($files, $userId, $categoryId, $description, &$count, &$failures) {
            foreach ($files as $fileData) {
                try {
                    $path = Storage::disk('s3')->putFileAs('documents', $fileData['path'], basename($fileData['path']));

                    $this->repo->store([
                        'user_id' => $userId,
                        'category_id' => $categoryId,
                        'doc_name' => $fileData['original_name'],
                        'doc_title' => $fileData['original_name'],
                        'doc_upload' => $path,
                        'image' => null,
                        'description' => $description ?: null,
                    ]);

                    $count++;
                } catch (\Throwable $e) {
                    $failures[] = [
                        'file' => $fileData['display_name'],
                        'error' => $e->getMessage(),
                    ];
                }
            }
        });

        // Clean up temp files
        foreach (glob($tempDir.'/*') as $f) {
            @unlink($f);
        }
        @rmdir($tempDir);

        return ['count' => $count, 'failures' => $failures, 'skipped' => $skipped];
    }
}
