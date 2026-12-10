<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-lg font-semibold leading-tight text-slate-800">{{ __('Support inbox') }}</h2>
                <p class="text-xs text-slate-400">{{ __('Every tenant request, reply and resolution in one queue.') }}</p>
            </div>
            <a href="{{ route('platform.dashboard') }}" class="btn btn-outline-dark rounded-3">
                <i class="bi bi-speedometer2 me-1"></i> {{ __('Dashboard') }}
            </a>
        </div>
    </x-slot>

    <div class="py-6 sm:py-8">
        <div class="mx-auto max-w-7xl px-3 sm:px-6 lg:px-8">
            @include('platform.partials.nav')

            @if(session('success'))
                <div class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
                    <i class="bi bi-check-circle-fill me-1"></i> {{ session('success') }}
                </div>
            @endif

            <div class="mb-4 grid grid-cols-2 gap-3 sm:grid-cols-3 xl:grid-cols-6">
                <a href="{{ route('platform.support.index') }}" class="rounded-xl border bg-white px-4 py-3 transition hover:border-indigo-200 {{ $sla === '' && $status === '' && $assignee === '' ? 'border-indigo-300 ring-1 ring-indigo-200' : 'border-slate-200' }}">
                    <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">{{ __('Open queue') }}</div>
                    <div class="text-xl font-black text-slate-800">{{ number_format($metrics['open']) }}</div>
                </a>
                <a href="{{ route('platform.support.index', ['sla' => 'overdue']) }}" class="rounded-xl border bg-white px-4 py-3 transition hover:border-rose-200 {{ $sla === 'overdue' ? 'border-rose-300 ring-1 ring-rose-200' : 'border-slate-200' }}">
                    <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">{{ __('1st response overdue') }}</div>
                    <div class="text-xl font-black {{ $metrics['overdue_first_response'] > 0 ? 'text-rose-600' : 'text-slate-800' }}">{{ number_format($metrics['overdue_first_response']) }}</div>
                </a>
                <a href="{{ route('platform.support.index', ['assignee' => 'unassigned']) }}" class="rounded-xl border bg-white px-4 py-3 transition hover:border-amber-200 {{ $assignee === 'unassigned' ? 'border-amber-300 ring-1 ring-amber-200' : 'border-slate-200' }}">
                    <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">{{ __('Unassigned') }}</div>
                    <div class="text-xl font-black {{ $metrics['unassigned'] > 0 ? 'text-amber-600' : 'text-slate-800' }}">{{ number_format($metrics['unassigned']) }}</div>
                </a>
                <a href="{{ route('platform.support.index', ['assignee' => 'mine']) }}" class="rounded-xl border bg-white px-4 py-3 transition hover:border-indigo-200 {{ $assignee === 'mine' ? 'border-indigo-300 ring-1 ring-indigo-200' : 'border-slate-200' }}">
                    <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">{{ __('My queue') }}</div>
                    <div class="text-xl font-black text-indigo-600">{{ number_format(\App\Models\SupportTicket::withoutGlobalScope('institute')->open()->where('assigned_to', auth()->id())->count()) }}</div>
                </a>
                <div class="rounded-xl border border-slate-200 bg-white px-4 py-3">
                    <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">{{ __('Avg. 1st response') }}</div>
                    <div class="text-xl font-black text-slate-800">{{ $metrics['avg_first_response_hours'] !== null ? number_format($metrics['avg_first_response_hours'], 1).'h' : '—' }}</div>
                    <div class="text-[11px] text-slate-400">{{ __('last 30 days') }}</div>
                </div>
                <div class="rounded-xl border border-slate-200 bg-white px-4 py-3">
                    <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">{{ __('Resolved (30d)') }}</div>
                    <div class="text-xl font-black text-emerald-600">{{ number_format($metrics['resolved_30d']) }}</div>
                    <div class="text-[11px] text-slate-400">{{ __('Target: :h hrs / :r hrs', ['h' => $metrics['first_response_hours'], 'r' => $metrics['resolution_hours']]) }}</div>
                </div>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-100 px-5 py-4">
                    <form method="GET" action="{{ route('platform.support.index') }}" class="flex flex-wrap items-end gap-3">
                        <div class="min-w-[14rem] flex-1">
                            <label class="mb-1 block text-[11px] font-bold uppercase tracking-wider text-slate-400">{{ __('Search') }}</label>
                            <input type="search" name="q" value="{{ $search }}" placeholder="{{ __('Subject, message or tenant') }}"
                                   class="form-control rounded-xl border-slate-200 text-sm">
                        </div>
                        <div class="min-w-[9rem]">
                            <label class="mb-1 block text-[11px] font-bold uppercase tracking-wider text-slate-400">{{ __('Status') }}</label>
                            <select name="status" class="form-select rounded-xl border-slate-200 text-sm">
                                <option value="">{{ __('Any status') }}</option>
                                @foreach(\App\Models\SupportTicket::STATUSES as $statusOption)
                                    <option value="{{ $statusOption }}" @selected($status === $statusOption)>{{ __(ucfirst($statusOption)) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="min-w-[9rem]">
                            <label class="mb-1 block text-[11px] font-bold uppercase tracking-wider text-slate-400">{{ __('Priority') }}</label>
                            <select name="priority" class="form-select rounded-xl border-slate-200 text-sm">
                                <option value="">{{ __('Any priority') }}</option>
                                @foreach(\App\Models\SupportTicket::PRIORITIES as $priorityOption)
                                    <option value="{{ $priorityOption }}" @selected($priority === $priorityOption)>{{ __(ucfirst($priorityOption)) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="min-w-[10rem]">
                            <label class="mb-1 block text-[11px] font-bold uppercase tracking-wider text-slate-400">{{ __('Category') }}</label>
                            <select name="category" class="form-select rounded-xl border-slate-200 text-sm">
                                <option value="">{{ __('Any category') }}</option>
                                @foreach(\App\Models\SupportTicket::CATEGORIES as $categoryOption)
                                    <option value="{{ $categoryOption }}" @selected($category === $categoryOption)>{{ __(ucfirst($categoryOption)) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="min-w-[10rem]">
                            <label class="mb-1 block text-[11px] font-bold uppercase tracking-wider text-slate-400">{{ __('Assignee') }}</label>
                            <select name="assignee" class="form-select rounded-xl border-slate-200 text-sm">
                                <option value="">{{ __('Anyone') }}</option>
                                <option value="unassigned" @selected($assignee === 'unassigned')>{{ __('Unassigned') }}</option>
                                <option value="mine" @selected($assignee === 'mine')>{{ __('Assigned to me') }}</option>
                                @foreach($operators as $operator)
                                    <option value="{{ $operator->id }}" @selected($assignee === (string) $operator->id)>{{ $operator->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="min-w-[10rem]">
                            <label class="mb-1 block text-[11px] font-bold uppercase tracking-wider text-slate-400">{{ __('SLA') }}</label>
                            <select name="sla" class="form-select rounded-xl border-slate-200 text-sm">
                                <option value="">{{ __('Any SLA') }}</option>
                                <option value="overdue" @selected($sla === 'overdue')>{{ __('First response overdue') }}</option>
                                <option value="awaiting" @selected($sla === 'awaiting')>{{ __('Awaiting first response') }}</option>
                                <option value="resolution_overdue" @selected($sla === 'resolution_overdue')>{{ __('Resolution overdue') }}</option>
                                <option value="resolved" @selected($sla === 'resolved')>{{ __('Resolved / closed') }}</option>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-dark rounded-3">
                            <i class="bi bi-search me-1"></i> {{ __('Filter') }}
                        </button>
                        @if($search !== '' || $status !== '' || $priority !== '' || $category !== '' || $assignee !== '' || $sla !== '')
                            <a href="{{ route('platform.support.index') }}" class="btn btn-outline-secondary rounded-3">{{ __('Reset') }}</a>
                        @endif
                        <span class="ms-auto text-xs font-semibold text-slate-400">{{ $tickets->total() }} {{ __('tickets') }}</span>
                    </form>
                </div>

                <div class="overflow-x-auto">
                    <table class="table mb-0 align-middle">
                        <thead>
                            <tr>
                                <th>{{ __('Subject') }}</th>
                                <th>{{ __('Tenant') }}</th>
                                <th>{{ __('Assignee') }}</th>
                                <th>{{ __('Priority') }}</th>
                                <th>{{ __('SLA') }}</th>
                                <th>{{ __('Status') }}</th>
                                <th>{{ __('Updated') }}</th>
                                <th class="text-end">{{ __('Action') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($tickets as $ticket)
                                <tr>
                                    <td>
                                        <a href="{{ route('platform.support.show', $ticket) }}" class="font-semibold text-slate-700 hover:text-indigo-600">{{ $ticket->subject }}</a>
                                        <div class="text-[11px] text-slate-400">{{ __($ticket->categoryLabel()) }} · {{ $ticket->user?->name ?? __('Unknown user') }} · {{ $ticket->replies_count }} {{ __('replies') }}</div>
                                    </td>
                                    <td class="text-xs text-slate-500">
                                        @if($ticket->institute)
                                            <a href="{{ route('platform.tenants.show', $ticket->institute) }}" class="font-semibold text-slate-600 hover:text-indigo-600">{{ $ticket->institute->name }}</a>
                                        @else
                                            —
                                        @endif
                                    </td>
                                    <td class="text-xs text-slate-500">{{ $ticket->assignedTo?->name ?? __('Unassigned') }}</td>
                                    <td>
                                        <span class="inline-flex rounded-full px-2 py-0.5 text-[10px] font-bold uppercase {{ $ticket->priorityTone() === 'rose' ? 'bg-rose-50 text-rose-700' : ($ticket->priorityTone() === 'amber' ? 'bg-amber-50 text-amber-700' : ($ticket->priorityTone() === 'sky' ? 'bg-sky-50 text-sky-700' : 'bg-slate-100 text-slate-500')) }}">{{ __($ticket->priorityLabel()) }}</span>
                                    </td>
                                    <td>
                                        <span class="inline-flex rounded-full px-2 py-0.5 text-[10px] font-bold uppercase {{ $ticket->slaTone() === 'rose' ? 'bg-rose-50 text-rose-700' : ($ticket->slaTone() === 'amber' ? 'bg-amber-50 text-amber-700' : ($ticket->slaTone() === 'sky' ? 'bg-sky-50 text-sky-700' : 'bg-emerald-50 text-emerald-700')) }}">{{ __($ticket->slaLabel()) }}</span>
                                    </td>
                                    <td>
                                        <span class="inline-flex rounded-full px-2 py-0.5 text-[10px] font-bold uppercase {{ $ticket->statusTone() === 'emerald' ? 'bg-emerald-50 text-emerald-700' : ($ticket->statusTone() === 'amber' ? 'bg-amber-50 text-amber-700' : ($ticket->statusTone() === 'sky' ? 'bg-sky-50 text-sky-700' : 'bg-slate-100 text-slate-500')) }}">{{ __($ticket->statusLabel()) }}</span>
                                    </td>
                                    <td class="text-[11px] text-slate-500">{{ ($ticket->last_reply_at ?? $ticket->created_at)?->diffForHumans() }}</td>
                                    <td class="text-end">
                                        <a href="{{ route('platform.support.show', $ticket) }}" class="btn btn-sm btn-outline-dark rounded-3">{{ __('Open') }}</a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="py-8 text-center text-sm text-slate-400">{{ __('No support tickets match this filter.') }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($tickets->hasPages())
                    <div class="border-t border-slate-100 px-5 py-3">{{ $tickets->links() }}</div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
