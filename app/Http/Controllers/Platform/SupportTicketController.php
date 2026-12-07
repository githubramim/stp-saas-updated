<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\SupportTicket;
use App\Models\SupportTicketReply;
use App\Services\Platform\PlatformAuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class SupportTicketController extends Controller
{
    public function __construct(private readonly PlatformAuditService $audit) {}

    public function index(Request $request): View
    {
        $status = (string) $request->query('status', '');
        $priority = (string) $request->query('priority', '');
        $search = trim((string) $request->query('q', ''));

        $tickets = SupportTicket::withoutGlobalScope('institute')
            ->with(['institute', 'user'])
            ->withCount('replies')
            ->when(in_array($status, SupportTicket::STATUSES, true), fn ($query) => $query->where('status', $status))
            ->when(in_array($priority, SupportTicket::PRIORITIES, true), fn ($query) => $query->where('priority', $priority))
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('subject', 'like', '%'.$search.'%')
                        ->orWhereHas('institute', fn ($institute) => $institute->where('name', 'like', '%'.$search.'%'));
                });
            })
            ->orderByRaw("CASE WHEN status IN ('open','pending') THEN 0 ELSE 1 END")
            ->orderByDesc('last_reply_at')
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        $counts = SupportTicket::withoutGlobalScope('institute')
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $openTicketCount = ($counts[SupportTicket::STATUS_OPEN] ?? 0) + ($counts[SupportTicket::STATUS_PENDING] ?? 0);

        return view('platform.support.index', compact('tickets', 'status', 'priority', 'search', 'counts', 'openTicketCount'));
    }

    public function show(int $ticket): View
    {
        $ticket = SupportTicket::withoutGlobalScope('institute')
            ->with(['institute', 'user', 'replies.user'])
            ->findOrFail($ticket);

        $openTicketCount = SupportTicket::withoutGlobalScope('institute')->open()->count();

        return view('platform.support.show', compact('ticket', 'openTicketCount'));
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
            'status' => SupportTicket::STATUS_PENDING,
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

        return redirect()->route('platform.support.show', $ticket)->with('success', 'Reply sent to the tenant.');
    }

    public function updateStatus(Request $request, int $ticket): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:'.implode(',', SupportTicket::STATUSES)],
        ]);

        $ticket = SupportTicket::withoutGlobalScope('institute')->findOrFail($ticket);
        $oldStatus = $ticket->status;

        $ticket->forceFill([
            'status' => $data['status'],
            'resolved_at' => in_array($data['status'], [SupportTicket::STATUS_RESOLVED, SupportTicket::STATUS_CLOSED], true)
                ? now()
                : null,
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

        return redirect()->route('platform.support.show', $ticket)->with('success', 'Ticket status updated.');
    }
}
