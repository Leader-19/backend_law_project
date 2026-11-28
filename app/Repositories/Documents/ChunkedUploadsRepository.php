<?php

namespace App\Repositories\Documents;

use App\Interfaces\Documents\ChunkedUploadsInterface;
use Illuminate\Support\Facades\File;

class ChunkedUploadsRepository implements ChunkedUploadsInterface
{
    private const CHUNK_DIR = 'chunks';

    public function createSession(string $uploadId, array $metadata): void
    {
        $directory = $this->directory($uploadId);
        File::makeDirectory($directory, 0755, true, true);
        $this->writeMetadata($uploadId, $metadata);
    }

    public function directoryExists(string $uploadId): bool
    {
        return File::isDirectory($this->directory($uploadId));
    }

    public function metadataExists(string $uploadId): bool
    {
        return File::exists($this->metadataPath($uploadId));
    }

    public function readMetadata(string $uploadId): array
    {
        return json_decode(File::get($this->metadataPath($uploadId)), true) ?? [];
    }

    public function writeMetadata(string $uploadId, array $metadata): void
    {
        File::put($this->metadataPath($uploadId), json_encode($metadata));
    }

    public function chunkExists(string $uploadId, int $index): bool
    {
        return File::exists($this->chunkPath($uploadId, $index));
    }

    public function uploadedChunkCount(string $uploadId, int $totalChunks): int
    {
        $count = 0;
        for ($index = 0; $index < $totalChunks; $index++) {
            if ($this->chunkExists($uploadId, $index)) {
                $count++;
            }
        }

        return $count;
    }

    public function receiveChunk(string $uploadId, int $index, int $maxBytes): array
    {
        $path = $this->chunkPath($uploadId, $index);
        $input = fopen('php://input', 'rb');
        $output = fopen($path, 'wb');

        if ($input === false || $output === false) {
            if (is_resource($input)) fclose($input);
            if (is_resource($output)) fclose($output);

            return ['status' => 'open_failed'];
        }

        $bytes = stream_copy_to_stream($input, $output, $maxBytes + 1);
        fclose($input);
        fclose($output);

        return ['status' => 'written', 'bytes' => $bytes];
    }

    public function assemble(string $uploadId, string $filename, int $totalChunks): array
    {
        $path = $this->assembledPath($uploadId, $filename);
        $output = fopen($path, 'wb');
        if (! $output) {
            return ['status' => 'output_failed', 'path' => $path];
        }

        $size = 0;
        for ($index = 0; $index < $totalChunks; $index++) {
            $input = fopen($this->chunkPath($uploadId, $index), 'rb');
            if ($input === false) {
                fclose($output);
                @unlink($path);

                return ['status' => 'chunk_unreadable', 'path' => $path];
            }

            $copied = stream_copy_to_stream($input, $output);
            fclose($input);
            if ($copied === false) {
                fclose($output);
                @unlink($path);

                return ['status' => 'copy_failed', 'path' => $path];
            }
            $size += $copied;
        }
        fclose($output);

        return ['status' => 'assembled', 'path' => $path, 'size' => $size];
    }

    public function deleteChunk(string $uploadId, int $index): void
    {
        File::delete($this->chunkPath($uploadId, $index));
    }

    public function deleteDirectory(string $uploadId): void
    {
        File::deleteDirectory($this->directory($uploadId));
    }

    public function assembledPath(string $uploadId, string $filename): string
    {
        return $this->directory($uploadId).'/assembled_'.$filename;
    }

    public function directoryPath(string $uploadId): string
    {
        return $this->directory($uploadId);
    }

    public function deletePath(string $path): void
    {
        File::delete($path);
    }

    private function directory(string $uploadId): string
    {
        return storage_path('app/'.self::CHUNK_DIR.'/'.$uploadId);
    }

    private function metadataPath(string $uploadId): string
    {
        return $this->directory($uploadId).'/meta.json';
    }

    private function chunkPath(string $uploadId, int $index): string
    {
        return $this->directory($uploadId).'/chunk_'.str_pad($index, 6, '0', STR_PAD_LEFT);
    }
}
