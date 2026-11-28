<?php

namespace App\Interfaces\Library;

use App\Models\Document;
use App\Models\User;

interface LibraryInterface
{
    public function indexData(User $user, array $viewableCategoryIds, array $filters): array;
    public function findDocumentByUuid(string $uuid): Document;
    public function add(User $user, Document $document): bool;
    public function remove(User $user, Document $document): int;
    public function removeByUuids(User $user, array $uuids): int;
    public function containsUuid(User $user, ?string $uuid): bool;
}
