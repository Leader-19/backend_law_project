<?php

namespace App\Services\Documents;

use App\Jobs\ProcessDocumentUpload;
use App\Jobs\ProcessDocumentZipImport;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class DocumentUploadQueue
{
    public function dispatchZip(UploadedFile $archive, int $userId, int $categoryId, ?string $description): void
    {
        $uploadId = (string) Str::uuid();
        $stagedPath = $archive->storeAs("queued-uploads/{$uploadId}", 'archive.zip', 'local');
        $cleanupDirectory = Storage::disk('local')->path("queued-uploads/{$uploadId}");

        try {
            ProcessDocumentZipImport::dispatch(
                Storage::disk('local')->path($stagedPath),
                $archive->getClientOriginalName(),
                $cleanupDirectory,
                $userId,
                $categoryId,
                $description,
            );
        } catch (Throwable $exception) {
            if (is_dir($cleanupDirectory)) \Illuminate\Support\Facades\File::deleteDirectory($cleanupDirectory);
            throw $exception;
        }
    }

    /**
     * Stage request files on the shared local volume, then enqueue their R2
     * transfer and document record creation.
     *
     * @param array{doc_name:string,doc_title:string,description:?string,category_id:int,user_id:int} $attributes
     */
    public function dispatch(
        UploadedFile $documentFile,
        array $attributes,
        ?UploadedFile $imageFile = null,
        ?string $existingDocumentPath = null,
        ?string $cleanupDirectory = null,
    ): void {
        $uploadId = (string) Str::uuid();
        $cleanupDirectory ??= Storage::disk('local')->path("queued-uploads/{$uploadId}");
        $documentName = $documentFile->getClientOriginalName();
        $documentStoragePath = 'documents/'.\safe_filename($documentName);
        $imageStoragePath = $imageFile
            ? 'documents/images/'.\safe_filename($imageFile->getClientOriginalName(), 'image')
            : null;
        $documentUuid = (string) Str::uuid();

        try {
            if ($existingDocumentPath) {
                $sourcePath = $existingDocumentPath;
            } else {
                $stagedPath = $documentFile->storeAs("queued-uploads/{$uploadId}", 'document.'.strtolower($documentFile->getClientOriginalExtension()), 'local');
                $sourcePath = Storage::disk('local')->path($stagedPath);
            }

            $imageSourcePath = null;
            if ($imageFile) {
                $stagedImage = $imageFile->storeAs("queued-uploads/{$uploadId}", 'image.'.strtolower($imageFile->getClientOriginalExtension()), 'local');
                $imageSourcePath = Storage::disk('local')->path($stagedImage);
            }

            ProcessDocumentUpload::dispatch(
                $sourcePath,
                $cleanupDirectory,
                $documentUuid,
                $documentStoragePath,
                $attributes,
                $imageSourcePath,
                $imageStoragePath,
            );
        } catch (Throwable $exception) {
            if (is_dir($cleanupDirectory)) {
                \Illuminate\Support\Facades\File::deleteDirectory($cleanupDirectory);
            }

            throw $exception;
        }
    }
}
