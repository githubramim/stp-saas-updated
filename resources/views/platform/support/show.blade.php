<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="min-w-0">
                <h2 class="truncate text-lg font-semibold leading-tight text-slate-800">{{ $ticket->subject }}</h2>
                <p class="text-xs text-slate-400">
                    @if($ticket->institute)
                        <a href="{{ route('platform.tenants.show', $ticket->institute) }}" class="font-semibold text-slate-500 hover:text-indigo-600">{{ $ticket->institute->name }}</a> ·
                    @endif
                    {{ __('Opened') }} {{ $ticket->created_at?->format('d M Y, h:i A') }}
                </p>
            </div>
            <a href="{{ route('platform.support.index') }}" class="btn btn-outline-dark rounded-3">
                <i class="bi bi-arrow-left me-1"></i> {{ __('Support inbox') }}
            </a>
        </div>
    </x-slot>

    <div class="py-6 sm:py-8">
        <div class="mx-auto max-w-5xl px-3 sm:px-6 lg:px-8">
            @include('platform.partials.nav')

            @if(session('success'))
                <div class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
                    <i class="bi bi-check-circle-fill me-1"></i> {{ session('success') }}
                </div>
            @endif

            <div class="mb-4 flex flex-wrap items-center gap-2">
                <span class="inline-flex rounded-full px-3 py-1 text-[11px] font-bold uppercase
                    {{ $ticket->statusTone() === 'emerald' ? 'bg-emerald-50 text-emerald-700' : ($ticket->statusTone() === 'amber' ? 'bg-amber-50 text-amber-700' : ($ticket->statusTone() === 'sky' ? 'bg-sky-50 text-sky-700' : 'bg-slate-100 text-slate-500')) }}">
                    {{ $ticket->statusLabel() }}
                </span>
                <span class="inline-flex rounded-full px-3 py-1 text-[11px] font-bold uppercase
                    {{ $ticket->priorityTone() === 'rose' ? 'bg-rose-50 text-rose-700' : ($ticket->priorityTone() === 'amber' ? 'bg-amber-50 text-amber-700' : ($ticket->priorityTone() === 'sky' ? 'bg-sky-50 text-sky-700' : 'bg-slate-100 text-slate-500')) }}">
                    {{ $ticket->priorityLabel() }} {{ __('priority') }}
                </span>
                <span class="inline-flex rounded-full bg-slate-100 px-3 py-1 text-[11px] font-bold uppercase text-slate-500">
                    {{ $ticket->categoryLabel() }}
                </span>

                <form method="POST" action="{{ route('platform.support.status', $ticket) }}" class="ms-auto flex items-center gap-2">
                    @csrf
                    <select name="status" class="form-select form-select-sm rounded-xl border-slate-200 text-xs">
                        @foreach(\App\Models\SupportTicket::STATUSES as $statusOption)
                            <option value="{{ $statusOption }}" @selected($ticket->status === $statusOption)>{{ ucfirst($statusOption) }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="btn btn-sm btn-outline-dark rounded-3">{{ __('Update status') }}</button>
                </form>
            </div>

            <div class="space-y-4">
                <article class="rounded-2xl border border-indigo-100 bg-white p-5 shadow-sm">
                    <div class="mb-2 flex items-center gap-2">
                        <span class="flex h-9 w-9 items-center justify-center rounded-full bg-indigo-100 text-sm font-black text-indigo-700">
                            {{ strtoupper(substr($ticket->user?->name ?? 'U', 0, 1)) }}
                        </span>
                        <div>
                            <div class="text-sm font-bold text-slate-800">{{ $ticket->user?->name ?? __('Tenant user') }}</div>
                            <div class="text-[11px] text-slate-400">
                                {{ $ticket->user?->email }} · {{ $ticket->created_at?->format('d M Y, h:i A') }}
                            </div>
                        </div>
                    </div>
                    <p class="whitespace-pre-line text-sm leading-relaxed text-slate-700">{{ $ticket->message }}</p>
                </article>

                @foreach($ticket->replies as $reply)
                    <article class="rounded-2xl border p-5 shadow-sm {{ $reply->is_staff ? 'border-emerald-100 bg-emerald-50/40' : 'border-slate-200 bg-white' }}">
                        <div class="mb-2 flex items-center gap-2">
                            <span class="flex h-9 w-9 items-center justify-center rounded-full text-sm font-black
                                {{ $reply->is_staff ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">
                                {{ strtoupper(substr($reply->authorName(), 0, 1)) }}
                            </span>
                            <div>
                                <div class="flex items-center gap-2 text-sm font-bold text-slate-800">
                                    {{ $reply->authorName() }}
                                    @if($reply->is_staff)
                                        <span class="rounded-full bg-emerald-100 px-2 py-0.5 text-[10px] font-bold uppercase text-emerald-700">{{ __('Platform') }}</span>
                                    @endif
                                </div>
                                <div class="text-[11px] text-slate-400">{{ $reply->created_at?->format('d M Y, h:i A') }}</div>
                            </div>
                        </div>
                        <p class="whitespace-pre-line text-sm leading-relaxed text-slate-700">{{ $reply->body }}</p>
                    </article>
                @endforeach
            </div>

            <form method="POST" action="{{ route('platform.support.reply', $ticket) }}" class="mt-5 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                @csrf
                <label for="body" class="mb-1 block text-sm font-semibold text-slate-700">{{ __('Reply to tenant') }}</label>
                <textarea id="body" name="body" rows="4" required minlength="2" maxlength="5000"
                          class="form-control rounded-xl border-slate-200" placeholder="{{ __('Write a helpful response. The tenant is notified in their support inbox.') }}">{{ old('body') }}</textarea>
                @error('body') <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p> @enderror
                <button type="submit" class="btn btn-dark mt-3 rounded-3">
                    <i class="bi bi-send me-1"></i> {{ __('Send reply') }}
                </button>
            </form>
        </div>
    </div>
</x-app-layout>
