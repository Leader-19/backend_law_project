<?php

namespace App\Interfaces\ReadingHistory;

use App\Models\Document;
use App\Models\ReadingHistory;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface ReadingHistoryInterface
{
    public function paginateForUser(User $user, array $viewableCategoryIds, bool $api): LengthAwarePaginator;
    public function updateProgress(User $user, Document $document, int $lastPage, int $totalPages, float $progress): ReadingHistory;
    public function progressFor(User $user, Document $document): ?ReadingHistory;
}
