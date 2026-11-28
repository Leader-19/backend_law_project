<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Http\Requests\Library\BulkDestroyLibraryRequest;
use App\Http\Requests\Library\LibraryCheckRequest;
use App\Http\Requests\Library\LibraryIndexRequest;
use App\Http\Requests\Library\StoreLibraryDocumentRequest;
use App\Services\Library\LibraryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LibraryController extends Controller
{
    public function __construct(private readonly LibraryService $library) {}

    public function index(LibraryIndexRequest $request): JsonResponse
    {
        $user = $request->user();
        $viewableCategoryIds = $user->getViewableCategoryIds();
        $data = $this->library->indexData($user, $viewableCategoryIds, $request->validated());
        $libraryItems = $data['items'];
        // Eloquent casts the primary key back to int on read regardless of
        // what's assigned to it, so the uuid swap has to happen on the
        // already-converted array, not on the live model attribute.
        $libraryItems->getCollection()->transform(function ($document) {
            $array = $document->toArray();
            $array['id'] = $document->uuid;

            return $array;
        });

        return response()->json([
            'status' => 'success',
            'data' => $libraryItems->items(),
            'categories' => $data['categories'],
            'total' => $libraryItems->total(),
            'current_page' => $libraryItems->currentPage(),
            'last_page' => $libraryItems->lastPage(),
            'per_page' => $libraryItems->perPage(),
        ]);
    }

    public function store(StoreLibraryDocumentRequest $request): JsonResponse
    {
        $user = $request->user();
        $document = $this->library->findDocumentByUuid($request->validated('document_id'));

        if (! $document->category || ! $user->hasCategoryPermission('view', $document->category)) {
            return response()->json(['status' => 'error', 'message' => 'You do not have access to this document.'], 403);
        }

        if (! $this->library->add($user, $document)) {
            return response()->json([
                'status' => 'success',
                'message' => 'Document is already in your library.',
            ]);
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Document added to your library.',
        ]);
    }

    public function destroy(Request $request, Document $document): JsonResponse
    {
        $user = $request->user();

        $this->library->remove($user, $document);

        return response()->json([
            'status' => 'success',
            'message' => 'Document removed from your library.',
        ]);
    }

    public function bulkDestroy(BulkDestroyLibraryRequest $request): JsonResponse
    {
        $user = $request->user();
        $deleted = $this->library->removeByUuids($user, $request->validated('document_ids'));

        return response()->json([
            'status' => 'success',
            'message' => "{$deleted} document(s) removed from your library.",
            'deleted_count' => $deleted,
        ]);
    }

    public function check(LibraryCheckRequest $request): JsonResponse
    {
        $user = $request->user();
        $inLibrary = $this->library->containsUuid($user, $request->validated('document_id'));

        return response()->json(['in_library' => $inLibrary]);
    }
}
