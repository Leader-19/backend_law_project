<?php

namespace App\Interfaces\Documents;

use Illuminate\Support\Collection;
use App\Models\User;
use App\Models\SubscriptionPlan;

interface ApiDocumentsInterface
{
    public function publicCategoryIds(): array;
    public function categoriesWithDocuments(?array $viewableIds, bool $isAdmin, int $limit): Collection;
    public function activePlan(User $user): ?SubscriptionPlan;
}
