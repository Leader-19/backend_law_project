<?php

namespace App\Services\Payments;

use App\Interfaces\Payments\StripeWebhookInterface;
use App\Services\SubscriptionService;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Stripe\Event;
use Stripe\StripeClient;

class StripeWebhookService
{
    public function __construct(private readonly StripeWebhookInterface $repository, private readonly SubscriptionService $subscriptions) {}

    public function handle(Event $event): bool
    {
        try {
            $record = $this->repository->recordEvent($event->id, $event->type);
        } catch (QueryException) {
            return false;
        }
        DB::transaction(function () use ($event, $record) {
            $object = $event->data->object;
            if (in_array($event->type, ['checkout.session.completed', 'customer.subscription.created', 'customer.subscription.updated'], true)) {
                $stripeId = $event->type === 'checkout.session.completed' ? $object->subscription : $object->id;
                $subscription = $event->type === 'checkout.session.completed'
                    ? (new StripeClient(config('services.stripe.secret')))->subscriptions->retrieve($stripeId)
                    : $object;
                $metadata = $subscription->metadata;
                $user = $this->repository->user($metadata->user_id ?? null);
                $plan = $this->repository->plan($metadata->plan_id ?? null);
                if ($user && $plan && in_array($subscription->status, ['active', 'trialing'], true)) {
                    $this->subscriptions->activateStripeSubscription($user, $plan, $subscription->id, $subscription->customer, $metadata->interval ?? 'monthly', Carbon::createFromTimestamp($subscription->current_period_end));
                }
            }
            if ($event->type === 'customer.subscription.deleted') {
                $this->repository->updateSubscription($object->id, ['status' => 'expired', 'ends_at' => now()]);
            }
            if (in_array($event->type, ['invoice.paid', 'invoice.payment_failed'], true) && ! empty($object->subscription)) {
                $subscription = $this->repository->subscription($object->subscription);
                if ($subscription) {
                    $this->repository->updateOrCreatePayment($object->id, [
                        'user_id' => $subscription->user_id,
                        'user_subscription_id' => $subscription->id,
                        'subscription_plan_id' => $subscription->subscription_plan_id,
                        'provider' => 'stripe',
                        'provider_payment_id' => $object->payment_intent ?? null,
                        'amount_cents' => $object->amount_paid ?? 0,
                        'currency' => strtoupper($object->currency),
                        'status' => $event->type === 'invoice.paid' ? 'paid' : 'failed',
                        'paid_at' => $event->type === 'invoice.paid' ? now() : null,
                        'payload' => $object->toArray(),
                    ]);
                }
            }
            $this->repository->markProcessed($record);
        });
        return true;
    }
}
