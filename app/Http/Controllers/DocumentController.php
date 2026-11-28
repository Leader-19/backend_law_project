<?php

namespace App\Http\Controllers;

use App\Http\Requests\Doc\DocumentRequest;
use App\Http\Requests\Doc\BatchDocumentUploadRequest;
use App\Http\Requests\Doc\BatchZipDocumentUploadRequest;
use App\Http\Requests\Doc\BulkDestroyDocumentsRequest;
use App\Http\Requests\Doc\DocumentIndexRequest;
use App\Models\Document;
use App\Services\Documents\DocumentsService;
use Inertia\Inertia;

class DocumentController extends Controller
{
    public function __construct(
        protected DocumentsService $service,
    ) {}

    public function index(DocumentIndexRequest $request)
    {
        $filters = $request->validated();
        $perPage = (int) ($filters['per_page'] ?? 10);
        $page = (int) ($filters['page'] ?? 1);
        $search = trim((string) ($filters['search'] ?? ''));
        $searchType = $filters['search_type'] ?? 'all';
        $categoryIds = $filters['category_ids'] ?? [];

        if ($categoryIds === [] && ! empty($filters['category_id'])) {
            $categoryIds = [(int) $filters['category_id']];
        }

        $user = $request->user();
        $isAdmin = $user->hasRole('Admin');
        $viewableCategoryIds = $isAdmin ? null : $user->getViewableCategoryIds();
        if (! $isAdmin) {
            $categoryIds = $categoryIds === []
                ? $viewableCategoryIds
                : array_values(array_intersect($categoryIds, $viewableCategoryIds));
            if ($categoryIds === []) {
                $categoryIds = [-1];
            }
        }

        $paginated = $this->service->getPaginated(
            $perPage,
            $page,
            $search,
            $categoryIds,
            $searchType
        );

        return Inertia::render('Documents/DocumentIndex', [
            'documents' => $paginated->items(),
            'categories' => $this->service->categories($viewableCategoryIds),
            'selectedCategoryIds' => $categoryIds,
            'searchType' => $searchType,
            'pagination' => [
                'current_page' => $paginated->currentPage(),
                'last_page' => $paginated->lastPage(),
                'per_page' => $paginated->perPage(),
                'total' => $paginated->total(),
            ],
        ]);
    }

    public function create()
    {
        return Inertia::render('Documents/DocumentCreate', [
            'categories' => $this->service->categories(),
        ]);
    }

    public function store(DocumentRequest $request)
    {
        $category = $this->service->findCategory($request->validated('category_id'));
        $this->authorize('create', [Document::class, $category]);
        $this->service->queueSingleUpload(
            $request->user(),
            $request->validated(),
            $request->file('doc_upload'),
            $request->file('image'),
        );

        return redirect()->route('documents.index')
            ->with('success', 'Document upload queued. It will appear after background processing finishes.');
    }

    public function show(string $id)
    {
        $document = $this->service->find($id);
        $this->authorize('view', $document);

        return Inertia::render('Documents/DocumentDetails', [
            'document' => $document,
        ]);
    }

    public function edit(string $id)
    {
        $document = $this->service->find($id);
        $this->authorize('update', $document);

        return Inertia::render('Documents/DocumentUpdate', [
            'document' => $document,
            'categories' => $this->service->categories(),
        ]);
    }

    public function update(DocumentRequest $request, string $id)
    {
        $document = $this->service->find($id);
        $this->authorize('update', $document);
        $this->authorizeCategoryMove($request, $document->category_id);

        $this->service->update($id, $request->validated(), $request->file('doc_upload'), $request->file('image'));

        $this->service->clearCategoryCache();

        return redirect()->route('documents.index')
            ->with('success', 'Document updated successfully!');
    }

    public function destroy(string $id)
    {
        $document = $this->service->find($id);
        $this->authorize('delete', $document);

        $this->service->delete($id);

        $this->service->clearCategoryCache();

        return redirect()->route('documents.index')
            ->with('success', 'Document deleted successfully!');
    }

    /**
     * Optimized bulk delete – load once, authorize, then delete.
     */
    public function bulkDestroy(BulkDestroyDocumentsRequest $request)
    {
        $validated = $request->validated();

        $documents = $this->service->findMany($validated['ids']);

        foreach ($documents as $document) {
            $this->authorize('delete', $document);
        }

        foreach ($documents as $document) {
            $this->service->delete($document->id);
        }

        $this->service->clearCategoryCache();

        return redirect()->route('documents.index')
            ->with('success', 'Selected documents deleted successfully!');
    }

    public function batchCreate()
    {
        return Inertia::render('Documents/DocumentBatchCreate', [
            'categories' => $this->service->categories(),
        ]);
    }

    public function batchStore(BatchDocumentUploadRequest $request)
    {
        $validated = $request->validated();

        $category = $this->service->findCategory($validated['category_id']);
        $this->authorize('create', [Document::class, $category]);
        $request->assertAllFilesUploaded();
        $queued = $this->service->queueBatchUploads(
            $request->user(),
            $category,
            $validated,
            $validated['doc_upload'],
        );

        return redirect()->route('documents.index')
            ->with('success', "{$queued} document(s) queued for background import. They will appear after processing finishes.");
    }

    public function batchStoreZip(BatchZipDocumentUploadRequest $request)
    {
        $validated = $request->validated();

        $category = $this->service->findCategory($validated['category_id']);
        $this->authorize('create', [Document::class, $category]);
        $supportedFileCount = $request->importableFileCount();
        $zipFile = $validated['zip_file'];
        $this->service->queueZipUpload($request->user(), $category, $validated, $zipFile, $supportedFileCount);

        return redirect()->route('documents.index')
            ->with('success', "ZIP import queued for {$supportedFileCount} document(s). Documents will appear after background processing finishes.");
    }

    /**
     * authorize('update', $document) only checks permission on the
     * document's current category. Since category_id is a plain editable
     * field, a user with edit rights on category A could otherwise move a
     * document into category B without ever being checked against B.
     */
    private function authorizeCategoryMove(DocumentRequest $request, ?int $currentCategoryId): void
    {
        $newCategoryId = (int) $request->validated('category_id');

        if ($newCategoryId === $currentCategoryId) {
            return;
        }

        $targetCategory = $this->service->findCategory($newCategoryId);
        abort_unless(
            $request->user()->hasRole('Admin') || $request->user()->hasCategoryPermission('edit', $targetCategory),
            403,
            'You do not have permission to move this document into the selected category.'
        );
    }
}
