<?php

namespace App\Repositories\SubscriptionPlans;

use App\Interfaces\SubscriptionPlans\UserSubscriptionsInterface;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Models\UserSubscription;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class UserSubscriptionsRepository implements UserSubscriptionsInterface
{
    private const PLAN_FIELDS = 'plan:id,name,slug,description,price,currency,duration_days,features';

    public function listFor(User $user): Collection
    {
        return UserSubscription::where('user_id', $user->id)->with(self::PLAN_FIELDS)->orderByDesc('created_at')
            ->get(['id', 'subscription_plan_id', 'status', 'starts_at', 'ends_at', 'cancelled_at', 'created_at']);
    }

    public function findPlan(int $id): SubscriptionPlan { return SubscriptionPlan::findOrFail($id); }

    public function createPending(User $user, SubscriptionPlan $plan): UserSubscription
    {
        return UserSubscription::firstOrCreate(
            ['user_id' => $user->id, 'subscription_plan_id' => $plan->id, 'status' => 'pending'],
            ['starts_at' => null, 'ends_at' => null],
        )->load(self::PLAN_FIELDS);
    }

    public function activate(User $user, SubscriptionPlan $plan): UserSubscription
    {
        return DB::transaction(fn () => UserSubscription::create([
            'user_id' => $user->id,
            'subscription_plan_id' => $plan->id,
            'status' => 'active',
            'starts_at' => now(),
            'ends_at' => $plan->duration_days ? now()->addDays($plan->duration_days) : null,
        ]))->load(self::PLAN_FIELDS);
    }

    public function latestActive(User $user): UserSubscription
    {
        return UserSubscription::where('user_id', $user->id)->where('status', 'active')->latest()->firstOrFail();
    }

    public function cancel(UserSubscription $subscription): void
    {
        $subscription->update(['status' => 'cancelled', 'cancelled_at' => now()]);
    }
}
