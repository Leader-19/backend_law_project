<?php

namespace App\Repositories\Documents;

use App\Interfaces\Documents\ApiDocumentsInterface;
use App\Models\Category;
use App\Models\User;
use App\Models\SubscriptionPlan;
use Illuminate\Support\Collection;

class ApiDocumentsRepository implements ApiDocumentsInterface
{
    public function activePlan(User $user): ?SubscriptionPlan
    {
        return $user->activeSubscription()->with('plan')->first()?->plan;
    }

    public function publicCategoryIds(): array
    {
        return Category::where('access_type', 'public')->pluck('id')->all();
    }

    public function categoriesWithDocuments(?array $viewableIds, bool $isAdmin, int $limit): Collection
    {
        return Category::with(['documents' => fn ($query) => $query
            ->select('id', 'uuid', 'doc_name', 'doc_title', 'description', 'doc_upload', 'image', 'category_id', 'created_at')
            ->latest()->limit($limit)])
            ->withCount('documents')
            ->when(! $isAdmin, fn ($query) => $query->whereIn('id', $viewableIds ?? []))
            ->orderBy('title')
            ->get(['id', 'title', 'description', 'parent_id', 'access_type']);
    }
}
