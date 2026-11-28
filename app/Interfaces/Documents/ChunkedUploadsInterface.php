<?php

namespace App\Interfaces\Documents;

interface ChunkedUploadsInterface
{
    public function createSession(string $uploadId, array $metadata): void;
    public function directoryExists(string $uploadId): bool;
    public function metadataExists(string $uploadId): bool;
    public function readMetadata(string $uploadId): array;
    public function writeMetadata(string $uploadId, array $metadata): void;
    public function chunkExists(string $uploadId, int $index): bool;
    public function uploadedChunkCount(string $uploadId, int $totalChunks): int;
    public function receiveChunk(string $uploadId, int $index, int $maxBytes): array;
    public function assemble(string $uploadId, string $filename, int $totalChunks): array;
    public function deleteChunk(string $uploadId, int $index): void;
    public function deleteDirectory(string $uploadId): void;
    public function assembledPath(string $uploadId, string $filename): string;
    public function directoryPath(string $uploadId): string;
    public function deletePath(string $path): void;
}
