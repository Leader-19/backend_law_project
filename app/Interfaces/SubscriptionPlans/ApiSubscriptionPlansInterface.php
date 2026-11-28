<?php

namespace App\Interfaces\SubscriptionPlans;

use Illuminate\Support\Collection;
use App\Models\SubscriptionPlan;

interface ApiSubscriptionPlansInterface
{
    public function activePlans(): Collection;
    public function findActive(string $id): SubscriptionPlan;
}
