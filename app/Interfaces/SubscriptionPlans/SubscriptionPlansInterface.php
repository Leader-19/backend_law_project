<?php

namespace App\Interfaces\SubscriptionPlans;

use App\Models\SubscriptionPlan;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface SubscriptionPlansInterface
{
    public function plans(): Collection;
    public function categories(): Collection;
    public function subscriptions(?string $status): LengthAwarePaginator;
    public function activeStats(): array;
    public function create(array $data, array $categoryIds): SubscriptionPlan;
    public function update(SubscriptionPlan $plan, array $data, ?array $categoryIds): SubscriptionPlan;
    public function delete(SubscriptionPlan $plan): void;
    public function categoriesForPlan(SubscriptionPlan $plan, int $perPage, string $search): array;
    public function syncCategories(SubscriptionPlan $plan, array $categoryIds): void;
}
