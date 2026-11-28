<?php

namespace App\Http\Controllers;

use App\Http\Requests\Api\StoreReceiptPaymentRequest;
use App\Http\Requests\Billing\CheckoutRequest;
use App\Http\Requests\Billing\ReceiptPlanRequest;
use App\Services\ReceiptPaymentService;
use App\Services\StripePaymentService;
use App\Services\Billing\BillingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class BillingController extends Controller
{
    public function __construct(private readonly BillingService $billing) {}

    public function pricing(Request $request): Response
    {
        return Inertia::render('Billing/Pricing', [
            ...$this->billing->pricingData($request->user()),
        ]);
    }

    public function subscription(Request $request): Response
    {
        return Inertia::render('Billing/Subscription', [
            ...$this->billing->subscriptionData($request->user()),
        ]);
    }

    public function checkout(CheckoutRequest $request, StripePaymentService $stripe): RedirectResponse
    {
        $data = $request->validated();
        $plan = $this->billing->findPlan($data['plan_id']);

        return redirect()->away($stripe->checkout($request->user(), $plan, $data['interval']));
    }

    public function receipt(ReceiptPlanRequest $request): Response
    {
        $plan = $this->billing->findActivePlan($request->validated('plan_id'));

        return Inertia::render('Billing/ReceiptPayment', [
            'plan' => $plan,
            'qr_code_url' => config('services.payments.qr_code_url'),
        ]);
    }

    public function storeReceipt(StoreReceiptPaymentRequest $request, ReceiptPaymentService $payments): RedirectResponse
    {
        $data = $request->validated();
        $payments->submit($request->user(), $this->billing->findPlan($data['plan_id']), $request->file('receipt'), $data['reference'] ?? null);

        return redirect()->route('billing.subscription')->with('success', 'Receipt sent for approval.');
    }

    public function portal(Request $request, StripePaymentService $stripe): RedirectResponse
    {
        return redirect()->away($stripe->portal($request->user()));
    }
}
