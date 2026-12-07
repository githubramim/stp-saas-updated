<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-lg font-semibold leading-tight text-slate-800">{{ __('Support') }}</h2>
                <p class="text-xs text-slate-400">{{ __('Questions, billing issues and technical help for your workspace.') }}</p>
            </div>
            <a href="{{ route('help') }}" class="btn btn-outline-dark rounded-3">
                <i class="bi bi-book me-1"></i> {{ __('Help centre') }}
            </a>
        </div>
    </x-slot>

    <div class="py-6 sm:py-8">
        <div class="mx-auto max-w-6xl px-3 sm:px-6 lg:px-8">
            @if(session('success'))
                <div class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
                    <i class="bi bi-check-circle-fill me-1"></i> {{ session('success') }}
                </div>
            @endif

            <details class="mb-5 rounded-2xl border border-slate-200 bg-white shadow-sm" @if($errors->any()) open @endif>
                <summary class="flex cursor-pointer list-none items-center justify-between px-5 py-4">
                    <span class="flex items-center gap-2 text-sm font-bold text-slate-800">
                        <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600"><i class="bi bi-plus-lg"></i></span>
                        {{ __('Open a new support request') }}
                    </span>
                    <span class="text-xs font-semibold text-indigo-600">{{ __('Click to expand') }}</span>
                </summary>

                <form method="POST" action="{{ route('support.store') }}" class="grid grid-cols-1 gap-4 border-t border-slate-100 px-5 py-4 sm:grid-cols-2">
                    @csrf
                    <div class="sm:col-span-2">
                        <label for="subject" class="mb-1 block text-sm font-semibold text-slate-700">{{ __('Subject') }}</label>
                        <input id="subject" name="subject" value="{{ old('subject') }}" required minlength="5" maxlength="150"
                               class="form-control rounded-xl border-slate-200" placeholder="{{ __('Short summary of the issue') }}">
                        @error('subject') <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="category" class="mb-1 block text-sm font-semibold text-slate-700">{{ __('Category') }}</label>
                        <select id="category" name="category" class="form-select rounded-xl border-slate-200">
                            @foreach(\App\Models\SupportTicket::CATEGORIES as $category)
                                <option value="{{ $category }}" @selected(old('category') === $category)>{{ ucfirst($category) }}</option>
                            @endforeach
                        </select>
                        @error('category') <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="priority" class="mb-1 block text-sm font-semibold text-slate-700">{{ __('Priority') }}</label>
                        <select id="priority" name="priority" class="form-select rounded-xl border-slate-200">
                            @foreach(\App\Models\SupportTicket::PRIORITIES as $priority)
                                <option value="{{ $priority }}" @selected(old('priority', 'normal') === $priority)>{{ ucfirst($priority) }}</option>
                            @endforeach
                        </select>
                        @error('priority') <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div class="sm:col-span-2">
                        <label for="message" class="mb-1 block text-sm font-semibold text-slate-700">{{ __('How can we help?') }}</label>
                        <textarea id="message" name="message" rows="5" required minlength="10" maxlength="5000"
                                  class="form-control rounded-xl border-slate-200" placeholder="{{ __('Describe what happened, what you expected, and any error messages.') }}">{{ old('message') }}</textarea>
                        @error('message') <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div class="sm:col-span-2">
                        <button type="submit" class="btn btn-dark rounded-3">
                            <i class="bi bi-send me-1"></i> {{ __('Submit request') }}
                        </button>
                    </div>
                </form>
            </details>

            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                    <h3 class="text-sm font-bold text-slate-800">{{ __('Your requests') }}</h3>
                    <span class="text-[11px] font-semibold text-slate-400">{{ $tickets->total() }} {{ __('total') }}</span>
                </div>

                <div class="overflow-x-auto">
                    <table class="table mb-0 align-middle">
                        <thead>
                            <tr>
                                <th>{{ __('Subject') }}</th>
                                <th>{{ __('Category') }}</th>
                                <th>{{ __('Priority') }}</th>
                                <th>{{ __('Status') }}</th>
                                <th>{{ __('Replies') }}</th>
                                <th>{{ __('Updated') }}</th>
                                <th class="text-end">{{ __('Action') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($tickets as $ticket)
                                <tr>
                                    <td>
                                        <a href="{{ route('support.show', $ticket) }}" class="font-semibold text-slate-700 hover:text-indigo-600">{{ $ticket->subject }}</a>
                                        <div class="text-[11px] text-slate-400">{{ __('Opened by') }} {{ $ticket->user?->name ?? '—' }}</div>
                                    </td>
                                    <td class="text-xs text-slate-500">{{ $ticket->categoryLabel() }}</td>
                                    <td>
                                        <span class="inline-flex rounded-full px-2 py-0.5 text-[10px] font-bold uppercase
                                            {{ $ticket->priorityTone() === 'rose' ? 'bg-rose-50 text-rose-700' : ($ticket->priorityTone() === 'amber' ? 'bg-amber-50 text-amber-700' : ($ticket->priorityTone() === 'sky' ? 'bg-sky-50 text-sky-700' : 'bg-slate-100 text-slate-500')) }}">
                                            {{ $ticket->priorityLabel() }}
                                        </span>
                                    </td>
                                    <td>
                                        <span class="inline-flex rounded-full px-2 py-0.5 text-[10px] font-bold uppercase
                                            {{ $ticket->statusTone() === 'emerald' ? 'bg-emerald-50 text-emerald-700' : ($ticket->statusTone() === 'amber' ? 'bg-amber-50 text-amber-700' : ($ticket->statusTone() === 'sky' ? 'bg-sky-50 text-sky-700' : 'bg-slate-100 text-slate-500')) }}">
                                            {{ $ticket->statusLabel() }}
                                        </span>
                                    </td>
                                    <td class="text-xs text-slate-500">{{ $ticket->replies_count }}</td>
                                    <td class="text-[11px] text-slate-500">{{ ($ticket->last_reply_at ?? $ticket->created_at)?->diffForHumans() }}</td>
                                    <td class="text-end">
                                        <a href="{{ route('support.show', $ticket) }}" class="btn btn-sm btn-outline-dark rounded-3">{{ __('Open') }}</a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="py-8 text-center text-sm text-slate-400">
                                        {{ __('No support requests yet. Open one above and the platform team will respond here.') }}
                                    </td>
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
