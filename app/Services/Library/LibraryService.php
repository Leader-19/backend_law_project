<?php

namespace App\Services\Library;

use App\Interfaces\Library\LibraryInterface;
use App\Models\Document;
use App\Models\User;

class LibraryService
{
    public function __construct(private readonly LibraryInterface $repository) {}
    public function indexData(User $user, array $viewableCategoryIds, array $filters): array { return $this->repository->indexData($user, $viewableCategoryIds, $filters); }
    public function findDocumentByUuid(string $uuid): Document { return $this->repository->findDocumentByUuid($uuid); }
    public function add(User $user, Document $document): bool { return $this->repository->add($user, $document); }
    public function remove(User $user, Document $document): int { return $this->repository->remove($user, $document); }
    public function removeByUuids(User $user, array $uuids): int { return $this->repository->removeByUuids($user, $uuids); }
    public function containsUuid(User $user, ?string $uuid): bool { return $this->repository->containsUuid($user, $uuid); }
}
