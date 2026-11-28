<?php

namespace App\Repositories\Billing;

use App\Interfaces\Billing\BillingInterface;
use App\Models\SubscriptionPlan;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class BillingRepository implements BillingInterface
{
    public function activePlans(): Collection { return SubscriptionPlan::where('is_active', true)->orderBy('monthly_price_cents')->get(); }
    public function findPlan(int|string $id): SubscriptionPlan { return SubscriptionPlan::findOrFail($id); }
    public function findActivePlan(int|string $id): SubscriptionPlan { return SubscriptionPlan::where('is_active', true)->findOrFail($id); }
    public function paymentsFor(User $user): LengthAwarePaginator { return $user->payments()->with('plan:id,name')->latest()->paginate(10); }
}
