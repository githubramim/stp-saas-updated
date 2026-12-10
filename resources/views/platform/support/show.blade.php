<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="min-w-0">
                <h2 class="truncate text-lg font-semibold leading-tight text-slate-800">{{ $ticket->subject }}</h2>
                <p class="text-xs text-slate-400">
                    @if($ticket->institute)
                        <a href="{{ route('platform.tenants.show', $ticket->institute) }}" class="font-semibold text-slate-500 hover:text-indigo-600">{{ $ticket->institute->name }}</a> ·
                    @endif
                    {{ __('Opened') }} {{ $ticket->created_at?->timezone(config('app.display_timezone', 'Asia/Dhaka'))->format('d M Y, h:i A') }}
                </p>
            </div>
            <a href="{{ route('platform.support.index') }}" class="btn btn-outline-dark rounded-3">
                <i class="bi bi-arrow-left me-1"></i> {{ __('Support inbox') }}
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
            @if($errors->any())
                <div class="mb-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-800">
                    {{ $errors->first() }}
                </div>
            @endif

            <div class="grid grid-cols-1 gap-5 xl:grid-cols-3">
                <div class="xl:col-span-2 space-y-4">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex rounded-full px-3 py-1 text-[11px] font-bold uppercase {{ $ticket->statusTone() === 'emerald' ? 'bg-emerald-50 text-emerald-700' : ($ticket->statusTone() === 'amber' ? 'bg-amber-50 text-amber-700' : ($ticket->statusTone() === 'sky' ? 'bg-sky-50 text-sky-700' : 'bg-slate-100 text-slate-500')) }}">{{ __($ticket->statusLabel()) }}</span>
                        <span class="inline-flex rounded-full px-3 py-1 text-[11px] font-bold uppercase {{ $ticket->priorityTone() === 'rose' ? 'bg-rose-50 text-rose-700' : ($ticket->priorityTone() === 'amber' ? 'bg-amber-50 text-amber-700' : ($ticket->priorityTone() === 'sky' ? 'bg-sky-50 text-sky-700' : 'bg-slate-100 text-slate-500')) }}">{{ __($ticket->priorityLabel()) }} {{ __('priority') }}</span>
                        <span class="inline-flex rounded-full px-3 py-1 text-[11px] font-bold uppercase {{ $ticket->slaTone() === 'rose' ? 'bg-rose-50 text-rose-700' : ($ticket->slaTone() === 'amber' ? 'bg-amber-50 text-amber-700' : ($ticket->slaTone() === 'sky' ? 'bg-sky-50 text-sky-700' : 'bg-emerald-50 text-emerald-700')) }}">{{ __($ticket->slaLabel()) }}</span>
                        <span class="inline-flex rounded-full bg-slate-100 px-3 py-1 text-[11px] font-bold uppercase text-slate-500">{{ __($ticket->categoryLabel()) }}</span>
                    </div>

                    <article class="rounded-2xl border border-indigo-100 bg-white p-5 shadow-sm">
                        <div class="mb-2 flex items-center gap-2">
                            <span class="flex h-9 w-9 items-center justify-center rounded-full bg-indigo-100 text-sm font-black text-indigo-700">{{ strtoupper(substr($ticket->user?->name ?? 'U', 0, 1)) }}</span>
                            <div>
                                <div class="text-sm font-bold text-slate-800">{{ $ticket->user?->name ?? __('Tenant user') }}</div>
                                <div class="text-[11px] text-slate-400">{{ $ticket->user?->email }} · {{ $ticket->created_at?->timezone(config('app.display_timezone', 'Asia/Dhaka'))->format('d M Y, h:i A') }}</div>
                            </div>
                        </div>
                        <p class="whitespace-pre-line text-sm leading-relaxed text-slate-700">{{ $ticket->message }}</p>
                    </article>

                    @foreach($ticket->replies as $reply)
                        @php($isInternal = (bool) $reply->is_internal)
                        <article class="rounded-2xl border p-5 shadow-sm {{ $isInternal ? 'border-amber-200 bg-amber-50/60' : ($reply->is_staff ? 'border-emerald-100 bg-emerald-50/40' : 'border-slate-200 bg-white') }}">
                            <div class="mb-2 flex items-center gap-2">
                                <span class="flex h-9 w-9 items-center justify-center rounded-full text-sm font-black {{ $isInternal ? 'bg-amber-100 text-amber-700' : ($reply->is_staff ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-600') }}">{{ strtoupper(substr($reply->authorName(), 0, 1)) }}</span>
                                <div>
                                    <div class="flex flex-wrap items-center gap-2 text-sm font-bold text-slate-800">
                                        {{ $reply->authorName() }}
                                        @if($isInternal)
                                            <span class="rounded-full bg-amber-100 px-2 py-0.5 text-[10px] font-bold uppercase text-amber-700">{{ __('Internal note') }}</span>
                                        @elseif($reply->is_staff)
                                            <span class="rounded-full bg-emerald-100 px-2 py-0.5 text-[10px] font-bold uppercase text-emerald-700">{{ __('Platform') }}</span>
                                        @endif
                                    </div>
                                    <div class="text-[11px] text-slate-400">{{ $reply->created_at?->timezone(config('app.display_timezone', 'Asia/Dhaka'))->format('d M Y, h:i A') }}</div>
                                </div>
                            </div>
                            <p class="whitespace-pre-line text-sm leading-relaxed text-slate-700">{{ $reply->body }}</p>
                        </article>
                    @endforeach

                    <form method="POST" action="{{ route('platform.support.reply', $ticket) }}" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                        @csrf
                        <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                            <label for="reply-body" class="block text-sm font-semibold text-slate-700">{{ __('Reply to tenant') }}</label>
                            <select id="canned-response" class="form-select form-select-sm w-auto rounded-xl border-slate-200 text-xs">
                                <option value="">{{ __('Insert canned response...') }}</option>
                                @foreach($cannedResponses as $template)
                                    <option value="{{ e(__($template['body'])) }}">{{ __($template['label']) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <textarea id="reply-body" name="body" rows="4" required minlength="2" maxlength="5000"
                                  class="form-control rounded-xl border-slate-200" placeholder="{{ __('Write a helpful response. The tenant will see this in their support inbox.') }}">{{ old('body') }}</textarea>
                        <button type="submit" class="btn btn-dark mt-3 rounded-3">
                            <i class="bi bi-send me-1"></i> {{ __('Send reply') }}
                        </button>
                    </form>

                    <form method="POST" action="{{ route('platform.support.internal-note', $ticket) }}" class="rounded-2xl border border-amber-200 bg-amber-50/40 p-5 shadow-sm">
                        @csrf
                        <label for="note-body" class="mb-1 block text-sm font-semibold text-amber-900">{{ __('Add internal note') }}</label>
                        <p class="mb-2 text-[11px] text-amber-700">{{ __('Internal notes are for the platform team only. Tenants cannot see them.') }}</p>
                        <textarea id="note-body" name="body" rows="3" required minlength="2" maxlength="5000"
                                  class="form-control rounded-xl border-amber-200 bg-white" placeholder="{{ __('Handover context, investigation notes, next steps...') }}"></textarea>
                        <button type="submit" class="btn btn-outline-dark mt-3 rounded-3">
                            <i class="bi bi-journal-text me-1"></i> {{ __('Save internal note') }}
                        </button>
                    </form>
                </div>

                <div class="space-y-4">
                    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                        <h3 class="mb-3 text-sm font-bold text-slate-800">{{ __('Ticket details') }}</h3>
                        <dl class="space-y-3 text-sm">
                            <div class="flex items-start justify-between gap-3">
                                <dt class="text-slate-400">{{ __('Tenant') }}</dt>
                                <dd class="text-end font-semibold text-slate-700">
                                    @if($ticket->institute)
                                        <a href="{{ route('platform.tenants.show', $ticket->institute) }}" class="hover:text-indigo-600">{{ $ticket->institute->name }}</a>
                                    @else
                                        —
                                    @endif
                                </dd>
                            </div>
                            <div class="flex items-start justify-between gap-3">
                                <dt class="text-slate-400">{{ __('Requester') }}</dt>
                                <dd class="text-end text-slate-700">{{ $ticket->user?->name ?? '—' }}<div class="text-[11px] text-slate-400">{{ $ticket->user?->email }}</div></dd>
                            </div>
                            <div class="flex items-start justify-between gap-3">
                                <dt class="text-slate-400">{{ __('Created') }}</dt>
                                <dd class="text-end text-slate-700">{{ $ticket->created_at?->timezone(config('app.display_timezone', 'Asia/Dhaka'))->format('d M Y, h:i A') }}</dd>
                            </div>
                            <div class="flex items-start justify-between gap-3">
                                <dt class="text-slate-400">{{ __('Last activity') }}</dt>
                                <dd class="text-end text-slate-700">{{ ($ticket->last_reply_at ?? $ticket->created_at)?->diffForHumans() }}</dd>
                            </div>
                            <div class="flex items-start justify-between gap-3">
                                <dt class="text-slate-400">{{ __('First response') }}</dt>
                                <dd class="text-end text-slate-700">
                                    @if($ticket->first_responded_at)
                                        {{ $ticket->first_responded_at->timezone(config('app.display_timezone', 'Asia/Dhaka'))->format('d M Y, h:i A') }}
                                        <div class="text-[11px] text-slate-400">{{ $ticket->firstResponseMinutes() }} {{ __('min') }}</div>
                                    @else
                                        <span class="{{ $ticket->isFirstResponseOverdue() ? 'font-semibold text-rose-600' : 'text-amber-600' }}">{{ __('Waiting') }}</span>
                                    @endif
                                </dd>
                            </div>
                        </dl>
                    </div>

                    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                        <h3 class="mb-3 text-sm font-bold text-slate-800">{{ __('Manage ticket') }}</h3>
                        <form method="POST" action="{{ route('platform.support.assign', $ticket) }}" class="mb-3">
                            @csrf
                            <label class="mb-1 block text-[11px] font-bold uppercase tracking-wider text-slate-400">{{ __('Assignee') }}</label>
                            <div class="flex gap-2">
                                <select name="assigned_to" class="form-select rounded-xl border-slate-200 text-sm">
                                    <option value="">{{ __('Unassigned') }}</option>
                                    @foreach($operators as $operator)
                                        <option value="{{ $operator->id }}" @selected((int) $ticket->assigned_to === (int) $operator->id)>{{ $operator->name }}</option>
                                    @endforeach
                                </select>
                                <button type="submit" class="btn btn-outline-dark rounded-3">{{ __('Save') }}</button>
                            </div>
                        </form>

                        <form method="POST" action="{{ route('platform.support.priority', $ticket) }}" class="mb-3">
                            @csrf
                            <label class="mb-1 block text-[11px] font-bold uppercase tracking-wider text-slate-400">{{ __('Priority') }}</label>
                            <div class="flex gap-2">
                                <select name="priority" class="form-select rounded-xl border-slate-200 text-sm">
                                    @foreach(\App\Models\SupportTicket::PRIORITIES as $priorityOption)
                                        <option value="{{ $priorityOption }}" @selected($ticket->priority === $priorityOption)>{{ __(ucfirst($priorityOption)) }}</option>
                                    @endforeach
                                </select>
                                <button type="submit" class="btn btn-outline-dark rounded-3">{{ __('Save') }}</button>
                            </div>
                        </form>

                        <form method="POST" action="{{ route('platform.support.status', $ticket) }}">
                            @csrf
                            <label class="mb-1 block text-[11px] font-bold uppercase tracking-wider text-slate-400">{{ __('Status') }}</label>
                            <div class="flex gap-2">
                                <select name="status" class="form-select rounded-xl border-slate-200 text-sm">
                                    @foreach(\App\Models\SupportTicket::STATUSES as $statusOption)
                                        <option value="{{ $statusOption }}" @selected($ticket->status === $statusOption)>{{ __(ucfirst($statusOption)) }}</option>
                                    @endforeach
                                </select>
                                <button type="submit" class="btn btn-outline-dark rounded-3">{{ __('Save') }}</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const picker = document.getElementById('canned-response');
            const body = document.getElementById('reply-body');
            if (!picker || !body) return;
            picker.addEventListener('change', function () {
                if (!this.value) return;
                const next = this.value.replace(/&quot;/g, '"').replace(/&#039;/g, "'").replace(/&lt;/g, '<').replace(/&gt;/g, '>').replace(/&amp;/g, '&');
                body.value = body.value.trim() ? (body.value.trim() + "\n\n" + next) : next;
                body.focus();
                this.value = '';
            });
        });
    </script>
</x-app-layout>
