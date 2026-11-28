<?php

namespace App\Services\SubscriptionPlans;

use App\Interfaces\SubscriptionPlans\SubscriptionPlansInterface;
use App\Models\SubscriptionPlan;
use Illuminate\Support\Facades\DB;

class SubscriptionPlansService
{
    public function __construct(private readonly SubscriptionPlansInterface $repository) {}
    public function indexData(?string $status): array { return ['plans' => $this->repository->plans(), 'categories' => $this->repository->categories(), 'subscriptions' => $this->repository->subscriptions($status), 'subscriptionStats' => $this->repository->activeStats()]; }
    public function create(array $data): SubscriptionPlan { $ids = $data['category_ids'] ?? []; unset($data['category_ids']); return DB::transaction(fn () => $this->repository->create($data, $ids)); }
    public function update(SubscriptionPlan $plan, array $data): SubscriptionPlan { $ids = $data['category_ids'] ?? null; unset($data['category_ids']); return DB::transaction(fn () => $this->repository->update($plan, $data, $ids)); }
    public function delete(SubscriptionPlan $plan): void { $this->repository->delete($plan); }
    public function categories(SubscriptionPlan $plan, int $perPage, string $search): array { return $this->repository->categoriesForPlan($plan, $perPage, $search); }
    public function syncCategories(SubscriptionPlan $plan, array $ids): void { DB::transaction(fn () => $this->repository->syncCategories($plan, $ids)); }
}
