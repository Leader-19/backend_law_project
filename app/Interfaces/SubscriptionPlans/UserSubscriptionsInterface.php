<?php

namespace App\Interfaces\SubscriptionPlans;

use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Models\UserSubscription;
use Illuminate\Support\Collection;

interface UserSubscriptionsInterface
{
    public function listFor(User $user): Collection;
    public function findPlan(int $id): SubscriptionPlan;
    public function createPending(User $user, SubscriptionPlan $plan): UserSubscription;
    public function activate(User $user, SubscriptionPlan $plan): UserSubscription;
    public function latestActive(User $user): UserSubscription;
    public function cancel(UserSubscription $subscription): void;
}
