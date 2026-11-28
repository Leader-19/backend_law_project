<?php

namespace App\Services\ActivityLogs;

use App\Interfaces\ActivityLogs\ActivityLogsInterface;
use App\Models\ActivityLog;
use Illuminate\Database\Eloquent\Model;

class ActivityLogsService
{
    public function __construct(private readonly ActivityLogsInterface $repository) {}
    public function paginate(array $filters) { return $this->repository->paginate($filters); }
    public function delete(ActivityLog $log): void { $this->repository->delete($log); }
    public function deleteMany(array $ids): void { $this->repository->deleteMany($ids); }
    public function clear(): void { $this->repository->clear(); }
    public function record(string $action, string $description, ?Model $subject = null, ?array $newData = null): void { $this->repository->record($action, $description, $subject, $newData); }
    public function recordIssue(array $data): void { $this->repository->recordIssue($data); }
    public function checkDatabaseHealth(): array { return $this->repository->checkDatabaseHealth(); }
}
