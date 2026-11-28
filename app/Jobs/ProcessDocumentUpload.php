<?php

namespace App\Jobs;

use App\Models\Document;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class ProcessDocumentUpload implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $timeout = 3600;

    /** @param array{doc_name:string,doc_title:string,description:?string,category_id:int,user_id:int} $attributes */
    public function __construct(
        public string $sourcePath,
        public string $cleanupDirectory,
        public string $documentUuid,
        public string $documentStoragePath,
        public array $attributes,
        public ?string $imageSourcePath = null,
        public ?string $imageStoragePath = null,
    ) {
        $this->onQueue('uploads');
    }

    public function backoff(): array
    {
        return [30, 120, 300];
    }

    public function handle(): void
    {
        if (Document::where('uuid', $this->documentUuid)->exists()) {
            $this->cleanupStagedFiles();

            return;
        }

        $uploadedPaths = [];

        try {
            $this->uploadFile($this->sourcePath, $this->documentStoragePath);
            $uploadedPaths[] = $this->documentStoragePath;

            if ($this->imageSourcePath && $this->imageStoragePath) {
                $this->uploadFile($this->imageSourcePath, $this->imageStoragePath);
                $uploadedPaths[] = $this->imageStoragePath;
            }

            $document = new Document($this->attributes + [
                'doc_upload' => $this->documentStoragePath,
                'image' => $this->imageStoragePath,
            ]);
            $document->uuid = $this->documentUuid;
            $document->save();
        } catch (Throwable $exception) {
            foreach ($uploadedPaths as $path) {
                Storage::disk('s3')->delete($path);
            }

            throw $exception;
        }

        $this->cleanupStagedFiles();
    }

    public function failed(?Throwable $exception): void
    {
        $this->cleanupStagedFiles();

        Log::error('Queued document upload failed.', [
            'document_uuid' => $this->documentUuid,
            'source_path' => $this->sourcePath,
            'exception' => $exception?->getMessage(),
        ]);
    }

    private function uploadFile(string $sourcePath, string $destination): void
    {
        $stream = fopen($sourcePath, 'rb');

        if ($stream === false) {
            throw new RuntimeException('The staged upload file is missing or unreadable.');
        }

        try {
            if (! Storage::disk('s3')->put($destination, $stream)) {
                throw new RuntimeException('The document could not be written to object storage.');
            }
        } finally {
            fclose($stream);
        }
    }

    private function cleanupStagedFiles(): void
    {
        if (is_dir($this->cleanupDirectory)) {
            \Illuminate\Support\Facades\File::deleteDirectory($this->cleanupDirectory);
        } else {
            @unlink($this->sourcePath);
            if ($this->imageSourcePath) {
                @unlink($this->imageSourcePath);
            }
        }
    }
}
