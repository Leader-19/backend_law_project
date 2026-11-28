<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\SubscriptionPlans\ApiSubscriptionPlansService;

class SubscriptionPlanController extends Controller
{
    public function __construct(private readonly ApiSubscriptionPlansService $plans) {}

    public function index()
    {
        $plans = $this->plans->list();

        // Return result after query success
        return response()->json([
            'status' => 'success',
            'plans' => $plans,
        ]);
    }

    // Show details functions

    public function show(string $id)
    {
        // Enum variable
        $data = $this->plans->show($id);

        return response()->json([
            'status' => 'success',
            'plan' => $data,
        ]);
    }
}
