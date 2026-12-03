<?php

/**
 * Operational configuration for Part 3: health probes, database backups and
 * the scheduler heartbeat. Values are environment-driven so staging and
 * production can use different binaries, disks and retention windows without
 * code changes.
 */
return [

    'health' => [
        // Optional shared secret. When set, /health requires ?token=... or the
        // X-Health-Token header. Leave empty for public load-balancer probes.
        'token' => env('OPS_HEALTH_TOKEN'),

        // The scheduler writes this cache key every minute. If it is older than
        // the threshold the readiness probe reports "degraded".
        'heartbeat_key' => 'ops:scheduler:heartbeat',
        'heartbeat_ttl_minutes' => (int) env('OPS_HEARTBEAT_TTL_MINUTES', 10),
    ],

    'backup' => [
        'enabled' => (bool) env('OPS_BACKUP_ENABLED', true),

        // Any disk from config/filesystems.php. Point this at S3 in production.
        'disk' => env('OPS_BACKUP_DISK', 'local'),
        'path' => trim((string) env('OPS_BACKUP_PATH', 'backups'), '/'),

        // Keep this many days of backups; older files are pruned on each run.
        'retention_days' => (int) env('OPS_BACKUP_RETENTION_DAYS', 14),

        // Binaries used for server-side dumps. SQLite is copied directly.
        'pg_dump' => env('OPS_PG_DUMP', 'pg_dump'),
        'mysqldump' => env('OPS_MYSQL_DUMP', 'mysqldump'),
        'pg_restore' => env('OPS_PG_RESTORE', 'pg_restore'),
        'mysql' => env('OPS_MYSQL_BIN', 'mysql'),

        // A restore drill this often (days) is part of the launch checklist.
        'drill_interval_days' => (int) env('OPS_BACKUP_DRILL_INTERVAL_DAYS', 7),
    ],

];
