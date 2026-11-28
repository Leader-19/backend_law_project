<?php

namespace App\Services\SubscriptionPlans;

use App\Interfaces\SubscriptionPlans\ApiSubscriptionPlansInterface;
use App\Models\SubscriptionPlan;

class ApiSubscriptionPlansService
{
    private const SYMBOLS = ['USD' => '$', 'KHR' => '៛', 'THB' => '฿'];

    public function __construct(private readonly ApiSubscriptionPlansInterface $repository) {}

    public function list(): array
    {
        return $this->repository->activePlans()->map(fn (SubscriptionPlan $plan) => $this->formatListPlan($plan))->all();
    }

    public function show(string $id): array
    {
        $plan = $this->repository->findActive($id);
        $symbol = self::SYMBOLS[$plan->currency] ?? $plan->currency;

        return array_merge($plan->toArray(), [
            'currency_symbol' => $symbol,
            'formatted_price' => $this->formatPrice($plan->price, $plan->currency, $symbol),
        ]);
    }

    private function formatListPlan(SubscriptionPlan $plan): array
    {
        $symbol = self::SYMBOLS[$plan->currency] ?? $plan->currency;
        $yearlyCents = $plan->yearly_price_cents ?? (int) round(((float) $plan->price) * 1200);

        return array_merge($plan->toArray(), [
            'currency_symbol' => $symbol,
            'formatted_price' => $this->formatPrice($plan->price, $plan->currency, $symbol),
            'formatted_yearly_price' => $this->formatPrice($yearlyCents / 100, $plan->currency, $symbol),
        ]);
    }

    private function formatPrice(float|int|string $price, string $currency, string $symbol): string
    {
        return $currency === 'KHR'
            ? number_format((float) $price).' '.$symbol
            : $symbol.number_format((float) $price, 2);
    }
}
