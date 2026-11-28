<?php

namespace App\Repositories\Payments;

use App\Interfaces\Payments\StripeWebhookInterface;
use App\Models\Payment;
use App\Models\PaymentWebhookEvent;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Models\UserSubscription;

class StripeWebhookRepository implements StripeWebhookInterface
{
    public function recordEvent(string $eventId, string $eventType): PaymentWebhookEvent { return PaymentWebhookEvent::create(['provider' => 'stripe', 'event_id' => $eventId, 'event_type' => $eventType]); }
    public function user(int|string|null $id): ?User { return $id ? User::find($id) : null; }
    public function plan(int|string|null $id): ?SubscriptionPlan { return $id ? SubscriptionPlan::find($id) : null; }
    public function updateSubscription(string $providerId, array $data): int { return UserSubscription::where('provider_subscription_id', $providerId)->update($data); }
    public function subscription(string $providerId): ?UserSubscription { return UserSubscription::where('provider_subscription_id', $providerId)->first(); }
    public function updateOrCreatePayment(string $invoiceId, array $data): void { Payment::updateOrCreate(['provider_invoice_id' => $invoiceId], $data); }
    public function markProcessed(PaymentWebhookEvent $record): void { $record->update(['processed_at' => now()]); }
}
