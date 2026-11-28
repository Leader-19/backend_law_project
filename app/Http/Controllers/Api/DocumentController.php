<?php

namespace App\Http\Controllers\Api;

use App\Models\Document;
use App\Http\Requests\Doc\ApiDocumentPreviewRequest;
use App\Services\Documents\ApiDocumentsService;
use Illuminate\Http\Request;

class DocumentController extends Controller
{
    public function __construct(private readonly ApiDocumentsService $documents) {}

    public function preview(ApiDocumentPreviewRequest $request)
    {
        $limit = (int) $request->validated('limit');
        $user = $request->user();
        $isAdmin = $user && $user->hasRole('Admin');
        $viewableIds = $isAdmin ? null : ($user
            ? $user->getViewableCategoryIds()
            : $this->documents->publicCategoryIds());

        $cacheKey = 'api.documents.preview.'.md5(($isAdmin ? 'admin' : implode(',', $viewableIds)).":{$limit}");

        $categories = $this->documents->categoryTree($viewableIds, $isAdmin, $limit, $cacheKey);

        return response()->json([
            'status' => 'success',
            'categories' => $categories,
            'is_preview' => true,
            'preview_limit' => $limit,
        ]);
    }

    public function index(Request $request)
    {
        $user = $request->user();
        $isAdmin = $user && $user->hasRole('Admin');
        $viewableIds = $isAdmin ? null : ($user
            ? $user->getViewableCategoryIds()
            : $this->documents->publicCategoryIds());

        if (! $isAdmin && empty($viewableIds)) {
            return response()->json([
                'status' => 'success',
                'categories' => [],
                'documents_per_category_limit' => 10,
            ]);
        }

        $cacheKey = $isAdmin
            ? 'api.documents.index.admin'
            : 'api.documents.index.'.md5(implode(',', $viewableIds ?? []));

        $categories = $this->documents->categoryTree($viewableIds, $isAdmin, 10, $cacheKey);

        return response()->json([
            'status' => 'success',
            'categories' => $categories,
            'documents_per_category_limit' => 10,
        ]);
    }

    public function myDocuments(Request $request)
    {
        $user = $request->user();

        if (! $user) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        $isAdmin = $user->hasRole('Admin');
        $plan = $isAdmin ? null : $this->documents->subscriptionPlanFor($user);

        $isFreePlan = false;
        $limitPerCategory = null;
        $planName = $isAdmin ? 'Admin' : ($plan?->name ?? 'Free');

        if (! $isAdmin) {
            $isFreePlan = ! $plan || $plan->slug === 'free' || (float) ($plan->price ?? 0) === 0.0;
            $limitPerCategory = $isFreePlan ? ($plan->max_documents ?? 5) : ($plan->max_documents ?? null);
        }

        $viewableIds = $user->getViewableCategoryIds();
        $docLimit = $limitPerCategory ?? 100;

        if (empty($viewableIds) && ! $isAdmin) {
            return response()->json([
                'status' => 'success',
                'categories' => [],
                'is_free_plan' => $isFreePlan,
                'plan_name' => $planName,
                'documents_per_category_limit' => $limitPerCategory,
            ]);
        }

        $tree = $this->documents->categoriesTree($viewableIds, $isAdmin, $docLimit);

        return response()->json([
            'status' => 'success',
            'categories' => $tree,
            'is_free_plan' => $isFreePlan,
            'plan_name' => $planName,
            'documents_per_category_limit' => $limitPerCategory,
        ]);
    }

    public function getContent(Request $request, Document $document)
    {
        $user = $request->user();

        if (! $user) {
            return response()->json([
                'status' => 'error',
                'message' => 'សូមចុះឈ្មោះ ឬចូលគណនីដើម្បីអានឯកសារនេះ (Please register or log in to view this document).',
                'requires_auth' => true,
            ], 401);
        }

        $document->loadMissing('category:id,title');

        if (! $user->hasRole('Admin')) {
            $viewableCategoryIds = $user->getViewableCategoryIds();
            if (! in_array($document->category_id, $viewableCategoryIds, true)) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'អ្នកមិនមានសិទ្ធិចូលមើលឯកសារនេះទេ (You do not have access to view this document).',
                ], 403);
            }
        }

        // Cache extracted content (files don't change often)
        $content = $this->documents->content($document);

        return response()->json([
            'document' => [
                'id' => $document->uuid,
                'doc_name' => $document->doc_name,
                'doc_title' => $document->doc_title,
                'description' => $document->description,
                'category' => $document->category,
            ],
            'content' => $content,
        ]);
    }

    /**
     * Stream the original document file to an authenticated, authorized user.
     * The file lives on R2 (new/migrated documents) or local disk (anything
     * not yet migrated) - this is the only legitimate way to reach its bytes,
     * since no public URL exists for documents.
     */
    public function file(Request $request, Document $document)
    {
        $user = $request->user();

        if (! $user) {
            return response()->json([
                'status' => 'error',
                'message' => 'Please log in to view this document.',
            ], 401);
        }

        if (! $user->hasRole('Admin')) {
            $viewableCategoryIds = $user->getViewableCategoryIds();
            if (! in_array($document->category_id, $viewableCategoryIds, true)) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'You do not have access to view this document.',
                ], 403);
            }
        }

        $source = $this->documents->source($document);

        if (! $source) {
            return response()->json(['status' => 'error', 'message' => 'File not found.'], 404);
        }

        return $this->documents->fileResponse($source);
    }

    public function show(Request $request, Document $document)
    {
        $document->loadMissing('category:id,title,access_type,parent_id');
        $user = $request->user();
        if (! $user->hasRole('Admin') && ! $user->hasCategoryPermission('view', $document->category)) {
            return response()->json(['status' => 'error', 'message' => 'You do not have access to view this document.'], 403);
        }

        return response()->json([
            'status' => 'success',
            'document' => [
                'id' => $document->uuid,
                'doc_name' => $document->doc_name,
                'doc_title' => $document->doc_title,
                'description' => $document->description,
                'doc_upload' => $document->doc_upload,
                'image' => $document->image,
                'category' => $document->category,
            ],
        ]);
    }

}
