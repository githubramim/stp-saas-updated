<?php

namespace App\Services\Ops;

use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Symfony\Component\Process\Process;
use Throwable;

/**
 * Creates, verifies and prunes database backups.
 *
 * The dump format is gzipped plain SQL for PostgreSQL/MySQL and a gzipped copy
 * of the database file for SQLite, which makes a restore drill possible without
 * a live second database server.
 */
class DatabaseBackupService
{
    public function __construct()
    {
        $this->disk = (string) config('ops.backup.disk', 'local');
        $this->path = trim((string) config('ops.backup.path', 'backups'), '/');
    }

    private string $disk;

    private string $path;

    /**
     * @return array{path: string, bytes: int, driver: string, created_at: string}
     */
    public function create(): array
    {
        [$contents, $extension, $driver] = $this->dump();

        $filename = sprintf(
            'stp-%s.%s.gz',
            now()->format('Ymd-His'),
            $extension
        );
        $path = ltrim($this->path.'/'.$filename, '/');

        Storage::disk($this->disk)->put($path, gzencode($contents, 6));

        $this->prune();

        return [
            'path' => $path,
            'bytes' => strlen($contents),
            'driver' => $driver,
            'created_at' => now()->toIso8601String(),
        ];
    }

    /**
     * Verify an archive is readable and looks like the expected format.
     *
     * @return array{path: string, bytes: int, verified_at: string}
     */
    public function verify(string $path): array
    {
        $disk = Storage::disk($this->disk);

        if (! $disk->exists($path)) {
            throw new RuntimeException("Backup [{$path}] does not exist on disk [{$this->disk}].");
        }

        $raw = $disk->get($path);

        $decoded = false;
        if (is_string($raw) && $raw !== '') {
            set_error_handler(static fn () => true);
            try {
                $decoded = gzdecode($raw);
            } finally {
                restore_error_handler();
            }
        }

        if ($decoded === false || $decoded === '') {
            throw new RuntimeException("Backup [{$path}] is not a readable gzip archive.");
        }

        if (str_ends_with($path, '.sqlite.gz') && ! str_starts_with($decoded, "SQLite format 3\0")) {
            throw new RuntimeException("Backup [{$path}] is not a valid SQLite database.");
        }

        if (str_ends_with($path, '.sql.gz') && ! str_contains($decoded, 'CREATE TABLE')) {
            throw new RuntimeException("Backup [{$path}] does not contain a SQL schema.");
        }

        return [
            'path' => $path,
            'bytes' => strlen($decoded),
            'verified_at' => now()->toIso8601String(),
        ];
    }

    public function latest(): ?string
    {
        return $this->files()->first()['path'] ?? null;
    }

    public function verifyLatest(): array
    {
        $latest = $this->latest();

        if (! $latest) {
            throw new RuntimeException('No backups have been created yet.');
        }

        return $this->verify($latest);
    }

    /**
     * @return Collection<int, array{path: string, bytes: int, modified_at: string}>
     */
    public function files(): Collection
    {
        $disk = Storage::disk($this->disk);

        if (! $disk->exists($this->path)) {
            return collect();
        }

        return collect($disk->files($this->path))
            ->filter(fn (string $file) => str_ends_with($file, '.gz'))
            ->map(fn (string $file) => [
                'path' => $file,
                'bytes' => (int) $disk->size($file),
                'modified_at' => Carbon::createFromTimestamp($disk->lastModified($file))->toIso8601String(),
            ])
            ->sortByDesc('modified_at')
            ->values();
    }

    public function prune(?int $days = null): int
    {
        $days = $days ?? (int) config('ops.backup.retention_days', 14);
        $cutoff = now()->subDays(max(1, $days))->timestamp;
        $disk = Storage::disk($this->disk);
        $deleted = 0;

        foreach ($this->files() as $file) {
            if ($disk->lastModified($file['path']) < $cutoff) {
                $disk->delete($file['path']);
                $deleted++;
            }
        }

        return $deleted;
    }

    /**
     * @return array{0: string, 1: string, 2: string}
     */
    private function dump(): array
    {
        $driver = (string) config('database.default', 'pgsql');
        $connection = config('database.connections.'.$driver, []);

        return match ($driver) {
            'sqlite' => [$this->dumpSqlite($connection), 'sqlite', 'sqlite'],
            'pgsql' => [$this->dumpPostgres($connection), 'sql', 'pgsql'],
            'mysql', 'mariadb' => [$this->dumpMysql($connection), 'sql', 'mysql'],
            default => throw new RuntimeException("Database backups are not configured for driver [{$driver}]."),
        };
    }

    private function dumpSqlite(array $connection): string
    {
        $database = (string) ($connection['database'] ?? '');

        if ($database === ':memory:' || ! is_file($database)) {
            throw new RuntimeException('SQLite backups require a file-backed database, not :memory:.');
        }

        $contents = file_get_contents($database);

        if ($contents === false) {
            throw new RuntimeException('Could not read the SQLite database file.');
        }

        return $contents;
    }

    private function dumpPostgres(array $connection): string
    {
        $binary = (string) config('ops.backup.pg_dump', 'pg_dump');
        $args = [$binary, '--no-owner', '--no-privileges', '--dbname='.(string) ($connection['database'] ?? '')];

        if (! empty($connection['host'])) {
            $args[] = '--host='.$connection['host'];
        }

        if (! empty($connection['port'])) {
            $args[] = '--port='.$connection['port'];
        }

        if (! empty($connection['username'])) {
            $args[] = '--username='.$connection['username'];
        }

        $process = new Process($args, null, $this->pgEnvironment($connection));
        $process->setTimeout(600);
        $process->run();

        if (! $process->isSuccessful()) {
            throw new RuntimeException('pg_dump failed: '.trim($process->getErrorOutput()));
        }

        return $process->getOutput();
    }

    private function dumpMysql(array $connection): string
    {
        $binary = (string) config('ops.backup.mysqldump', 'mysqldump');
        $args = [$binary, '--single-transaction', '--quick'];

        if (! empty($connection['host'])) {
            $args[] = '--host='.$connection['host'];
        }

        if (! empty($connection['port'])) {
            $args[] = '--port='.$connection['port'];
        }

        if (! empty($connection['username'])) {
            $args[] = '--user='.$connection['username'];
        }

        $args[] = (string) ($connection['database'] ?? '');

        $process = new Process($args, null, $this->mysqlEnvironment($connection));
        $process->setTimeout(600);
        $process->run();

        if (! $process->isSuccessful()) {
            throw new RuntimeException('mysqldump failed: '.trim($process->getErrorOutput()));
        }

        return $process->getOutput();
    }

    /**
     * @return array<string, string>
     */
    private function pgEnvironment(array $connection): array
    {
        $env = ['PGPASSWORD' => (string) ($connection['password'] ?? '')];

        try {
            $sslmode = $connection['sslmode'] ?? null;

            if ($sslmode) {
                $env['PGSSLMODE'] = (string) $sslmode;
            }
        } catch (Throwable) {
            // Ignore unusual connection options; pg_dump reports the real error.
        }

        return $env;
    }

    /**
     * @return array<string, string>
     */
    private function mysqlEnvironment(array $connection): array
    {
        return ['MYSQL_PWD' => (string) ($connection['password'] ?? '')];
    }
}
