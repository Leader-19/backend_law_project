<?php

namespace App\Services\Health;

use App\Interfaces\Health\HealthChecksInterface;

class HealthCheckService
{
    public function __construct(private readonly HealthChecksInterface $repository) {}

    public function report(): array
    {
        $checks = $this->repository->run();
        $healthy = collect($checks)->every(fn (array $check) => $check['status'] === 'ok');
        return [
            'status' => $healthy ? 'healthy' : 'degraded',
            'http_status' => $healthy ? 200 : 503,
            'timestamp' => now()->toIso8601String(),
            'php' => PHP_VERSION,
            'laravel' => app()->version(),
            'checks' => $checks,
        ];
    }
}
