<?php

namespace App\Http\Controllers;

use App\Models\PlatformAnnouncement;
use App\Models\SupportTicket;
use App\Models\SupportTicketReply;
use App\Services\Platform\PlatformAnnouncementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Tenant-facing support inbox. The institute global scope on SupportTicket
 * guarantees a tenant can only ever list, open or reply to its own tickets.
 * Platform announcements are delivered through a per-tenant snapshot, so the
 * tenant also sees the messages that were targeted at it when published.
 */
class SupportTicketController extends Controller
{
    public function __construct(private readonly PlatformAnnouncementService $announcements) {}

    public function index(): View
    {
        $tickets = SupportTicket::query()
            ->with('user')
            ->withCount(['replies as replies_count' => fn ($query) => $query->where('is_internal', false)])
            ->orderByDesc('last_reply_at')
            ->latest('id')
            ->paginate(15);

        $institute = Auth::user()?->institute;
        $announcements = $institute ? $this->announcements->forInstitute($institute) : collect();
        $unreadAnnouncements = $institute ? $this->announcements->unreadCount($institute) : 0;

        return view('support.index', compact('tickets', 'announcements', 'unreadAnnouncements'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'subject' => ['required', 'string', 'min:5', 'max:150'],
            'message' => ['required', 'string', 'min:10', 'max:5000'],
            'category' => ['required', 'in:'.implode(',', SupportTicket::CATEGORIES)],
            'priority' => ['required', 'in:'.implode(',', SupportTicket::PRIORITIES)],
        ]);

        $ticket = SupportTicket::create([
            'user_id' => Auth::id(),
            'subject' => $data['subject'],
            'message' => $data['message'],
            'category' => $data['category'],
            'priority' => $data['priority'],
            'status' => SupportTicket::STATUS_OPEN,
        ]);

        return redirect()->route('support.show', $ticket)
            ->with('success', __('Your support request has been submitted. The platform team will reply here.'));
    }

    public function show(SupportTicket $ticket): View
    {
        $ticket->load('user');

        // Internal operator notes are intentionally excluded from tenant views.
        $replies = $ticket->replies()
            ->with('user')
            ->where('is_internal', false)
            ->get();

        return view('support.show', compact('ticket', 'replies'));
    }

    public function reply(Request $request, SupportTicket $ticket): RedirectResponse
    {
        $data = $request->validate([
            'body' => ['required', 'string', 'min:2', 'max:5000'],
        ]);

        SupportTicketReply::create([
            'ticket_id' => $ticket->id,
            'user_id' => Auth::id(),
            'body' => $data['body'],
            'is_staff' => false,
        ]);

        $ticket->forceFill([
            'last_reply_at' => now(),
            'status' => SupportTicket::STATUS_OPEN,
            'resolved_at' => null,
        ])->save();

        return redirect()->route('support.show', $ticket)->with('success', __('Reply sent.'));
    }

    public function close(SupportTicket $ticket): RedirectResponse
    {
        $ticket->forceFill([
            'status' => SupportTicket::STATUS_CLOSED,
            'resolved_at' => now(),
        ])->save();

        return redirect()->route('support.show', $ticket)->with('success', __('Ticket closed.'));
    }

    public function markAnnouncementRead(PlatformAnnouncement $announcement): RedirectResponse
    {
        $institute = Auth::user()?->institute;

        abort_if($institute === null, 403);

        $this->announcements->markRead($announcement, $institute);

        return redirect()->route('support.index')->with('success', __('Announcement marked as read.'));
    }
}
