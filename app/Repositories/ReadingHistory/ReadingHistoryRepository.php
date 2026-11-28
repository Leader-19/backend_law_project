<?php

namespace App\Repositories\ReadingHistory;

use App\Interfaces\ReadingHistory\ReadingHistoryInterface;
use App\Models\Document;
use App\Models\ReadingHistory;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ReadingHistoryRepository implements ReadingHistoryInterface
{
    public function paginateForUser(User $user, array $viewableCategoryIds, bool $api): LengthAwarePaginator
    {
        return $user->readingHistory()->whereHas('document.category', fn ($q) => $q->whereIn('categories.id', $viewableCategoryIds))
            ->with($api ? 'document.category' : ['document:id,doc_name,doc_title,category_id,image', 'document.category:id,title'])
            ->latest('last_opened_at')->paginate(12);
    }
    public function updateProgress(User $user, Document $document, int $lastPage, int $totalPages, float $progress): ReadingHistory
    {
        return ReadingHistory::updateOrCreate(['user_id' => $user->id, 'document_id' => $document->id], ['last_page' => $lastPage, 'total_pages' => $totalPages, 'progress_percent' => $progress, 'last_opened_at' => now()]);
    }
    public function progressFor(User $user, Document $document): ?ReadingHistory
    {
        return ReadingHistory::where('user_id', $user->id)->where('document_id', $document->id)->first();
    }
}
