<?php

namespace App\Services\Dashboard;

use App\Interfaces\Dashboard\DashboardInterface;
use App\Models\User;
use App\Services\DocumentLimitService;
use App\Services\SubscriptionService;

class DashboardService
{
    public function __construct(
        private readonly DashboardInterface $repository,
        private readonly SubscriptionService $subscriptions,
        private readonly DocumentLimitService $limits,
    ) {}

    public function data(User $user, string $activitySearch, int $activityLimit): array
    {
        $isAdmin = $user->hasRole('Admin');
        if (! $isAdmin) { $this->subscriptions->ensureFreeSubscription($user); }
        $data = $this->repository->data($user, $isAdmin, $activitySearch, $activityLimit);
        $subscription = $isAdmin ? null : $this->repository->activeSubscription($user);
        $data['activity_search'] = $activitySearch;
        $data['subscription'] = $subscription ? [
            'id' => $subscription->id,
            'status' => $subscription->status,
            'starts_at' => $subscription->starts_at?->format('Y-m-d'),
            'ends_at' => $subscription->ends_at?->format('Y-m-d'),
            'plan' => $subscription->plan ? [
                'id' => $subscription->plan->id,
                'name' => $subscription->plan->name,
                'slug' => $subscription->plan->slug,
                'price' => $subscription->plan->price,
                'currency' => $subscription->plan->currency,
                'max_categories' => $subscription->plan->max_categories,
                'max_documents' => $subscription->plan->max_documents,
                'max_text_contents' => $subscription->plan->max_text_contents,
                'max_storage_mb' => $subscription->plan->max_storage_mb,
            ] : null,
        ] : null;
        $data['document_usage'] = $isAdmin ? null : $this->limits->usage($user);
        return $data;
    }

    public function apiData(?User $user): array
    {
        $data = $this->repository->apiData($user);
        $subscription = null;
        $usage = null;
        if ($user && ! $user->hasRole('Admin')) {
            $subscription = $this->subscriptions->currentSubscriptionFor($user);
            $usage = $this->limits->usage($user);
        }
        return $data + ['subscription' => $subscription?->loadMissing('plan'), 'document_usage' => $usage];
    }
}
