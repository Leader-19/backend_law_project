<?php

namespace App\Services\Documents;

use App\Interfaces\Documents\ChunkedUploadsInterface;
use App\Models\Document;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class ChunkedUploadsService
{
    private const MAX_CHUNK_SIZE = 5 * 1024 * 1024;
    private const ALLOWED_EXTENSIONS = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx'];

    public function __construct(
        private readonly ChunkedUploadsInterface $uploads,
        private readonly DocumentsService $documents,
        private readonly DocumentUploadQueue $uploadQueue,
    ) {}

    public function init(User $user, array $data): array
    {
        $extension = strtolower(pathinfo($data['filename'], PATHINFO_EXTENSION));
        if (! in_array($extension, self::ALLOWED_EXTENSIONS, true)) {
            return $this->result(['error' => 'File type not allowed. Allowed types: '.implode(', ', self::ALLOWED_EXTENSIONS).'.'], 422);
        }

        $expectedChunks = (int) ceil($data['total_size'] / self::MAX_CHUNK_SIZE);
        if ((int) $data['total_chunks'] !== $expectedChunks) {
            return $this->result(['error' => 'Chunk count does not match the declared file size.'], 422);
        }

        $uploadId = Str::uuid()->toString();
        $this->uploads->createSession($uploadId, [
            'upload_id' => $uploadId,
            'filename' => $data['filename'],
            'total_size' => $data['total_size'],
            'total_chunks' => $data['total_chunks'],
            'user_id' => $user->id,
            'created_at' => now()->toIso8601String(),
        ]);

        return $this->result([
            'upload_id' => $uploadId,
            'chunk_size' => self::MAX_CHUNK_SIZE,
            'total_chunks' => $data['total_chunks'],
        ]);
    }

    public function chunk(User $user, string $uploadId, int $chunkIndex): array
    {
        $missing = $this->loadSession($user, $uploadId, 'Upload session not found. Please restart the upload.');
        if ($missing) return $missing;

        $metadata = $this->uploads->readMetadata($uploadId);
        if (($metadata['status'] ?? null) === 'queued') {
            return $this->result(['message' => 'Upload is already queued for background processing.', 'status' => 'queued'], 202);
        }
        if ($chunkIndex >= $metadata['total_chunks']) {
            return $this->result(['error' => 'Chunk index out of range.'], 400);
        }
        if ($this->uploads->chunkExists($uploadId, $chunkIndex)) {
            return $this->result([
                'message' => 'Chunk already uploaded.',
                'uploaded_chunks' => $this->uploads->uploadedChunkCount($uploadId, $metadata['total_chunks']),
                'total_chunks' => $metadata['total_chunks'],
            ]);
        }

        $expectedBytes = min(self::MAX_CHUNK_SIZE, (int) $metadata['total_size'] - ($chunkIndex * self::MAX_CHUNK_SIZE));
        $stored = $this->uploads->receiveChunk($uploadId, $chunkIndex, self::MAX_CHUNK_SIZE);
        if ($stored['status'] === 'open_failed') {
            return $this->result(['error' => 'Unable to store upload chunk.'], 500);
        }
        $bytes = $stored['bytes'];
        if ($bytes === false || $bytes === 0) {
            $this->uploads->deleteChunk($uploadId, $chunkIndex);

            return $this->result(['error' => 'Empty chunk data.'], 400);
        }
        if ($bytes > self::MAX_CHUNK_SIZE || $bytes !== $expectedBytes) {
            $this->uploads->deleteChunk($uploadId, $chunkIndex);

            return $this->result(['error' => 'Chunk exceeds the 5 MB limit.'], 413);
        }

        return $this->result([
            'message' => 'Chunk received.',
            'chunk_index' => $chunkIndex,
            'uploaded_chunks' => $this->uploads->uploadedChunkCount($uploadId, $metadata['total_chunks']),
            'total_chunks' => $metadata['total_chunks'],
        ]);
    }

    public function complete(User $user, string $uploadId, array $data): array
    {
        $missing = $this->loadSession($user, $uploadId, 'Upload session not found.');
        if ($missing) return $missing;

        $metadata = $this->uploads->readMetadata($uploadId);
        if (($metadata['status'] ?? null) === 'queued') {
            return $this->result(['message' => 'Upload is already queued for background processing.', 'status' => 'queued'], 202);
        }

        $category = $this->documents->findCategory($data['category_id']);
        Gate::authorize('create', [Document::class, $category]);
        if (! $user->canCreateDocument()) {
            return $this->result(['error' => 'Your subscription does not allow more documents.'], 403);
        }

        $filename = \safe_filename($metadata['filename']);
        $assembled = $this->uploads->assemble($uploadId, $filename, $metadata['total_chunks']);
        if ($assembled['status'] === 'output_failed') {
            return $this->result(['error' => 'Failed to create output file.'], 500);
        }
        if ($assembled['status'] === 'chunk_unreadable') {
            return $this->result(['error' => 'A stored upload chunk could not be read.'], 500);
        }
        if ($assembled['status'] === 'copy_failed') {
            return $this->result(['error' => 'Failed to assemble the uploaded file.'], 500);
        }
        if ($assembled['size'] !== (int) $metadata['total_size']) {
            $this->uploads->deletePath($assembled['path']);

            return $this->result(['error' => "File size mismatch. Expected {$metadata['total_size']}, got {$assembled['size']}."], 400);
        }

        $uploadedFile = new UploadedFile($assembled['path'], $metadata['filename'], null, UPLOAD_ERR_OK, true);
        $metadata['status'] = 'queued';
        $this->uploads->writeMetadata($uploadId, $metadata);

        try {
            $this->uploadQueue->dispatch(
                $uploadedFile,
                [
                    'user_id' => $user->id,
                    'category_id' => (int) $data['category_id'],
                    'doc_name' => $data['doc_name'],
                    'doc_title' => $data['doc_title'],
                    'description' => $data['description'] ?? null,
                ],
                existingDocumentPath: $assembled['path'],
                cleanupDirectory: $this->uploads->directoryPath($uploadId),
            );
        } catch (\Throwable $exception) {
            if ($this->uploads->directoryExists($uploadId)) {
                unset($metadata['status']);
                $this->uploads->writeMetadata($uploadId, $metadata);
            }

            throw $exception;
        }

        return $this->result(['message' => 'Upload received and queued for background processing.', 'status' => 'queued'], 202);
    }

    public function status(User $user, string $uploadId): array
    {
        $missing = $this->loadSession($user, $uploadId, 'Upload session not found.');
        if ($missing) return $missing;

        $metadata = $this->uploads->readMetadata($uploadId);
        $uploadedChunks = $this->uploads->uploadedChunkCount($uploadId, $metadata['total_chunks']);

        return $this->result([
            'upload_id' => $uploadId,
            'filename' => $metadata['filename'],
            'total_size' => $metadata['total_size'],
            'uploaded_chunks' => $uploadedChunks,
            'total_chunks' => $metadata['total_chunks'],
            'is_complete' => $uploadedChunks >= $metadata['total_chunks'],
        ]);
    }

    public function cancel(User $user, string $uploadId): array
    {
        if ($this->uploads->directoryExists($uploadId)) {
            if ($this->uploads->metadataExists($uploadId)) {
                $this->ensureOwner($user, $this->uploads->readMetadata($uploadId));
            }
            $this->uploads->deleteDirectory($uploadId);
        }

        return $this->result(['message' => 'Upload cancelled.']);
    }

    private function loadSession(User $user, string $uploadId, string $missingMessage): ?array
    {
        if (! $this->uploads->directoryExists($uploadId)) {
            return $this->result(['error' => $missingMessage], 404);
        }
        if (! $this->uploads->metadataExists($uploadId)) {
            return $this->result(['error' => 'Invalid upload session.'], 400);
        }
        $this->ensureOwner($user, $this->uploads->readMetadata($uploadId));

        return null;
    }

    private function ensureOwner(User $user, array $metadata): void
    {
        abort_unless(
            isset($metadata['user_id']) && (int) $metadata['user_id'] === (int) $user->id,
            403,
            'You do not have access to this upload session.',
        );
    }

    private function result(array $body, int $status = 200): array
    {
        return ['body' => $body, 'status' => $status];
    }
}
