<?php

namespace App\Http\Controllers;

use App\Http\Requests\ActivityLogs\ActivityLogIndexRequest;
use App\Http\Requests\ActivityLogs\BulkDestroyActivityLogsRequest;
use App\Http\Requests\ActivityLogs\RecordActivityIssueRequest;
use App\Services\ActivityLogs\ActivityLogsService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ActivityLogController extends Controller
{
    public function __construct(private readonly ActivityLogsService $logs) {}

    public function index(ActivityLogIndexRequest $request)
    {
        $filters = $request->validated();
        $action = $filters['action'] ?? null;
        $search = trim((string) ($filters['search'] ?? ''));
        $userId = $filters['user_id'] ?? null;
        $logs = $this->logs->paginate($filters);

        return Inertia::render('ActivityLog/Index', [
            'logs' => $logs->items(),
            'pagination' => [
                'current_page' => $logs->currentPage(),
                'last_page' => $logs->lastPage(),
                'per_page' => $logs->perPage(),
                'total' => $logs->total(),
            ],
            'filters' => [
                'action' => $action,
                'search' => $search,
                'user_id' => $userId,
            ],
        ]);
    }

    public function destroy(ActivityLog $activityLog)
    {
        $this->logs->delete($activityLog);

        return back()->with('success', 'Activity log deleted successfully.');
    }

    public function bulkDestroy(BulkDestroyActivityLogsRequest $request)
    {
        $validated = $request->validated();

        $this->logs->deleteMany($validated['ids']);

        return back()->with('success', count($validated['ids']).' activity log(s) deleted successfully.');
    }

    public function clearAll()
    {
        $this->logs->clear();

        return back()->with('success', 'All activity logs cleared.');
    }

    /**
     * Log a system issue (e.g., database connection failure).
     */
    public function logIssue(RecordActivityIssueRequest $request)
    {
        $this->logs->recordIssue($request->validated());

        return response()->json(['message' => 'System issue logged successfully.'], 201);
    }

    /**
     * Check database connectivity and log issues automatically.
     */
    public function checkDatabaseHealth()
    {
        return response()->json($this->logs->checkDatabaseHealth());
    }
}
