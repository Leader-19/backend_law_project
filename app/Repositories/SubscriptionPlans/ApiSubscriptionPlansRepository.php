<?php

namespace App\Repositories\SubscriptionPlans;

use App\Interfaces\SubscriptionPlans\ApiSubscriptionPlansInterface;
use App\Models\SubscriptionPlan;
use Illuminate\Support\Collection;

class ApiSubscriptionPlansRepository implements ApiSubscriptionPlansInterface
{
    public function activePlans(): Collection
    {
        return SubscriptionPlan::query()->where('is_active', true)->orderBy('price')->get([
            'id', 'name', 'slug', 'description', 'price', 'monthly_price_cents', 'yearly_price_cents',
            'currency', 'duration_days', 'features', 'max_categories', 'max_documents',
            'max_text_contents', 'max_storage_mb',
        ]);
    }

    public function findActive(string $id): SubscriptionPlan
    {
        return SubscriptionPlan::query()->where('is_active', true)->findOrFail($id);
    }
}
