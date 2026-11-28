<?php

namespace App\Services\ReadingHistory;

use App\Interfaces\ReadingHistory\ReadingHistoryInterface;
use App\Models\Document;
use App\Models\ReadingHistory;
use App\Models\User;

class ReadingHistoryService
{
    public function __construct(private readonly ReadingHistoryInterface $repository) {}
    public function paginateForUser(User $user, array $viewableCategoryIds, bool $api = false) { return $this->repository->paginateForUser($user, $viewableCategoryIds, $api); }
    public function updateProgress(User $user, Document $document, int $lastPage, int $totalPages): ReadingHistory
    {
        $progress = round(($lastPage / $totalPages) * 100, 2);
        return $this->repository->updateProgress($user, $document, $lastPage, $totalPages, $progress);
    }
    public function progressFor(User $user, Document $document): ?ReadingHistory { return $this->repository->progressFor($user, $document); }
}
