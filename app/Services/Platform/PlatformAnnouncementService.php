<?php

namespace App\Services\Platform;

use App\Mail\Platform\PlatformAnnouncementMail;
use App\Models\Institute;
use App\Models\PlatformAnnouncement;
use App\Models\PlatformAnnouncementDelivery;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use LogicException;
use Throwable;

/**
 * MS7: platform announcements and tenant communication.
 *
 * Publishing snapshots the target audience into delivery rows, then emails the
 * tenant owner. Delivery/read state lives in the snapshot, so a later plan
 * change never rewrites history and the tenant inbox can show unread badges.
 */
class PlatformAnnouncementService
{
    public function __construct(private readonly PlatformAuditService $audit) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, User $actor): PlatformAnnouncement
    {
        $announcement = PlatformAnnouncement::create([
            'title' => $data['title'],
            'body' => $data['body'],
            'severity' => $data['severity'],
            'audience' => $data['audience'],
            'plan_id' => $data['audience'] === PlatformAnnouncement::AUDIENCE_PLAN ? ($data['plan_id'] ?? null) : null,
            'status' => PlatformAnnouncement::STATUS_DRAFT,
            'expires_at' => $data['expires_at'] ?? null,
            'created_by' => $actor->id,
        ]);

        $this->audit->record(
            'platform.announcement.created',
            null,
            'Platform announcement created.',
            [],
            ['title' => $announcement->title, 'audience' => $announcement->audience],
            'platform_announcement',
            $announcement->id,
            $actor,
        );

        return $announcement;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(PlatformAnnouncement $announcement, array $data, User $actor): PlatformAnnouncement
    {
        if (! $announcement->isEditable()) {
            throw new LogicException('Only draft announcements can be edited.');
        }

        $announcement->forceFill([
            'title' => $data['title'],
            'body' => $data['body'],
            'severity' => $data['severity'],
            'audience' => $data['audience'],
            'plan_id' => $data['audience'] === PlatformAnnouncement::AUDIENCE_PLAN ? ($data['plan_id'] ?? null) : null,
            'expires_at' => $data['expires_at'] ?? null,
        ])->save();

        $this->audit->record(
            'platform.announcement.updated',
            null,
            'Platform announcement draft updated.',
            [],
            ['title' => $announcement->title, 'audience' => $announcement->audience],
            'platform_announcement',
            $announcement->id,
            $actor,
        );

        return $announcement;
    }

    /**
     * Publish to the current audience snapshot. Returns the recipient count.
     */
    public function publish(PlatformAnnouncement $announcement, User $actor): int
    {
        if ($announcement->status === PlatformAnnouncement::STATUS_PUBLISHED) {
            return (int) $announcement->recipients_count;
        }

        if ($announcement->status === PlatformAnnouncement::STATUS_ARCHIVED) {
            throw new LogicException('Archived announcements cannot be published again.');
        }

        $institutes = $this->targetInstitutes($announcement)->get();

        DB::transaction(function () use ($announcement, $institutes) {
            $announcement->forceFill([
                'status' => PlatformAnnouncement::STATUS_PUBLISHED,
                'publish_at' => $announcement->publish_at ?? now(),
                'published_at' => now(),
                'archived_at' => null,
                'recipients_count' => $institutes->count(),
            ])->save();

            foreach ($institutes as $institute) {
                PlatformAnnouncementDelivery::firstOrCreate([
                    'announcement_id' => $announcement->id,
                    'institute_id' => $institute->id,
                ]);
            }
        });

        $this->emailRecipients($announcement);

        $this->audit->record(
            'platform.announcement.published',
            null,
            'Platform announcement published.',
            ['status' => PlatformAnnouncement::STATUS_DRAFT],
            [
                'status' => PlatformAnnouncement::STATUS_PUBLISHED,
                'recipients' => $institutes->count(),
            ],
            'platform_announcement',
            $announcement->id,
            $actor,
        );

        return $institutes->count();
    }

    public function archive(PlatformAnnouncement $announcement, User $actor): void
    {
        if ($announcement->status === PlatformAnnouncement::STATUS_ARCHIVED) {
            return;
        }

        $announcement->forceFill([
            'status' => PlatformAnnouncement::STATUS_ARCHIVED,
            'archived_at' => now(),
        ])->save();

        $this->audit->record(
            'platform.announcement.archived',
            null,
            'Platform announcement archived.',
            ['status' => PlatformAnnouncement::STATUS_PUBLISHED],
            ['status' => PlatformAnnouncement::STATUS_ARCHIVED],
            'platform_announcement',
            $announcement->id,
            $actor,
        );
    }

    public function delete(PlatformAnnouncement $announcement, User $actor): void
    {
        if (! $announcement->isEditable()) {
            throw new LogicException('Only draft announcements can be deleted.');
        }

        $announcement->delete();

        $this->audit->record(
            'platform.announcement.deleted',
            null,
            'Platform announcement draft deleted.',
            ['title' => $announcement->title],
            [],
            'platform_announcement',
            $announcement->id,
            $actor,
        );
    }

    /**
     * Tenant query built from the audience definition.
     */
    public function targetInstitutes(PlatformAnnouncement $announcement): Builder
    {
        return Institute::query()
            // The platform operator's own HQ is an Institute row too; it is not
            // a customer workspace and must never receive tenant broadcasts.
            ->whereDoesntHave('users', fn (Builder $query) => $query->where('is_super_admin', true))
            ->when($announcement->audience === PlatformAnnouncement::AUDIENCE_ACTIVE, function (Builder $query) {
                $query->whereHas('subscription', fn (Builder $subscription) => $subscription
                    ->withoutGlobalScope('institute')
                    ->where('status', Subscription::STATUS_ACTIVE));
            })
            ->when($announcement->audience === PlatformAnnouncement::AUDIENCE_TRIALING, function (Builder $query) {
                $query->whereHas('subscription', fn (Builder $subscription) => $subscription
                    ->withoutGlobalScope('institute')
                    ->where('status', Subscription::STATUS_TRIALING));
            })
            ->when($announcement->audience === PlatformAnnouncement::AUDIENCE_AT_RISK, function (Builder $query) {
                $query->whereHas('subscription', fn (Builder $subscription) => $subscription
                    ->withoutGlobalScope('institute')
                    ->whereIn('status', [
                        Subscription::STATUS_PAST_DUE,
                        Subscription::STATUS_SUSPENDED,
                        Subscription::STATUS_EXPIRED,
                        Subscription::STATUS_CANCELLED,
                    ]));
            })
            ->when($announcement->audience === PlatformAnnouncement::AUDIENCE_PLAN, function (Builder $query) use ($announcement) {
                $query->whereHas('subscription', fn (Builder $subscription) => $subscription
                    ->withoutGlobalScope('institute')
                    ->where('plan_id', $announcement->plan_id));
            });
    }

    /**
     * @return Collection<int, PlatformAnnouncement>
     */
    public function forInstitute(Institute $institute): Collection
    {
        return PlatformAnnouncement::query()
            ->published()
            ->with(['deliveries' => fn ($query) => $query->where('institute_id', $institute->id)])
            ->whereHas('deliveries', fn (Builder $query) => $query->where('institute_id', $institute->id))
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->limit(10)
            ->get();
    }

    public function unreadCount(Institute $institute): int
    {
        return (int) PlatformAnnouncementDelivery::query()
            ->where('institute_id', $institute->id)
            ->whereNull('read_at')
            ->whereHas('announcement', fn (Builder $query) => $query->published())
            ->count();
    }

    public function markRead(PlatformAnnouncement $announcement, Institute $institute): void
    {
        abort_unless($announcement->isLive(), 404);

        $delivery = PlatformAnnouncementDelivery::query()
            ->where('announcement_id', $announcement->id)
            ->where('institute_id', $institute->id)
            ->first();

        abort_if($delivery === null, 404);

        if ($delivery->read_at === null) {
            $delivery->forceFill(['read_at' => now()])->save();
        }
    }

    /**
     * Deliver the announcement email to each targeted tenant. Failures are
     * logged and never roll back a publish.
     */
    private function emailRecipients(PlatformAnnouncement $announcement): void
    {
        $deliveries = PlatformAnnouncementDelivery::query()
            ->where('announcement_id', $announcement->id)
            ->with(['institute.owner'])
            ->get();

        foreach ($deliveries as $delivery) {
            $institute = $delivery->institute;
            $email = $institute?->owner?->email ?? $institute?->email;

            if (! $institute || ! $email) {
                continue;
            }

            try {
                Mail::to($email)->send(new PlatformAnnouncementMail($announcement, $institute));

                $delivery->forceFill(['emailed_at' => now()])->save();
            } catch (Throwable $exception) {
                Log::warning('Platform announcement email failed', [
                    'announcement_id' => $announcement->id,
                    'institute_id' => $institute->id,
                    'email' => $email,
                    'error' => $exception->getMessage(),
                ]);
            }
        }
    }
}
