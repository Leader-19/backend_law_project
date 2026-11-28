<?php

namespace App\Repositories\Library;

use App\Interfaces\Library\LibraryInterface;
use App\Models\Document;
use App\Models\User;
use App\Models\UserLibrary;
use Illuminate\Support\Facades\DB;

class LibraryRepository implements LibraryInterface
{
    public function findDocumentByUuid(string $uuid): Document
    {
        return Document::with('category')->where('uuid', $uuid)->firstOrFail();
    }

    public function indexData(User $user, array $viewableCategoryIds, array $filters): array
    {
        $query = $user->library()->with('category')->whereHas('category', fn ($q) => $q->whereIn('categories.id', $viewableCategoryIds));
        switch ($filters['sort'] ?? 'newest') {
            case 'oldest': $query->oldest('user_library.created_at'); break;
            case 'title_asc': $query->orderBy('documents.doc_title', 'asc'); break;
            case 'title_desc': $query->orderBy('documents.doc_title', 'desc'); break;
            case 'category': $query->join('categories', 'documents.category_id', '=', 'categories.id')->orderBy('categories.title', 'asc'); break;
            default: $query->latest('user_library.created_at');
        }
        $search = $filters['search'] ?? '';
        if ($search !== '') {
            $query->whereHas('document', fn ($q) => $q->where('doc_name', 'like', "%{$search}%")->orWhere('doc_title', 'like', "%{$search}%")->orWhere('description', 'like', "%{$search}%"));
        }
        $categoryId = $filters['category_id'] ?? null;
        if ($categoryId !== null && $categoryId !== '') {
            $query->where('document_id', function ($q) use ($categoryId) {
                $q->select('id')->from('documents')->when($categoryId === '0', fn ($query) => $query->whereNull('category_id')->orWhere('category_id', 0), fn ($query) => $query->where('category_id', $categoryId));
            });
        }
        $items = $query->paginate((int) ($filters['per_page'] ?? 12));
        $categories = DB::table('user_library')->join('documents', 'user_library.document_id', '=', 'documents.id')->join('categories', 'documents.category_id', '=', 'categories.id')->where('user_library.user_id', $user->id)->whereIn('categories.id', $viewableCategoryIds)->select('categories.id', 'categories.title')->selectRaw('COUNT(DISTINCT user_library.document_id) as document_count')->groupBy('categories.id', 'categories.title')->orderBy('categories.title')->get();
        $uncategorizedCount = DB::table('user_library')->join('documents', 'user_library.document_id', '=', 'documents.id')->where('user_library.user_id', $user->id)->whereIn('documents.category_id', $viewableCategoryIds)->where(fn ($q) => $q->whereNull('documents.category_id')->orWhere('documents.category_id', 0))->count();
        if ($uncategorizedCount > 0) { $categories->push((object) ['id' => '0', 'title' => 'Uncategorized', 'document_count' => $uncategorizedCount]); }
        return ['items' => $items, 'categories' => $categories];
    }
    public function add(User $user, Document $document): bool
    {
        $exists = UserLibrary::where('user_id', $user->id)->where('document_id', $document->id)->exists();
        if (! $exists) { UserLibrary::create(['user_id' => $user->id, 'document_id' => $document->id]); }
        return ! $exists;
    }
    public function remove(User $user, Document $document): int { return UserLibrary::where('user_id', $user->id)->where('document_id', $document->id)->delete(); }
    public function removeByUuids(User $user, array $uuids): int
    {
        $ids = Document::whereIn('uuid', $uuids)->pluck('id');
        return UserLibrary::where('user_id', $user->id)->whereIn('document_id', $ids)->delete();
    }
    public function containsUuid(User $user, ?string $uuid): bool
    {
        $documentId = $uuid ? Document::where('uuid', $uuid)->value('id') : null;
        return (bool) ($documentId && UserLibrary::where('user_id', $user->id)->where('document_id', $documentId)->exists());
    }
}
