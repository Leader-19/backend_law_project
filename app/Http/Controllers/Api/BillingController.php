<?php

namespace App\Http\Controllers\Api;

use App\Models\SubscriptionPlan;
use App\Http\Requests\Billing\CheckoutRequest;
use App\Services\StripePaymentService;
use Illuminate\Http\Request;

class BillingController extends Controller
{
    public function checkout(CheckoutRequest $request, StripePaymentService $stripe)
    {
        $data = $request->validated();

        return response()->json(['checkout_url' => $stripe->checkout($request->user(), SubscriptionPlan::findOrFail($data['plan_id']), $data['interval'])]);
    }

    public function portal(Request $request, StripePaymentService $stripe)
    {
        return response()->json(['portal_url' => $stripe->portal($request->user())]);
    }
}
