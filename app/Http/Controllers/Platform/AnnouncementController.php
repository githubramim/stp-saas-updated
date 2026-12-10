<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Models\PlatformAnnouncement;
use App\Services\Platform\PlatformAnnouncementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;
use LogicException;

/**
 * MS7: platform announcements.
 *
 * Drafts are private to the console. Publishing snapshots the audience and
 * emails the tenant owners; archived messages remain readable for audit but
 * disappear from tenant inboxes.
 */
class AnnouncementController extends Controller
{
    public function __construct(private readonly PlatformAnnouncementService $announcements) {}

    public function index(Request $request): View
    {
        $status = (string) $request->query('status', '');
        $search = trim((string) $request->query('q', ''));

        $announcements = PlatformAnnouncement::query()
            ->with(['plan', 'creator'])
            ->withCount(['deliveries', 'deliveries as read_count' => fn ($query) => $query->whereNotNull('read_at')])
            ->when(in_array($status, PlatformAnnouncement::STATUSES, true), fn ($query) => $query->where('status', $status))
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('title', 'like', '%'.$search.'%')
                        ->orWhere('body', 'like', '%'.$search.'%');
                });
            })
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        $audienceCounts = $announcements->getCollection()->mapWithKeys(function (PlatformAnnouncement $announcement) {
            return [$announcement->id => $announcement->status === PlatformAnnouncement::STATUS_DRAFT
                ? $this->announcements->targetInstitutes($announcement)->count()
                : $announcement->recipients_count];
        });

        $counts = PlatformAnnouncement::query()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->map(fn ($total) => (int) $total);

        $plans = Plan::query()->orderBy('sort_order')->orderBy('name')->get(['id', 'name']);

        $openTicketCount = \App\Models\SupportTicket::withoutGlobalScope('institute')->open()->count();

        return view('platform.announcements.index', compact(
            'announcements',
            'audienceCounts',
            'counts',
            'plans',
            'status',
            'search',
            'openTicketCount',
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validatePayload($request);

        $announcement = $this->announcements->create($data, $request->user());

        if ($request->input('action') === 'publish') {
            $recipients = $this->announcements->publish($announcement, $request->user());

            return redirect()->route('platform.announcements.index')
                ->with('success', __('Announcement published to :count tenant(s).', ['count' => $recipients]));
        }

        return redirect()->route('platform.announcements.index')
            ->with('success', __('Announcement saved as a draft.'));
    }

    public function update(Request $request, PlatformAnnouncement $announcement): RedirectResponse
    {
        $data = $this->validatePayload($request);

        try {
            $this->announcements->update($announcement, $data, $request->user());
        } catch (LogicException $exception) {
            return back()->withErrors(['announcement' => $exception->getMessage()]);
        }

        return redirect()->route('platform.announcements.index')
            ->with('success', __('Announcement draft updated.'));
    }

    public function publish(Request $request, PlatformAnnouncement $announcement): RedirectResponse
    {
        try {
            $recipients = $this->announcements->publish($announcement, $request->user());
        } catch (LogicException $exception) {
            return back()->withErrors(['announcement' => $exception->getMessage()]);
        }

        return redirect()->route('platform.announcements.index')
            ->with('success', __('Announcement published to :count tenant(s).', ['count' => $recipients]));
    }

    public function archive(Request $request, PlatformAnnouncement $announcement): RedirectResponse
    {
        $this->announcements->archive($announcement, $request->user());

        return redirect()->route('platform.announcements.index')
            ->with('success', __('Announcement archived.'));
    }

    public function destroy(Request $request, PlatformAnnouncement $announcement): RedirectResponse
    {
        try {
            $this->announcements->delete($announcement, $request->user());
        } catch (LogicException $exception) {
            return back()->withErrors(['announcement' => $exception->getMessage()]);
        }

        return redirect()->route('platform.announcements.index')
            ->with('success', __('Announcement draft deleted.'));
    }

    /**
     * @return array<string, mixed>
     */
    private function validatePayload(Request $request): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'min:5', 'max:160'],
            'body' => ['required', 'string', 'min:10', 'max:5000'],
            'severity' => ['required', 'in:'.implode(',', PlatformAnnouncement::SEVERITIES)],
            'audience' => ['required', 'in:'.implode(',', PlatformAnnouncement::AUDIENCES)],
            'plan_id' => ['nullable', 'integer', 'exists:plans,id'],
            'expires_at' => ['nullable', 'date', 'after:now'],
        ]);

        Validator::make($data, [
            'plan_id' => ['required_if:audience,plan'],
        ], [
            'plan_id.required_if' => __('Choose a plan when the audience is a specific plan.'),
        ])->validate();

        return $data;
    }
}
