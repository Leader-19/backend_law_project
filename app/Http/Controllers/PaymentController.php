<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Http\Requests\Payments\UpdatePaymentRequest;
use App\Http\Requests\Payments\PaymentIndexRequest;
use App\Http\Requests\Payments\ReviewPaymentRequest;
use App\Models\UserSubscription;
use App\Services\ReceiptPaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use App\Services\Payments\PaymentsService;
use Inertia\Inertia;
use Inertia\Response;

class PaymentController extends Controller
{
    public function __construct(private readonly PaymentsService $paymentRecords) {}

    public function index(PaymentIndexRequest $request): Response
    {
        $filters = $request->validated();
        return Inertia::render('Payments/Index', [
            'payments' => $this->paymentRecords->paginate($filters),
            'filters' => $filters,
        ]);
    }

    public function approve(Payment $payment, Request $request, ReceiptPaymentService $payments): RedirectResponse
    {
        $payments->approve($payment, $request->user());

        return back()->with('success', 'Payment approved and subscription activated.');
    }

    public function reject(Payment $payment, ReviewPaymentRequest $request, ReceiptPaymentService $payments): RedirectResponse
    {
        $payments->reject($payment, $request->user(), ($request->validated('review_note') ?: null));

        return back()->with('success', 'Payment rejected.');
    }

    /** Compatibility actions for the subscription-plan review table, whose rows are subscriptions rather than payments. */
    public function approveSubscription(UserSubscription $subscription, Request $request, ReceiptPaymentService $payments): RedirectResponse
    {
        $payment = $this->paymentRecords->pendingForSubscription($subscription);
        $payments->approve($payment, $request->user());

        return back()->with('success', 'Payment approved and subscription activated.');
    }

    public function rejectSubscription(UserSubscription $subscription, ReviewPaymentRequest $request, ReceiptPaymentService $payments): RedirectResponse
    {
        $payment = $this->paymentRecords->pendingForSubscription($subscription);
        $payments->reject($payment, $request->user(), ($request->validated('review_note') ?: null));

        return back()->with('success', 'Payment rejected.');
    }

    public function update(Payment $payment, UpdatePaymentRequest $request): RedirectResponse
    {
        $this->paymentRecords->update($payment, $request->validated());

        return back()->with('success', 'Payment updated.');
    }

    public function destroy(Payment $payment): RedirectResponse
    {
        $this->paymentRecords->delete($payment);

        return back()->with('success', 'Payment deleted.');
    }
}
