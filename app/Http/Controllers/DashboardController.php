<?php

namespace App\Http\Controllers;

use App\Http\Requests\Dashboard\DashboardIndexRequest;
use App\Services\Dashboard\DashboardService;
use Inertia\Inertia;

class DashboardController extends Controller
{
    public function __construct(private readonly DashboardService $dashboard) {}

    public function index(DashboardIndexRequest $request)
    {
        $user = $request->user();
        $activitySearch = trim((string) $request->validated('activity_search', ''));
        $activityLimit = $request->validated('activity_limit', 5);
        return Inertia::render('Dashboard', $this->dashboard->data($user, $activitySearch, $activityLimit));
    }
}
