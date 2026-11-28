<?php

namespace App\Repositories\ActivityLogs;

use App\Interfaces\ActivityLogs\ActivityLogsInterface;
use App\Models\ActivityLog;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class ActivityLogsRepository implements ActivityLogsInterface
{
    public function paginate(array $filters): LengthAwarePaginator
    {
        return ActivityLog::with('causer')
            ->when($filters['action'] ?? null, fn ($q, $action) => $q->where('action', $action))
            ->when(($filters['search'] ?? '') !== '', function ($query) use ($filters) {
                $search = $filters['search'];
                $query->where(function ($q) use ($search) {
                    $q->where('description', 'like', "%{$search}%")
                        ->orWhere('ip_address', 'like', "%{$search}%")
                        ->orWhereHas('causer', fn ($causer) => $causer
                            ->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%"));
                });
            })
            ->when($filters['user_id'] ?? null, fn ($q, $userId) => $q->where('causer_id', $userId))
            ->latest()->paginate($filters['per_page'] ?? 25)->withQueryString();
    }
    public function delete(ActivityLog $log): void { $log->delete(); }
    public function deleteMany(array $ids): void { ActivityLog::whereIn('id', $ids)->delete(); }
    public function clear(): void { ActivityLog::truncate(); }
    public function record(string $action, string $description, ?Model $subject = null, ?array $newData = null): void
    {
        ActivityLog::record($action, $description, $subject, $newData);
    }

    public function recordIssue(array $data): void
    {
        $log = ActivityLog::record('issue', $data['description'], null, $data['details'] ?? null);
        $log->update(['severity' => $data['severity']]);
    }

    public function checkDatabaseHealth(): array
    {
        $issues = [];
        try {
            DB::connection()->getPdo();
        } catch (\Exception $exception) {
            $issues[] = ['severity' => 'critical', 'description' => 'Database connection failed: '.$exception->getMessage(),
                'details' => ['error' => $exception->getMessage(), 'driver' => config('database.default'), 'host' => config('database.connections.'.config('database.default').'.host')]];
        }

        if ($issues === []) {
            try {
                DB::select('SELECT 1');
            } catch (\Exception $exception) {
                $issues[] = ['severity' => 'critical', 'description' => 'Database query execution failed: '.$exception->getMessage(),
                    'details' => ['error' => $exception->getMessage(), 'query_test' => 'SELECT 1']];
            }
        }

        if ($issues === []) {
            $start = microtime(true);
            try {
                DB::select('SELECT 1');
                $responseTime = round((microtime(true) - $start) * 1000, 2);
                if ($responseTime > 1000) {
                    $issues[] = ['severity' => 'warning', 'description' => "Database response time is slow: {$responseTime}ms",
                        'details' => ['response_time_ms' => $responseTime, 'threshold_ms' => 1000]];
                }
            } catch (\Exception) {
                // The connectivity query above already captured database query failures.
            }
        }

        if ($issues === []) {
            try {
                $tableCount = count(DB::select('SHOW TABLES'));
                if ($tableCount > 200) {
                    $issues[] = ['severity' => 'warning', 'description' => "High number of tables detected: {$tableCount}", 'details' => ['table_count' => $tableCount]];
                }
            } catch (\Exception) {
                // SHOW TABLES is not supported by every database driver.
            }
        }

        foreach ($issues as $issue) {
            $log = ActivityLog::record('issue', $issue['description'], null, $issue['details']);
            $log->update(['severity' => $issue['severity']]);
        }

        if ($issues === []) {
            $log = ActivityLog::record('health_check', 'Database health check passed. All systems operational.', null, [
                'driver' => config('database.default'), 'status' => 'healthy', 'checked_at' => now()->toIso8601String(),
            ]);
            $log->update(['severity' => 'info']);
        }

        return ['status' => $issues === [] ? 'healthy' : 'issues_found', 'issues' => $issues, 'checked_at' => now()->toIso8601String()];
    }
}
