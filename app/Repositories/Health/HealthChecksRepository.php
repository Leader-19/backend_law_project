<?php

namespace App\Repositories\Health;

use App\Interfaces\Health\HealthChecksInterface;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Storage;

class HealthChecksRepository implements HealthChecksInterface
{
    public function run(): array
    {
        $checks = [];
        $this->checkDatabase($checks);
        $this->checkCache($checks);
        $this->checkStorage($checks);
        $this->checkQueue($checks);
        $this->checkPermissionsTable($checks);
        return $checks;
    }

    private function checkDatabase(array &$checks): void
    {
        try {
            $start = microtime(true);
            DB::select('SELECT 1');
            $checks['database'] = ['status' => 'ok', 'latency_ms' => round((microtime(true) - $start) * 1000, 2), 'connection' => config('database.default')];
        } catch (\Throwable $e) {
            $checks['database'] = ['status' => 'error', 'message' => $e->getMessage()];
        }
    }

    private function checkCache(array &$checks): void
    {
        try {
            $start = microtime(true);
            $key = '_health_check_'.now()->timestamp;
            Cache::put($key, true, 10);
            $value = Cache::get($key);
            Cache::forget($key);
            $checks['cache'] = ['status' => $value === true ? 'ok' : 'error', 'latency_ms' => round((microtime(true) - $start) * 1000, 2), 'driver' => config('cache.default')];
            if ($value !== true) $checks['cache']['message'] = 'Cache value mismatch';
        } catch (\Throwable $e) {
            $checks['cache'] = ['status' => 'error', 'message' => $e->getMessage()];
        }
    }

    private function checkStorage(array &$checks): void
    {
        try {
            $start = microtime(true);
            $file = '_health_check_'.now()->timestamp.'.txt';
            Storage::disk('public')->put($file, 'ok');
            $exists = Storage::disk('public')->exists($file);
            Storage::disk('public')->delete($file);
            $checks['storage'] = ['status' => $exists ? 'ok' : 'error', 'latency_ms' => round((microtime(true) - $start) * 1000, 2), 'disk' => 'public'];
            if (! $exists) $checks['storage']['message'] = 'File write/read failed';
        } catch (\Throwable $e) {
            $checks['storage'] = ['status' => 'error', 'message' => $e->getMessage()];
        }
    }

    private function checkQueue(array &$checks): void
    {
        if (config('queue.default') !== 'redis') return;
        try {
            $start = microtime(true);
            Redis::connection('default')->ping();
            $checks['queue'] = ['status' => 'ok', 'latency_ms' => round((microtime(true) - $start) * 1000, 2), 'driver' => 'redis'];
        } catch (\Throwable $e) {
            $checks['queue'] = ['status' => 'error', 'message' => $e->getMessage()];
        }
    }

    private function checkPermissionsTable(array &$checks): void
    {
        try {
            DB::select('SELECT COUNT(*) AS cnt FROM permissions');
            $checks['permissions_table'] = ['status' => 'ok'];
        } catch (\Throwable $e) {
            $checks['permissions_table'] = ['status' => 'error', 'message' => $e->getMessage()];
        }
    }
}
