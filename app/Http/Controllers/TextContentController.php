<?php

namespace App\Http\Controllers;

use App\Http\Requests\TextContent\TextContentRequest;
use App\Http\Requests\TextContent\BulkDestroyTextContentRequest;
use App\Http\Requests\TextContent\IndexTextContentRequest;
use App\Services\Categories\CategoriesService;
use App\Services\TextContents\TextContentsService;
use App\Models\TextContent;
use Inertia\Inertia;

class TextContentController extends Controller
{
    public function __construct(
        private readonly TextContentsService $textContents,
        private readonly CategoriesService $categories,
    ) {}

    public function index(IndexTextContentRequest $request)
    {
        $filters = $request->validated();
        $data = $this->textContents->indexData(
            $request->user(),
            (int) ($filters['per_page'] ?? 10),
            (int) ($filters['page'] ?? 1),
            trim($filters['search'] ?? ''),
            isset($filters['category_id']) ? (int) $filters['category_id'] : null,
        );

        return Inertia::render('TextContents/TextContentIndex', [
            ...$data,
            'search' => $filters['search'] ?? '',
            'selectedCategoryId' => $filters['category_id'] ?? null,
        ]);
    }

    public function create()
    {
        return Inertia::render('TextContents/TextContentCreate', [
            'categories' => $this->textContents->categories(),
        ]);
    }

    public function store(TextContentRequest $request)
    {
        $validated = $request->validated();

        $category = $this->categories->find($validated['category_id']);
        $this->authorize('create', [TextContent::class, $category]);

        $this->textContents->create($validated, $request->user()->id);

        return redirect()->route('text-contents.index')
            ->with('success', 'Text content created successfully!');
    }

    public function show(string $id)
    {
        $textContent = $this->textContents->find($id);
        $this->authorize('view', $textContent);

        return Inertia::render('TextContents/TextContentShow', [
            'textContent' => $textContent,
        ]);
    }

    public function edit(string $id)
    {
        $textContent = $this->textContents->find($id);
        $this->authorize('update', $textContent);

        return Inertia::render('TextContents/TextContentUpdate', [
            'textContent' => $textContent,
            'categories' => $this->textContents->categories(),
        ]);
    }

    public function update(TextContentRequest $request, string $id)
    {
        $textContent = $this->textContents->find($id);
        $this->authorize('update', $textContent);
        $this->authorizeCategoryMove($request, $textContent->category_id);

        $this->textContents->update($id, $request->validated());

        return redirect()->route('text-contents.index')
            ->with('success', 'Text content updated successfully!');
    }

    public function destroy(string $id)
    {
        $textContent = $this->textContents->find($id);
        $this->authorize('delete', $textContent);
        $this->textContents->delete($id);

        return redirect()->route('text-contents.index')
            ->with('success', 'Text content deleted successfully!');
    }

    public function bulkDestroy(BulkDestroyTextContentRequest $request)
    {
        $validated = $request->validated();

        foreach ($validated['ids'] as $id) {
            $textContent = $this->textContents->find($id);
            $this->authorize('delete', $textContent);
        }

        $this->textContents->bulkDelete($validated['ids']);

        return redirect()->route('text-contents.index')
            ->with('success', 'Selected text contents deleted successfully!');
    }

    /**
     * authorize('update', $textContent) only checks permission on the
     * record's current category. Since category_id is a plain editable
     * field, a user with edit rights on category A could otherwise move a
     * record into category B without ever being checked against B.
     */
    private function authorizeCategoryMove(TextContentRequest $request, ?int $currentCategoryId): void
    {
        $newCategoryId = (int) $request->validated('category_id');

        if ($newCategoryId === $currentCategoryId) {
            return;
        }

        $targetCategory = $this->categories->find($newCategoryId);
        abort_unless(
            $request->user()->hasRole('Admin') || $request->user()->hasCategoryPermission('edit', $targetCategory),
            403,
            'You do not have permission to move this content into the selected category.'
        );
    }
}
