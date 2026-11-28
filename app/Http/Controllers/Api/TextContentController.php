<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\TextContent\TextContentRequest;
use App\Http\Requests\TextContent\ApiTextContentIndexRequest;
use App\Models\TextContent;
use App\Services\TextContents\TextContentsService;
use Illuminate\Http\Request;

class TextContentController extends Controller
{
    public function __construct(private readonly TextContentsService $contents) {}

    public function index(ApiTextContentIndexRequest $request)
    {
        $user = $request->user();
        $isAdmin = $user && $user->hasRole('Admin');
        $viewableIds = $isAdmin ? null : ($user
            ? $user->getViewableCategoryIds()
            : $this->contents->publicCategoryIds());

        $filters = $request->validated();
        $perPage = (int) ($filters['per_page'] ?? 15);

        if (! $isAdmin && empty($viewableIds)) {
            return response()->json([
                'status' => 'success',
                'data' => [],
                'pagination' => [
                    'current_page' => 1,
                    'last_page' => 1,
                    'per_page' => (int) $perPage,
                    'total' => 0,
                ],
            ]);
        }

        $paginated = $this->contents->apiPaginate($viewableIds, $isAdmin, $filters['search'] ?? '', $filters['category_id'] ?? null, $perPage);

        return response()->json([
            'status' => 'success',
            'data' => $paginated->items(),
            'pagination' => [
                'current_page' => $paginated->currentPage(),
                'last_page' => $paginated->lastPage(),
                'per_page' => $paginated->perPage(),
                'total' => $paginated->total(),
            ],
        ]);
    }

    public function store(TextContentRequest $request)
    {
        $category = $this->contents->findCategory($request->validated('category_id'));
        $this->authorize('create', [TextContent::class, $category]);

        $textContent = $this->contents->create($request->validated(), $request->user()->id);

        return response()->json([
            'status' => 'success',
            'message' => 'Text content created successfully.',
            'data' => $textContent->load('category:id,title'),
        ], 201);
    }

    public function show(Request $request, string $id)
    {
        $textContent = $this->contents->find($id);
        $user = $request->user();
        $isAdmin = $user && $user->hasRole('Admin');

        $allowed = $isAdmin
            || ($user && $textContent->category && $user->hasCategoryPermission('view', $textContent->category))
            || (! $user && $textContent->category && $textContent->category->access_type === 'public');

        if (! $allowed) {
            return response()->json(['status' => 'error', 'message' => 'You do not have access to view this content.'], 403);
        }

        return response()->json([
            'status' => 'success',
            'data' => $textContent,
        ]);
    }

    public function update(TextContentRequest $request, string $id)
    {
        $textContent = $this->contents->find($id);
        $this->authorize('update', $textContent);
        $this->authorizeCategoryMove($request, $textContent->category_id);

        $textContent = $this->contents->update($id, $request->validated());

        return response()->json([
            'status' => 'success',
            'message' => 'Text content updated successfully.',
            'data' => $textContent->load('category:id,title'),
        ]);
    }

    public function destroy(string $id)
    {
        $textContent = $this->contents->find($id);
        $this->authorize('delete', $textContent);

        $this->contents->delete($id);

        return response()->noContent();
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

        $targetCategory = $this->contents->findCategory($newCategoryId);
        abort_unless(
            $request->user()->hasRole('Admin') || $request->user()->hasCategoryPermission('edit', $targetCategory),
            403,
            'You do not have permission to move this content into the selected category.'
        );
    }
}
