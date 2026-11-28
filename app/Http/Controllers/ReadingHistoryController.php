<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Models\ReadingHistory;
use App\Http\Requests\ReadingHistory\UpdateReadingProgressRequest;
use App\Services\ReadingHistory\ReadingHistoryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ReadingHistoryController extends Controller
{
    public function __construct(private readonly ReadingHistoryService $historyService) {}

    public function index(Request $request): Response
    {
        $viewableCategoryIds = $request->user()->getViewableCategoryIds();
        $history = $this->historyService->paginateForUser($request->user(), $viewableCategoryIds);

        return Inertia::render('ReadingHistory/Index', [
            'history' => $history,
        ]);
    }

    public function updateProgress(UpdateReadingProgressRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $user = $request->user();
        $document = Document::with('category')->findOrFail($validated['document_id']);
        abort_unless($document->category && $user->hasCategoryPermission('view', $document->category), 403);
        $history = $this->historyService->updateProgress($user, $document, (int) $validated['last_page'], (int) $validated['total_pages']);

        return response()->json([
            'progress_percent' => $history->progress_percent,
            'last_page' => $history->last_page,
        ]);
    }

    public function getProgress(Request $request, int $documentId): JsonResponse
    {
        $document = Document::with('category')->findOrFail($documentId);
        abort_unless($document->category && $request->user()->hasCategoryPermission('view', $document->category), 403);

        $history = $this->historyService->progressFor($request->user(), $document);

        return response()->json([
            'last_page' => $history?->last_page ?? 1,
            'total_pages' => $history?->total_pages ?? 1,
            'progress_percent' => $history?->progress_percent ?? 0,
        ]);
    }
}
