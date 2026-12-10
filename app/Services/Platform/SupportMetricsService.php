<?php

namespace App\Services\Platform;

use App\Models\SupportTicket;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * MS7: shared support-desk metrics and SLA helpers.
 *
 * The dashboard and the inbox must agree on what "overdue" means, so every
 * threshold is resolved here from config/platform_support.php (which in turn
 * can be overridden from Platform Settings > Support).
 */
class SupportMetricsService
{
    /**
     * @return array{
     *     counts: Collection<string, int>,
     *     open: int,
     *     unassigned: int,
     *     awaiting_first_response: int,
     *     overdue_first_response: int,
     *     resolution_overdue: int,
     *     resolved_30d: int,
     *     avg_first_response_hours: ?float,
     *     first_response_hours: int,
     *     resolution_hours: int
     * }
     */
    public function overview(): array
    {
        $counts = SupportTicket::withoutGlobalScope('institute')
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->map(fn ($total) => (int) $total);

        $open = (int) ($counts[SupportTicket::STATUS_OPEN] ?? 0) + (int) ($counts[SupportTicket::STATUS_PENDING] ?? 0);
        $firstResponseHours = $this->firstResponseHours();
        $resolutionHours = $this->resolutionHours();
        $firstResponseCutoff = now()->subHours($firstResponseHours);
        $resolutionCutoff = now()->subHours($resolutionHours);

        $unassigned = SupportTicket::withoutGlobalScope('institute')
            ->open()
            ->whereNull('assigned_to')
            ->count();

        $awaiting = SupportTicket::withoutGlobalScope('institute')
            ->open()
            ->whereNull('first_responded_at')
            ->count();

        $overdueFirstResponse = SupportTicket::withoutGlobalScope('institute')
            ->open()
            ->whereNull('first_responded_at')
            ->where('created_at', '<', $firstResponseCutoff)
            ->count();

        $resolutionOverdue = SupportTicket::withoutGlobalScope('institute')
            ->open()
            ->where('created_at', '<', $resolutionCutoff)
            ->count();

        $resolved30d = SupportTicket::withoutGlobalScope('institute')
            ->whereIn('status', [SupportTicket::STATUS_RESOLVED, SupportTicket::STATUS_CLOSED])
            ->where('resolved_at', '>=', now()->subDays(30))
            ->count();

        $responded = SupportTicket::withoutGlobalScope('institute')
            ->whereNotNull('first_responded_at')
            ->where('first_responded_at', '>=', now()->subDays(30))
            ->get(['created_at', 'first_responded_at']);

        $avgFirstResponse = $responded->isEmpty()
            ? null
            : round($responded->avg(fn (SupportTicket $ticket) => $ticket->firstResponseMinutes() ?? 0) / 60, 1);

        return [
            'counts' => $counts,
            'open' => $open,
            'unassigned' => $unassigned,
            'awaiting_first_response' => $awaiting,
            'overdue_first_response' => $overdueFirstResponse,
            'resolution_overdue' => $resolutionOverdue,
            'resolved_30d' => $resolved30d,
            'avg_first_response_hours' => $avgFirstResponse,
            'first_response_hours' => $firstResponseHours,
            'resolution_hours' => $resolutionHours,
        ];
    }

    /**
     * Restrict the inbox query to a dashboard/SLA segment.
     */
    public function applyFilter(Builder $query, string $filter, ?int $operatorId = null): Builder
    {
        return match ($filter) {
            'unassigned' => $query->open()->whereNull('assigned_to'),
            'mine' => $query->open()->where('assigned_to', $operatorId),
            'overdue' => $query->open()
                ->whereNull('first_responded_at')
                ->where('created_at', '<', now()->subHours($this->firstResponseHours())),
            'awaiting' => $query->open()->whereNull('first_responded_at'),
            'resolution_overdue' => $query->open()
                ->where('created_at', '<', now()->subHours($this->resolutionHours())),
            'resolved' => $query->whereIn('status', [SupportTicket::STATUS_RESOLVED, SupportTicket::STATUS_CLOSED]),
            default => $query,
        };
    }

    /**
     * @return Collection<int, User>
     */
    public function operators(): Collection
    {
        return User::withoutGlobalScope('institute')
            ->where('is_super_admin', true)
            ->where(function (Builder $query) {
                $query->whereNull('platform_status')->orWhere('platform_status', '!=', 'suspended');
            })
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'platform_role', 'platform_status']);
    }

    public function firstResponseHours(): int
    {
        return max(1, (int) config('platform_support.sla.first_response_hours', 8));
    }

    public function resolutionHours(): int
    {
        return max(1, (int) config('platform_support.sla.resolution_hours', 72));
    }
}
