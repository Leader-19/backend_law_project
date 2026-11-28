<?php

namespace App\Services\SubscriptionPlans;

use App\Interfaces\SubscriptionPlans\UserSubscriptionsInterface;
use App\Models\User;
use App\Models\UserSubscription;
use App\Models\SubscriptionPlan;
use App\Services\SubscriptionService;

class UserSubscriptionsService
{
    public function __construct(
        private readonly UserSubscriptionsInterface $repository,
        private readonly SubscriptionService $subscriptions,
    ) {}

    public function listFor(User $user)
    {
        $this->subscriptions->expireEndedSubscriptions();
        return $this->repository->listFor($user);
    }

    /** @return array{available: bool, pending: bool, subscription: ?UserSubscription} */
    public function choosePlan(User $user, int $planId): array
    {
        $plan = $this->repository->findPlan($planId);
        if (! $plan->is_active) return ['available' => false, 'pending' => false, 'subscription' => null];

        $pending = (float) $plan->price > 0;
        $subscription = $pending
            ? $this->repository->createPending($user, $plan)
            : $this->repository->activate($user, $plan);

        return ['available' => true, 'pending' => $pending, 'subscription' => $subscription];
    }

    public function cancelLatestActive(User $user): void
    {
        $this->repository->cancel($this->repository->latestActive($user));
    }

    public function findPlan(int $id): SubscriptionPlan
    {
        return $this->repository->findPlan($id);
    }
}
