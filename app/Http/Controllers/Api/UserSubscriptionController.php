<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\SubscriptionRequest;
use App\Services\SubscriptionPlans\UserSubscriptionsService;
use Illuminate\Http\Request;

class UserSubscriptionController extends Controller
{
    public function __construct(private readonly UserSubscriptionsService $subscriptions) {}

    public function index(Request $request)
    {
        $subscriptions = $this->subscriptions->listFor($request->user());

        return response()->json([
            'status' => 'success',
            'subscriptions' => $subscriptions,
        ]);
    }

    public function store(SubscriptionRequest $request)
    {
        $result = $this->subscriptions->choosePlan($request->user(), $request->validated('subscription_plan_id'));
        if (! $result['available']) {
            return response()->json(['message' => 'This plan is not available.'], 422);
        }

        if ($result['pending']) {
            return response()->json([
                'status' => 'pending',
                'message' => 'Your paid plan selection is pending payment confirmation.',
                'subscription' => $result['subscription'],
            ], 202);
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Subscription activated successfully.',
            'subscription' => $result['subscription'],
        ], 201);
    }

    public function cancel(Request $request)
    {
        $this->subscriptions->cancelLatestActive($request->user());

        return response()->json([
            'status' => 'success',
            'message' => 'Subscription cancelled successfully.',
        ]);
    }
}
