<?php

namespace App\Services\Platform;

use App\Models\User;
use App\Services\Ops\DatabaseBackupService;
use App\Services\Ops\HealthCheckService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

/**
 * MS8: assembles the platform system-health report.
 *
 * Readiness probes and backup operations already live in App\Services\Ops.
 * This service adds platform-console concerns: runtime metadata, queue
 * observability, restore-drill state and an audit trail for manual operations.
 */
class PlatformHealthService
{
    public function __construct(
        private readonly HealthCheckService $health,
        private readonly DatabaseBackupService $backups,
        private readonly PlatformAuditService $audit,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function report(): array
    {
        $health = $this->health->check();

        return [
            'health' => $health,
            'checks' => $health['checks'],
            'backups' => $this->backups->files(),
            'backupConfig' => [
                'enabled' => (bool) config('ops.backup.enabled', true),
                'disk' => (string) config('ops.backup.disk', 'local'),
                'path' => (string) config('ops.backup.path', 'backups'),
                'retention_days' => (int) config('ops.backup.retention_days', 14),
                'drill_interval_days' => (int) config('ops.backup.drill_interval_days', 7),
            ],
            'lastDrill' => Cache::get('ops:backup:last_drill'),
            'queue' => $this->queueReport(),
            'runtime' => $this->runtimeReport(),
        ];
    }

    /**
     * @return array{path: string, bytes: int, driver: string, created_at: string}
     */
    public function createBackup(User $actor): array
    {
        if (! config('ops.backup.enabled', true)) {
            throw new RuntimeException('Database backups are disabled in this environment.');
        }

        try {
            $result = $this->backups->create();

            $this->audit->record(
                'platform.health.backup_created',
                null,
                'Manual platform database backup created.',
                [],
                [
                    'path' => $result['path'],
                    'bytes' => $result['bytes'],
                    'driver' => $result['driver'],
                ],
                'platform_backup',
                $result['path'],
                $actor,
            );

            return $result;
        } catch (Throwable $exception) {
            $this->audit->record(
                'platform.health.backup_failed',
                null,
                'Manual platform database backup failed.',
                [],
                ['error' => Str::limit($exception->getMessage(), 500)],
                'platform_backup',
                null,
                $actor,
            );

            throw $exception;
        }
    }

    /**
     * Verify the latest archive and record the result as a restore drill.
     *
     * @return array{path: string, bytes: int, verified_at: string}
     */
    public function runRestoreDrill(User $actor): array
    {
        try {
            $result = $this->backups->verifyLatest();

            Cache::put('ops:backup:last_drill', [
                'status' => 'passed',
                'path' => $result['path'],
                'bytes' => $result['bytes'],
                'verified_at' => $result['verified_at'],
            ], now()->addDays(30));

            $this->audit->record(
                'platform.health.drill_passed',
                null,
                'Platform restore drill passed.',
                [],
                [
                    'path' => $result['path'],
                    'bytes' => $result['bytes'],
                ],
                'platform_backup',
                $result['path'],
                $actor,
            );

            return $result;
        } catch (Throwable $exception) {
            Cache::put('ops:backup:last_drill', [
                'status' => 'failed',
                'error' => Str::limit($exception->getMessage(), 500),
                'verified_at' => now()->toIso8601String(),
            ], now()->addDays(30));

            $this->audit->record(
                'platform.health.drill_failed',
                null,
                'Platform restore drill failed.',
                [],
                ['error' => Str::limit($exception->getMessage(), 500)],
                'platform_backup',
                null,
                $actor,
            );

            throw $exception;
        }
    }

    /**
     * @return array{
     *     pending: int,
     *     oldest_pending_at: ?string,
     *     failed_total: int,
     *     failed_24h: int,
     *     recent_failed: Collection<int, array<string, mixed>>
     * }
     */
    private function queueReport(): array
    {
        $pending = 0;
        $oldestPendingAt = null;
        $failedTotal = 0;
        $failed24h = 0;
        $recentFailed = collect();

        if (Schema::hasTable('jobs')) {
            $pending = (int) DB::table('jobs')->count();
            $oldest = DB::table('jobs')->min('created_at');

            if ($oldest !== null) {
                $oldestPendingAt = Carbon::createFromTimestamp((int) $oldest)->toIso8601String();
            }
        }

        if (Schema::hasTable('failed_jobs')) {
            $failedTotal = (int) DB::table('failed_jobs')->count();
            $failed24h = (int) DB::table('failed_jobs')->where('failed_at', '>=', now()->subDay())->count();

            $recentFailed = DB::table('failed_jobs')
                ->select(['id', 'connection', 'queue', 'exception', 'failed_at'])
                ->orderByDesc('failed_at')
                ->limit(5)
                ->get()
                ->map(fn ($job) => [
                    'id' => $job->id,
                    'connection' => $job->connection,
                    'queue' => $job->queue,
                    'exception' => Str::limit((string) $job->exception, 180),
                    'failed_at' => $job->failed_at !== null
                        ? Carbon::parse($job->failed_at)->toIso8601String()
                        : null,
                ]);
        }

        return [
            'pending' => $pending,
            'oldest_pending_at' => $oldestPendingAt,
            'failed_total' => $failedTotal,
            'failed_24h' => $failed24h,
            'recent_failed' => $recentFailed,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function runtimeReport(): array
    {
        return [
            'environment' => app()->environment(),
            'debug' => (bool) config('app.debug'),
            'laravel' => app()->version(),
            'php' => PHP_VERSION,
            'timezone' => (string) config('app.timezone', 'UTC'),
            'display_timezone' => (string) config('app.display_timezone', 'Asia/Dhaka'),
            'database' => (string) config('database.default'),
            'cache' => (string) config('cache.default'),
            'queue' => (string) config('queue.default'),
            'filesystem' => (string) config('filesystems.default'),
            'url' => (string) config('app.url'),
        ];
    }
}
