<?php

namespace App\Services\Compliance;

use App\Models\Institute;
use App\Models\TenantDeletion;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Throwable;

/**
 * Per-institute data portability and erasure.
 *
 * The export walks every table that owns an `institute_id` column, so newly
 * added modules are included automatically without maintaining a hand-written
 * list. The delete is a hard delete that relies on the schema's cascading
 * foreign keys, with an immutable audit row written first.
 */
class TenantDataService
{
    /**
     * Columns that must never appear in a data export.
     */
    private const REDACTED_COLUMNS = [
        'password',
        'remember_token',
        'two_factor_secret',
        'two_factor_recovery_codes',
    ];

    /**
     * @return array<string, mixed>
     */
    public function export(int $instituteId): array
    {
        $institute = Institute::withoutGlobalScope('institute')->withTrashed()->find($instituteId);

        if (! $institute) {
            throw new RuntimeException('Institute not found.');
        }

        $payload = [
            'exported_at' => now()->toIso8601String(),
            'institute' => $this->redact($institute->toArray()),
            'users' => User::withoutGlobalScope('institute')
                ->where('institute_id', $instituteId)
                ->get()
                ->map(fn (User $user) => $this->redact($user->toArray()))
                ->all(),
            'tables' => [],
        ];

        foreach ($this->tenantTables() as $table) {
            $payload['tables'][$table] = DB::table($table)
                ->where('institute_id', $instituteId)
                ->get()
                ->map(fn ($row) => $this->redact((array) $row))
                ->all();
        }

        return $payload;
    }

    /**
     * Permanently erase a tenant and all of its data.
     *
     * @return array<string, mixed> The deletion audit record.
     */
    public function delete(Institute $institute, ?int $deletedBy = null): array
    {
        $summary = [
            'users' => User::withoutGlobalScope('institute')->where('institute_id', $institute->id)->count(),
            'students' => $this->countIfTable('students', $institute->id),
            'courses' => $this->countIfTable('courses', $institute->id),
            'batches' => $this->countIfTable('batches', $institute->id),
            'branches' => $this->countIfTable('branches', $institute->id),
        ];

        // Capture the ids before the institute delete cascades and the users'
        // nullOnDelete foreign key clears their institute_id.
        $userIds = User::withoutGlobalScope('institute')
            ->where('institute_id', $institute->id)
            ->pluck('id')
            ->all();

        $snapshot = [
            'institute_id' => $institute->id,
            'institute_name' => $institute->name,
            'institute_code' => $institute->code,
            'institute_email' => $institute->email,
            'deleted_by' => $deletedBy,
            'summary' => $summary,
            'deleted_at' => now(),
        ];

        DB::transaction(function () use ($institute, $userIds, $snapshot) {
            // The audit row is written inside the transaction so a failed
            // delete cannot leave a "deleted" record for a live tenant.
            TenantDeletion::create($snapshot);

            // Deleting the institute cascades every tenant-owned row. Users are
            // nullOnDelete, so remove them explicitly afterwards. forceDelete
            // is required because the model is now soft-delete aware.
            $institute->forceDelete();

            foreach (array_chunk($userIds, 500) as $chunk) {
                User::withoutGlobalScope('institute')
                    ->whereIn('id', $chunk)
                    ->delete();
            }
        });

        return $snapshot;
    }

    /**
     * @return array<int, string>
     */
    public function tenantTables(): array
    {
        $excluded = array_merge(
            ['institutes', 'users'],
            (array) config('compliance.export.excluded_tables', [])
        );

        return collect(Schema::getTables())
            ->map(fn ($table) => is_array($table) ? ($table['name'] ?? null) : $table)
            ->filter()
            ->reject(fn (string $table) => in_array($table, $excluded, true))
            ->filter(fn (string $table) => in_array('institute_id', Schema::getColumnListing($table), true))
            ->sort()
            ->values()
            ->all();
    }

    private function countIfTable(string $table, int $instituteId): int
    {
        return Schema::hasTable($table)
            ? (int) DB::table($table)->where('institute_id', $instituteId)->count()
            : 0;
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    private function redact(array $row): array
    {
        foreach (self::REDACTED_COLUMNS as $column) {
            unset($row[$column]);
        }

        return $row;
    }
}
