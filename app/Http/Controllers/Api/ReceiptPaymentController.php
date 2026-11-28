<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreReceiptPaymentRequest;
use App\Services\Payments\PaymentsService;
use App\Services\SubscriptionPlans\UserSubscriptionsService;
use App\Services\ReceiptPaymentService;
use App\Services\SubscriptionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReceiptPaymentController extends Controller
{
    public function store(StoreReceiptPaymentRequest $request, ReceiptPaymentService $payments, UserSubscriptionsService $subscriptions): JsonResponse
    {
        $data = $request->validated();
        $payment = $payments->submit($request->user(), $subscriptions->findPlan($data['plan_id']), $request->file('receipt'), $data['billing_cycle'], $data['reference'] ?? null);

        return response()->json(['status' => 'pending', 'message' => 'Receipt submitted for review.', 'payment' => $payment->load('plan:id,name')], 202);
    }

    public function history(Request $request, PaymentsService $payments): JsonResponse
    {
        return response()->json(['payments' => $payments->historyFor($request->user())]);
    }

    public function current(Request $request, SubscriptionService $subscriptions): JsonResponse
    {
        return response()->json(['subscription' => $subscriptions->currentSubscriptionFor($request->user())]);
    }
}
