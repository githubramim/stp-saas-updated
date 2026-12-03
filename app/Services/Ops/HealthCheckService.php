<?php

namespace App\Services\Ops;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Dependency-free readiness probe used by load balancers, uptime monitors and
 * the launch checklist. Each check is isolated: one broken dependency reports a
 * failed component instead of throwing a 500.
 */
class HealthCheckService
{
    /**
     * @return array{status: string, timestamp: string, checks: array<string, array{status: string, detail: string}>}
     */
    public function check(): array
    {
        $checks = [
            'database' => $this->probe(fn () => $this->checkDatabase()),
            'cache' => $this->probe(fn () => $this->checkCache()),
            'storage' => $this->probe(fn () => $this->checkStorage()),
            'queue' => $this->probe(fn () => $this->checkQueue()),
            'scheduler' => $this->probe(fn () => $this->checkScheduler(), warningOnly: true),
        ];

        $status = 'ok';

        foreach ($checks as $check) {
            if ($check['status'] === 'fail') {
                $status = 'fail';
                break;
            }

            if ($check['status'] === 'warning') {
                $status = 'degraded';
            }
        }

        return [
            'status' => $status,
            'timestamp' => now()->toIso8601String(),
            'checks' => $checks,
        ];
    }

    private function checkDatabase(): string
    {
        DB::select('select 1');

        return 'connected';
    }

    private function checkCache(): string
    {
        $key = 'ops:health:'.str()->random(8);
        Cache::put($key, 'ok', 10);
        $value = Cache::get($key);
        Cache::forget($key);

        return $value === 'ok' ? 'read/write' : 'write failed';
    }

    private function checkStorage(): string
    {
        $disk = Storage::disk(config('filesystems.default', 'local'));
        $path = 'health/'.str()->random(8).'.txt';

        $disk->put($path, 'ok');
        $value = $disk->get($path);
        $disk->delete($path);

        return $value === 'ok' ? 'writable' : 'write failed';
    }

    private function checkQueue(): string
    {
        if (! Schema::hasTable('jobs')) {
            return 'queue table missing';
        }

        $pending = (int) DB::table('jobs')->count();
        $failed = Schema::hasTable('failed_jobs')
            ? (int) DB::table('failed_jobs')->where('failed_at', '>=', now()->subDay())->count()
            : 0;

        // A large backlog is a warning, not an outage.
        return $failed > 0
            ? sprintf('%d pending, %d failed in last 24h', $pending, $failed)
            : sprintf('%d pending', $pending);
    }

    private function checkScheduler(): string
    {
        $key = config('ops.health.heartbeat_key', 'ops:scheduler:heartbeat');
        $last = Cache::get($key);

        if (! $last) {
            return 'no heartbeat yet';
        }

        $ageMinutes = (int) \Illuminate\Support\Carbon::parse($last)->diffInMinutes(now());
        $ttl = max(1, (int) config('ops.health.heartbeat_ttl_minutes', 10));

        return $ageMinutes <= $ttl
            ? 'healthy ('.$ageMinutes.'m ago)'
            : 'stale ('.$ageMinutes.'m ago)';
    }

    /**
     * @return array{status: string, detail: string}
     */
    private function probe(callable $callback, bool $warningOnly = false): array
    {
        try {
            $detail = (string) $callback();

            $status = 'ok';

            if (str_contains($detail, 'failed') || str_contains($detail, 'missing')) {
                $status = $warningOnly ? 'warning' : 'fail';
            }

            if (str_starts_with($detail, 'stale') || str_starts_with($detail, 'no heartbeat')) {
                $status = 'warning';
            }

            return ['status' => $status, 'detail' => $detail];
        } catch (Throwable $e) {
            return [
                'status' => $warningOnly ? 'warning' : 'fail',
                'detail' => $e->getMessage(),
            ];
        }
    }
}
