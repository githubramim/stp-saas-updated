<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\SupportTicket;
use App\Models\SupportTicketReply;
use App\Services\Platform\PlatformAuditService;
use App\Services\Platform\SupportMetricsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SupportTicketController extends Controller
{
    public function __construct(
        private readonly PlatformAuditService $audit,
        private readonly SupportMetricsService $metrics,
    ) {}

    public function index(Request $request): View
    {
        $status = (string) $request->query('status', '');
        $priority = (string) $request->query('priority', '');
        $category = (string) $request->query('category', '');
        $assignee = (string) $request->query('assignee', '');
        $sla = (string) $request->query('sla', '');
        $search = trim((string) $request->query('q', ''));

        $tickets = SupportTicket::withoutGlobalScope('institute')
            ->with(['institute', 'user', 'assignedTo'])
            ->withCount('replies')
            ->when(in_array($status, SupportTicket::STATUSES, true), fn ($query) => $query->where('status', $status))
            ->when(in_array($priority, SupportTicket::PRIORITIES, true), fn ($query) => $query->where('priority', $priority))
            ->when(in_array($category, SupportTicket::CATEGORIES, true), fn ($query) => $query->where('category', $category))
            ->when($assignee === 'unassigned', fn ($query) => $query->open()->whereNull('assigned_to'))
            ->when($assignee === 'mine', fn ($query) => $query->open()->where('assigned_to', Auth::id()))
            ->when(ctype_digit($assignee), fn ($query) => $query->where('assigned_to', (int) $assignee))
            ->when($sla !== '', fn ($query) => $this->metrics->applyFilter($query, $sla))
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('subject', 'like', '%'.$search.'%')
                        ->orWhere('message', 'like', '%'.$search.'%')
                        ->orWhereHas('institute', fn ($institute) => $institute->where('name', 'like', '%'.$search.'%'));
                });
            })
            ->orderByRaw("CASE WHEN status IN ('open','pending') THEN 0 ELSE 1 END")
            ->orderByRaw("CASE WHEN priority = 'urgent' THEN 0 WHEN priority = 'high' THEN 1 ELSE 2 END")
            ->orderByDesc('last_reply_at')
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        $metrics = $this->metrics->overview();
        $operators = $this->metrics->operators();

        $openTicketCount = $metrics['open'];

        return view('platform.support.index', compact(
            'tickets',
            'metrics',
            'operators',
            'status',
            'priority',
            'category',
            'assignee',
            'sla',
            'search',
            'openTicketCount',
        ));
    }

    public function show(int $ticket): View
    {
        $ticket = SupportTicket::withoutGlobalScope('institute')
            ->with(['institute', 'user', 'assignedTo', 'replies.user'])
            ->findOrFail($ticket);

        $metrics = $this->metrics->overview();
        $operators = $this->metrics->operators();
        $cannedResponses = (array) config('platform_support.canned_responses', []);
        $openTicketCount = $metrics['open'];

        return view('platform.support.show', compact('ticket', 'metrics', 'operators', 'cannedResponses', 'openTicketCount'));
    }

    public function reply(Request $request, int $ticket): RedirectResponse
    {
        $data = $request->validate([
            'body' => ['required', 'string', 'min:2', 'max:5000'],
        ]);

        $ticket = SupportTicket::withoutGlobalScope('institute')->findOrFail($ticket);
        $oldStatus = $ticket->status;

        SupportTicketReply::create([
            'ticket_id' => $ticket->id,
            'user_id' => Auth::id(),
            'body' => $data['body'],
            'is_staff' => true,
        ]);

        $ticket->forceFill([
            'last_reply_at' => now(),
            'first_responded_at' => $ticket->first_responded_at ?? now(),
            'status' => SupportTicket::STATUS_PENDING,
            'resolved_at' => null,
            'assigned_to' => $ticket->assigned_to ?: Auth::id(),
        ])->save();

        $this->audit->record(
            'tenant.support.replied',
            $ticket->institute,
            'Platform operator replied to a support ticket.',
            ['status' => $oldStatus],
            ['status' => $ticket->status],
            'support_ticket',
            $ticket->id,
        );

        return redirect()->route('platform.support.show', $ticket)
            ->with('success', __('Reply sent to the tenant.'));
    }

    public function internalNote(Request $request, int $ticket): RedirectResponse
    {
        $data = $request->validate([
            'body' => ['required', 'string', 'min:2', 'max:5000'],
        ]);

        $ticket = SupportTicket::withoutGlobalScope('institute')->findOrFail($ticket);

        SupportTicketReply::create([
            'ticket_id' => $ticket->id,
            'user_id' => Auth::id(),
            'body' => $data['body'],
            'is_staff' => true,
            'is_internal' => true,
        ]);

        $ticket->forceFill([
            'assigned_to' => $ticket->assigned_to ?: Auth::id(),
        ])->save();

        $this->audit->record(
            'tenant.support.note_added',
            $ticket->institute,
            'Platform operator added an internal support note.',
            [],
            ['ticket_id' => $ticket->id],
            'support_ticket',
            $ticket->id,
        );

        return redirect()->route('platform.support.show', $ticket)
            ->with('success', __('Internal note added. Tenants cannot see it.'));
    }

    public function assign(Request $request, int $ticket): RedirectResponse
    {
        $data = $request->validate([
            'assigned_to' => [
                'nullable',
                'integer',
                Rule::exists('users', 'id')->where('is_super_admin', true),
            ],
        ]);

        $ticket = SupportTicket::withoutGlobalScope('institute')->findOrFail($ticket);
        $old = $ticket->assigned_to;

        $ticket->forceFill(['assigned_to' => $data['assigned_to'] ?? null])->save();

        $this->audit->record(
            'tenant.support.assigned',
            $ticket->institute,
            'Support ticket assignment changed.',
            ['assigned_to' => $old],
            ['assigned_to' => $ticket->assigned_to],
            'support_ticket',
            $ticket->id,
        );

        return redirect()->route('platform.support.show', $ticket)
            ->with('success', __('Ticket assignment updated.'));
    }

    public function updatePriority(Request $request, int $ticket): RedirectResponse
    {
        $data = $request->validate([
            'priority' => ['required', 'in:'.implode(',', SupportTicket::PRIORITIES)],
        ]);

        $ticket = SupportTicket::withoutGlobalScope('institute')->findOrFail($ticket);
        $old = $ticket->priority;

        $ticket->forceFill(['priority' => $data['priority']])->save();

        $this->audit->record(
            'tenant.support.priority_changed',
            $ticket->institute,
            'Support ticket priority changed.',
            ['priority' => $old],
            ['priority' => $ticket->priority],
            'support_ticket',
            $ticket->id,
        );

        return redirect()->route('platform.support.show', $ticket)
            ->with('success', __('Ticket priority updated.'));
    }

    public function updateStatus(Request $request, int $ticket): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:'.implode(',', SupportTicket::STATUSES)],
        ]);

        $ticket = SupportTicket::withoutGlobalScope('institute')->findOrFail($ticket);
        $oldStatus = $ticket->status;
        $resolved = in_array($data['status'], [SupportTicket::STATUS_RESOLVED, SupportTicket::STATUS_CLOSED], true);

        $ticket->forceFill([
            'status' => $data['status'],
            'resolved_at' => $resolved ? ($ticket->resolved_at ?? now()) : null,
            'assigned_to' => $ticket->assigned_to ?: Auth::id(),
        ])->save();

        $this->audit->record(
            'tenant.support.status_changed',
            $ticket->institute,
            'Support ticket status changed by platform operator.',
            ['status' => $oldStatus],
            ['status' => $ticket->status],
            'support_ticket',
            $ticket->id,
        );

        return redirect()->route('platform.support.show', $ticket)
            ->with('success', __('Ticket status updated.'));
    }
}
