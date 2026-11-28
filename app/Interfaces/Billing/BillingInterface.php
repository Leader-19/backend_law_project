<?php

namespace App\Interfaces\Billing;

use App\Models\SubscriptionPlan;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface BillingInterface
{
    public function activePlans(): Collection;
    public function findPlan(int|string $id): SubscriptionPlan;
    public function findActivePlan(int|string $id): SubscriptionPlan;
    public function paymentsFor(User $user): LengthAwarePaginator;
}
