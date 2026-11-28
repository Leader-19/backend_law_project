<?php

namespace App\Http\Controllers;

use App\Http\Requests\SubscriptionPlans\SaveSubscriptionPlanRequest;
use App\Http\Requests\SubscriptionPlans\SubscriptionPlanCategoryIndexRequest;
use App\Http\Requests\SubscriptionPlans\SubscriptionPlanIndexRequest;
use App\Http\Requests\SubscriptionPlans\SyncSubscriptionPlanCategoriesRequest;
use App\Models\SubscriptionPlan;
use App\Services\SubscriptionPlans\SubscriptionPlansService;
use Inertia\Inertia;

class SubscriptionPlanWebController extends Controller
{
    public function __construct(private readonly SubscriptionPlansService $plans) {}

    public function index(SubscriptionPlanIndexRequest $request)
    {
        $data = $this->plans->indexData($request->validated('status'));
        return Inertia::render('SubscriptionPlans/Index', [
            ...$data,
            'currencies' => [
                ['code' => 'USD', 'symbol' => '$', 'name' => 'USD ($)'],
                ['code' => 'KHR', 'symbol' => '៛', 'name' => 'KHR (៛)'],
                ['code' => 'THB', 'symbol' => '฿', 'name' => 'THB (฿)'],
            ],
        ]);
    }

    public function store(SaveSubscriptionPlanRequest $request)
    {
        $this->plans->create($request->validated());

        return redirect()->back()->with('success', 'Subscription plan created successfully.');
    }

    public function update(SaveSubscriptionPlanRequest $request, SubscriptionPlan $subscriptionPlan)
    {
        $this->plans->update($subscriptionPlan, $request->validated());

        return redirect()->back()->with('success', 'Subscription plan updated successfully.');
    }

    public function destroy(SubscriptionPlan $subscriptionPlan)
    {
        $this->plans->delete($subscriptionPlan);

        return redirect()->back()->with('success', 'Subscription plan deleted successfully.');
    }

    public function categories(SubscriptionPlanCategoryIndexRequest $request, SubscriptionPlan $subscriptionPlan)
    {
        $perPage = (int) $request->validated('per_page', 15);
        $search = trim((string) $request->validated('search', ''));
        $data = $this->plans->categories($subscriptionPlan, $perPage, $search);
        $paginated = $data['categories'];

        return Inertia::render('SubscriptionPlans/Categories', [
            'plan' => $data['plan'],
            'categories' => $paginated->items(),
            'all_category_ids' => $data['all_category_ids'],
            'pagination' => [
                'current_page' => $paginated->currentPage(),
                'last_page' => $paginated->lastPage(),
                'per_page' => $paginated->perPage(),
                'total' => $paginated->total(),
            ],
            'filters' => ['search' => $search],
        ]);
    }

    public function syncCategories(SyncSubscriptionPlanCategoriesRequest $request, SubscriptionPlan $subscriptionPlan)
    {
        $this->plans->syncCategories($subscriptionPlan, $request->validated('category_ids'));

        return back()->with('success', 'Plan categories updated successfully.');
    }
}
