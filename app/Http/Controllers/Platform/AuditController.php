<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\Institute;
use App\Models\PlatformAuditLog;
use App\Models\User;
use App\Services\Platform\PlatformSecurityService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

/**
 * MS5: immutable platform audit trail viewer.
 *
 * The trail is append-only: there are deliberately no update, delete or restore
 * routes here. Operators with platform.audit.view can search, filter and open
 * individual events, including the before/after payload and request metadata.
 */
class AuditController extends Controller
{
    public function __construct(private readonly PlatformSecurityService $security) {}

    public function index(Request $request): View
    {
        $filters = [
            'q' => trim((string) $request->query('q')),
            'category' => (string) $request->query('category'),
            'actor' => (string) $request->query('actor'),
            'tenant' => (string) $request->query('tenant'),
            'from' => (string) $request->query('from'),
            'to' => (string) $request->query('to'),
        ];

        $rules = [
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
            'actor' => ['nullable', 'integer'],
            'tenant' => ['nullable', 'integer'],
        ];

        if ($filters['from'] !== '' && $filters['to'] !== '') {
            $rules['to'][] = 'after_or_equal:from';
        }

        Validator::make([
            'from' => $filters['from'] !== '' ? $filters['from'] : null,
            'to' => $filters['to'] !== '' ? $filters['to'] : null,
            'actor' => $filters['actor'] !== '' ? $filters['actor'] : null,
            'tenant' => $filters['tenant'] !== '' ? $filters['tenant'] : null,
        ], $rules)->validate();

        $categories = (array) config('platform_audit.categories', []);

        $query = PlatformAuditLog::query()->with(['actor', 'institute']);

        if ($filters['q'] !== '') {
            $term = '%'.$filters['q'].'%';

            $query->where(function (Builder $query) use ($term) {
                $query->where('action', 'like', $term)
                    ->orWhere('description', 'like', $term)
                    ->orWhere('actor_name', 'like', $term)
                    ->orWhere('actor_email', 'like', $term)
                    ->orWhere('target_id', 'like', $term)
                    ->orWhere('ip_address', 'like', $term);
            });
        }

        if ($filters['category'] !== '' && isset($categories[$filters['category']])) {
            $this->applyCategoryFilter($query, $filters['category'], $categories);
        }

        if ($filters['actor'] !== '') {
            $query->where('actor_id', (int) $filters['actor']);
        }

        if ($filters['tenant'] !== '') {
            $query->where('institute_id', (int) $filters['tenant']);
        }

        if ($filters['from'] !== '') {
            $query->where('created_at', '>=', $this->startOfDayInUtc($filters['from']));
        }

        if ($filters['to'] !== '') {
            $query->where('created_at', '<=', $this->endOfDayInUtc($filters['to']));
        }

        return view('platform.audit.index', [
            'logs' => $query->latest('id')->paginate(30)->withQueryString(),
            'filters' => $filters,
            'categories' => $categories,
            'actors' => User::withoutGlobalScope('institute')
                ->where('is_super_admin', true)
                ->orderBy('name')
                ->get(['id', 'name', 'email']),
            'tenants' => Institute::withTrashed()
                ->orderBy('name')
                ->get(['id', 'name', 'code']),
            'summary' => $this->security->summary(),
        ]);
    }

    public function show(PlatformAuditLog $auditLog): View
    {
        $auditLog->load(['actor', 'institute']);

        return view('platform.audit.show', ['log' => $auditLog]);
    }

    /**
     * Apply the category filter using first-match precedence.
     *
     * Categories are evaluated in config order, so a broad prefix such as
     * "tenant." must not swallow "tenant.support." or "tenant.invoice." when
     * those were claimed by an earlier category. "Other" (no prefixes) is the
     * inverse: everything not claimed by any category.
     *
     * @param  array<string, array<string, mixed>>  $categories
     */
    private function applyCategoryFilter(Builder $query, string $category, array $categories): void
    {
        $targetPrefixes = [];
        $claimed = [];

        foreach ($categories as $key => $meta) {
            $own = array_values(array_filter(
                (array) ($meta['prefixes'] ?? []),
                static fn ($prefix): bool => is_string($prefix) && $prefix !== ''
            ));

            if ($key === $category) {
                $targetPrefixes = $own;

                break;
            }

            $claimed = array_merge($claimed, $own);
        }

        if ($targetPrefixes === []) {
            // "Other" is defined against every known prefix, not just the ones
            // that happened to precede it in the config file.
            $claimed = [];

            foreach ($categories as $meta) {
                $claimed = array_merge($claimed, (array) ($meta['prefixes'] ?? []));
            }
        }

        $query->where(function (Builder $query) use ($targetPrefixes, $claimed) {
            foreach (array_unique($claimed) as $prefix) {
                $query->where('action', 'not like', $prefix.'%');
            }

            if ($targetPrefixes === []) {
                return;
            }

            $query->where(function (Builder $query) use ($targetPrefixes) {
                foreach (array_values($targetPrefixes) as $index => $prefix) {
                    $index === 0
                        ? $query->where('action', 'like', $prefix.'%')
                        : $query->orWhere('action', 'like', $prefix.'%');
                }
            });
        });
    }

    private function startOfDayInUtc(string $date): Carbon
    {
        return Carbon::parse($date, (string) config('app.display_timezone', 'Asia/Dhaka'))
            ->startOfDay()
            ->utc();
    }

    private function endOfDayInUtc(string $date): Carbon
    {
        return Carbon::parse($date, (string) config('app.display_timezone', 'Asia/Dhaka'))
            ->endOfDay()
            ->utc();
    }
}
