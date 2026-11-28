<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Doc\CompleteChunkedUploadRequest;
use App\Http\Requests\Doc\InitChunkedUploadRequest;
use App\Http\Requests\Doc\StoreUploadChunkRequest;
use App\Services\Documents\ChunkedUploadsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ChunkedUploadController extends Controller
{
    public function __construct(private readonly ChunkedUploadsService $uploads) {}

    public function init(InitChunkedUploadRequest $request): JsonResponse
    {
        return $this->respond($this->uploads->init($request->user(), $request->validated()));
    }

    public function chunk(StoreUploadChunkRequest $request, string $uploadId): JsonResponse
    {
        return $this->respond($this->uploads->chunk(
            $request->user(),
            $uploadId,
            (int) $request->validated('chunk_index'),
        ));
    }

    public function complete(CompleteChunkedUploadRequest $request, string $uploadId): JsonResponse
    {
        return $this->respond($this->uploads->complete($request->user(), $uploadId, $request->validated()));
    }

    public function status(Request $request, string $uploadId): JsonResponse
    {
        return $this->respond($this->uploads->status($request->user(), $uploadId));
    }

    public function cancel(Request $request, string $uploadId): JsonResponse
    {
        return $this->respond($this->uploads->cancel($request->user(), $uploadId));
    }

    private function respond(array $result): JsonResponse
    {
        return response()->json($result['body'], $result['status']);
    }
}
