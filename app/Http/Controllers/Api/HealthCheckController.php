<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Health\HealthCheckService;

class HealthCheckController extends Controller
{
    /**
     * GET /api/health
     *
     * Returns the status of all critical services.
     * Use this endpoint for uptime monitoring, load balancer checks,
     * and post-deploy verification.
     */
    public function __invoke(HealthCheckService $health)
    {
        $report = $health->report();
        $status = $report['http_status'];
        unset($report['http_status']);
        return response()->json($report, $status);
    }
}
