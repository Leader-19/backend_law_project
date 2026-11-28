<?php

namespace App\Interfaces\Payments;

use App\Models\PaymentWebhookEvent;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Models\UserSubscription;

interface StripeWebhookInterface
{
    public function recordEvent(string $eventId, string $eventType): PaymentWebhookEvent;
    public function user(int|string|null $id): ?User;
    public function plan(int|string|null $id): ?SubscriptionPlan;
    public function updateSubscription(string $providerId, array $data): int;
    public function subscription(string $providerId): ?UserSubscription;
    public function updateOrCreatePayment(string $invoiceId, array $data): void;
    public function markProcessed(PaymentWebhookEvent $record): void;
}
