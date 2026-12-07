<?php

namespace App\Http\Controllers;

use App\Models\SupportTicket;
use App\Models\SupportTicketReply;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Tenant-facing support inbox. The institute global scope on SupportTicket
 * guarantees a tenant can only ever list, open or reply to its own tickets.
 */
class SupportTicketController extends Controller
{
    public function index(): View
    {
        $tickets = SupportTicket::query()
            ->with('user')
            ->withCount('replies')
            ->orderByDesc('last_reply_at')
            ->latest('id')
            ->paginate(15);

        return view('support.index', compact('tickets'));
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
            ->with('success', 'Your support request has been submitted. The platform team will reply here.');
    }

    public function show(SupportTicket $ticket): View
    {
        $ticket->load(['user', 'replies.user']);

        return view('support.show', compact('ticket'));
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

        return redirect()->route('support.show', $ticket)->with('success', 'Reply sent.');
    }

    public function close(SupportTicket $ticket): RedirectResponse
    {
        $ticket->forceFill([
            'status' => SupportTicket::STATUS_CLOSED,
            'resolved_at' => now(),
        ])->save();

        return redirect()->route('support.show', $ticket)->with('success', 'Ticket closed.');
    }
}
