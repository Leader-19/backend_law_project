<?php

namespace App\Interfaces\ActivityLogs;

use App\Models\ActivityLog;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Model;

interface ActivityLogsInterface
{
    public function paginate(array $filters): LengthAwarePaginator;
    public function delete(ActivityLog $log): void;
    public function deleteMany(array $ids): void;
    public function clear(): void;
    public function record(string $action, string $description, ?Model $subject = null, ?array $newData = null): void;
    public function recordIssue(array $data): void;
    public function checkDatabaseHealth(): array;
}
