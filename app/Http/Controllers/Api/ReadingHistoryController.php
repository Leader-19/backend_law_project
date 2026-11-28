<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Document;
use App\Models\ReadingHistory;
use App\Http\Requests\ReadingHistory\UpdateApiReadingProgressRequest;
use App\Services\ReadingHistory\ReadingHistoryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReadingHistoryController extends Controller
{
    public function __construct(private readonly ReadingHistoryService $historyService) {}

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $viewableCategoryIds = $user->getViewableCategoryIds();
        $history = $this->historyService->paginateForUser($user, $viewableCategoryIds, true);

        // Eloquent casts the primary key back to int on read regardless of
        // what's assigned to it, so the uuid swap has to happen on the
        // already-converted array, not on the live model attribute.
        $history->getCollection()->transform(function ($entry) {
            $array = $entry->toArray();
            if ($entry->document) {
                $array['document']['id'] = $entry->document->uuid;
            }

            return $array;
        });

        return response()->json([
            'status' => 'success',
            'data' => $history->items(),
            'pagination' => [
                'current_page' => $history->currentPage(),
                'last_page' => $history->lastPage(),
                'per_page' => $history->perPage(),
                'total' => $history->total(),
            ],
        ]);
    }

    public function updateProgress(UpdateApiReadingProgressRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $user = $request->user();
        $document = Document::with('category')->where('uuid', $validated['document_id'])->firstOrFail();
        abort_unless($document->category && $user->hasCategoryPermission('view', $document->category), 403);

        $history = $this->historyService->updateProgress($user, $document, (int) $validated['last_page'], (int) $validated['total_pages']);

        return response()->json([
            'status' => 'success',
            'progress_percent' => $history->progress_percent,
            'last_page' => $history->last_page,
        ]);
    }

    public function getProgress(Request $request, Document $document): JsonResponse
    {
        $user = $request->user();
        $document->loadMissing('category');
        abort_unless($document->category && $user->hasCategoryPermission('view', $document->category), 403);

        $history = $this->historyService->progressFor($user, $document);

        return response()->json([
            'status' => 'success',
            'last_page' => $history?->last_page ?? 1,
            'total_pages' => $history?->total_pages ?? 1,
            'progress_percent' => $history?->progress_percent ?? 0,
        ]);
    }
}
