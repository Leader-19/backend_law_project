<?php

namespace App\Services\Billing;

use App\Interfaces\Billing\BillingInterface;
use App\Models\User;
use App\Services\DocumentLimitService;
use App\Services\SubscriptionService;

class BillingService
{
    public function __construct(
        private readonly BillingInterface $repository,
        private readonly SubscriptionService $subscriptions,
        private readonly DocumentLimitService $limits,
    ) {}
    public function pricingData(User $user): array { return ['plans' => $this->repository->activePlans(), 'current_plan' => $this->subscriptions->currentPlanFor($user)->slug]; }
    public function subscriptionData(User $user): array { return ['subscription' => $this->subscriptions->currentSubscriptionFor($user), 'usage' => $this->limits->usage($user), 'payments' => $this->repository->paymentsFor($user)]; }
    public function findPlan(int|string $id) { return $this->repository->findPlan($id); }
    public function findActivePlan(int|string $id) { return $this->repository->findActivePlan($id); }
}
