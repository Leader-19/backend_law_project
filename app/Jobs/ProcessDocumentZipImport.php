<?php

namespace App\Jobs;

use App\Services\Documents\DocumentsService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Http\UploadedFile;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Throwable;

class ProcessDocumentZipImport implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $timeout = 3600;

    public function __construct(
        public string $archivePath,
        public string $originalFilename,
        public string $cleanupDirectory,
        public int $userId,
        public int $categoryId,
        public ?string $description,
    ) {
        $this->onQueue('uploads');
    }

    public function backoff(): array
    {
        return [30, 120, 300];
    }

    public function handle(DocumentsService $documents): void
    {
        $archive = new UploadedFile($this->archivePath, $this->originalFilename, 'application/zip', UPLOAD_ERR_OK, true);
        $result = $documents->storeBatchZip($archive, $this->categoryId, $this->description, $this->userId);

        if ($result['count'] === 0 && count($result['failures']) > 0) {
            throw new \RuntimeException('ZIP import failed for every supported file.');
        }

        Log::info('Queued ZIP document import finished.', [
            'user_id' => $this->userId,
            'category_id' => $this->categoryId,
            'imported_count' => $result['count'],
            'failed_count' => count($result['failures']),
            'skipped_count' => $result['skipped'],
        ]);

        $this->cleanupStagedArchive();
    }

    public function failed(?Throwable $exception): void
    {
        $this->cleanupStagedArchive();
        Log::error('Queued ZIP document import failed.', [
            'user_id' => $this->userId,
            'category_id' => $this->categoryId,
            'archive' => $this->originalFilename,
            'exception' => $exception?->getMessage(),
        ]);
    }

    private function cleanupStagedArchive(): void
    {
        if (is_dir($this->cleanupDirectory)) {
            \Illuminate\Support\Facades\File::deleteDirectory($this->cleanupDirectory);
        } else {
            @unlink($this->archivePath);
        }
    }
}
