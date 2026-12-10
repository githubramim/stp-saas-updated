<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-lg font-semibold leading-tight text-slate-800">{{ __('Announcements') }}</h2>
                <p class="text-xs text-slate-400">{{ __('Broadcast updates to all tenants, a segment or one plan.') }}</p>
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
            @if($errors->any())
                <div class="mb-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-800">
                    {{ $errors->first() }}
                </div>
            @endif

            <div class="mb-5 grid grid-cols-3 gap-3">
                @foreach(\App\Models\PlatformAnnouncement::STATUSES as $statusOption)
                    <a href="{{ route('platform.announcements.index', ['status' => $statusOption]) }}"
                       class="rounded-xl border bg-white px-4 py-3 transition hover:border-indigo-200 {{ $status === $statusOption ? 'border-indigo-300 ring-1 ring-indigo-200' : 'border-slate-200' }}">
                        <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">{{ __(ucfirst($statusOption)) }}</div>
                        <div class="text-xl font-black text-slate-800">{{ number_format($counts[$statusOption] ?? 0) }}</div>
                    </a>
                @endforeach
            </div>

            <div class="grid grid-cols-1 gap-5 xl:grid-cols-3">
                <div class="xl:col-span-2 rounded-2xl border border-slate-200 bg-white shadow-sm">
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-4">
                        <form method="GET" action="{{ route('platform.announcements.index') }}" class="flex flex-1 flex-wrap items-end gap-3">
                            <div class="min-w-[14rem] flex-1">
                                <label class="mb-1 block text-[11px] font-bold uppercase tracking-wider text-slate-400">{{ __('Search') }}</label>
                                <input type="search" name="q" value="{{ $search }}" placeholder="{{ __('Title or message') }}" class="form-control rounded-xl border-slate-200 text-sm">
                            </div>
                            <div class="min-w-[10rem]">
                                <label class="mb-1 block text-[11px] font-bold uppercase tracking-wider text-slate-400">{{ __('Status') }}</label>
                                <select name="status" class="form-select rounded-xl border-slate-200 text-sm">
                                    <option value="">{{ __('Any status') }}</option>
                                    @foreach(\App\Models\PlatformAnnouncement::STATUSES as $statusOption)
                                        <option value="{{ $statusOption }}" @selected($status === $statusOption)>{{ __(ucfirst($statusOption)) }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <button type="submit" class="btn btn-dark rounded-3">{{ __('Filter') }}</button>
                            @if($search !== '' || $status !== '')
                                <a href="{{ route('platform.announcements.index') }}" class="btn btn-outline-secondary rounded-3">{{ __('Reset') }}</a>
                            @endif
                        </form>
                        <span class="text-xs font-semibold text-slate-400">{{ $announcements->total() }} {{ __('announcements') }}</span>
                    </div>

                    <div class="divide-y divide-slate-100">
                        @forelse($announcements as $announcement)
                            <div class="px-5 py-4">
                                <div class="flex flex-wrap items-start justify-between gap-3">
                                    <div class="min-w-0 flex-1">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="inline-flex rounded-full px-2 py-0.5 text-[10px] font-bold uppercase {{ $announcement->statusTone() === 'emerald' ? 'bg-emerald-50 text-emerald-700' : ($announcement->statusTone() === 'amber' ? 'bg-amber-50 text-amber-700' : 'bg-slate-100 text-slate-500') }}">{{ __($announcement->statusLabel()) }}</span>
                                            <span class="inline-flex rounded-full px-2 py-0.5 text-[10px] font-bold uppercase {{ $announcement->severityTone() === 'rose' ? 'bg-rose-50 text-rose-700' : ($announcement->severityTone() === 'amber' ? 'bg-amber-50 text-amber-700' : ($announcement->severityTone() === 'emerald' ? 'bg-emerald-50 text-emerald-700' : 'bg-sky-50 text-sky-700')) }}">{{ __($announcement->severityLabel()) }}</span>
                                            <span class="text-[11px] text-slate-400">{{ $announcement->created_at?->timezone(config('app.display_timezone', 'Asia/Dhaka'))->format('d M Y, h:i A') }}</span>
                                        </div>
                                        <h4 class="mt-1 text-sm font-bold text-slate-800">{{ $announcement->title }}</h4>
                                        <p class="mt-1 line-clamp-2 text-xs text-slate-500">{{ $announcement->body }}</p>
                                        <div class="mt-2 flex flex-wrap items-center gap-3 text-[11px] text-slate-400">
                                            <span><i class="bi bi-people me-1"></i>{{ __($announcement->audienceLabel()) }}</span>
                                            <span><i class="bi bi-send me-1"></i>{{ number_format($audienceCounts[$announcement->id] ?? 0) }} {{ __('recipients') }}</span>
                                            @if($announcement->status === 'published')
                                                <span><i class="bi bi-eye me-1"></i>{{ number_format($announcement->read_count ?? 0) }}/{{ number_format($announcement->deliveries_count ?? 0) }} {{ __('read') }}</span>
                                            @endif
                                        </div>
                                    </div>
                                    <div class="flex shrink-0 flex-wrap gap-2">
                                        @if($announcement->status === 'draft')
                                            <form method="POST" action="{{ route('platform.announcements.publish', $announcement) }}">
                                                @csrf
                                                <button type="submit" class="btn btn-sm btn-dark rounded-3" onclick="return confirm('{{ __('Publish this announcement to the selected tenants?') }}')">
                                                    <i class="bi bi-send me-1"></i> {{ __('Publish') }}
                                                </button>
                                            </form>
                                            <form method="POST" action="{{ route('platform.announcements.destroy', $announcement) }}">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-danger rounded-3" onclick="return confirm('{{ __('Delete this draft?') }}')">{{ __('Delete') }}</button>
                                            </form>
                                        @elseif($announcement->status === 'published')
                                            <form method="POST" action="{{ route('platform.announcements.archive', $announcement) }}">
                                                @csrf
                                                <button type="submit" class="btn btn-sm btn-outline-dark rounded-3">{{ __('Archive') }}</button>
                                            </form>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @empty
                            <div class="px-5 py-12 text-center text-sm text-slate-400">{{ __('No announcements match this filter.') }}</div>
                        @endforelse
                    </div>

                    @if($announcements->hasPages())
                        <div class="border-t border-slate-100 px-5 py-3">{{ $announcements->links() }}</div>
                    @endif
                </div>

                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <h3 class="mb-1 text-sm font-bold text-slate-800">{{ __('New announcement') }}</h3>
                    <p class="mb-4 text-[11px] text-slate-400">{{ __('Save a draft to review, or publish it immediately.') }}</p>
                    <form method="POST" action="{{ route('platform.announcements.store') }}" class="space-y-3">
                        @csrf
                        <div>
                            <label class="mb-1 block text-[11px] font-bold uppercase tracking-wider text-slate-400">{{ __('Title') }}</label>
                            <input name="title" value="{{ old('title') }}" required minlength="5" maxlength="160" class="form-control rounded-xl border-slate-200 text-sm" placeholder="{{ __('Short headline') }}">
                        </div>
                        <div>
                            <label class="mb-1 block text-[11px] font-bold uppercase tracking-wider text-slate-400">{{ __('Message') }}</label>
                            <textarea name="body" rows="5" required minlength="10" maxlength="5000" class="form-control rounded-xl border-slate-200 text-sm" placeholder="{{ __('What should tenants know?') }}">{{ old('body') }}</textarea>
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="mb-1 block text-[11px] font-bold uppercase tracking-wider text-slate-400">{{ __('Severity') }}</label>
                                <select name="severity" class="form-select rounded-xl border-slate-200 text-sm">
                                    @foreach(\App\Models\PlatformAnnouncement::SEVERITIES as $severity)
                                        <option value="{{ $severity }}" @selected(old('severity', 'info') === $severity)>{{ __(\App\Models\PlatformAnnouncement::severityLabelFor($severity)) }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="mb-1 block text-[11px] font-bold uppercase tracking-wider text-slate-400">{{ __('Audience') }}</label>
                                <select name="audience" id="announcement-audience" class="form-select rounded-xl border-slate-200 text-sm">
                                    @foreach(\App\Models\PlatformAnnouncement::AUDIENCES as $audience)
                                        <option value="{{ $audience }}" @selected(old('audience', 'all') === $audience)>{{ __(match($audience) { 'all' => 'All tenants', 'active' => 'Active subscribers', 'trialing' => 'Trials', 'at_risk' => 'At-risk accounts', default => 'Specific plan' }) }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div id="plan-field" class="{{ old('audience', 'all') === 'plan' ? '' : 'hidden' }}">
                            <label class="mb-1 block text-[11px] font-bold uppercase tracking-wider text-slate-400">{{ __('Plan') }}</label>
                            <select name="plan_id" class="form-select rounded-xl border-slate-200 text-sm">
                                <option value="">{{ __('Choose a plan') }}</option>
                                @foreach($plans as $plan)
                                    <option value="{{ $plan->id }}" @selected(old('plan_id') === (string) $plan->id)>{{ $plan->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="mb-1 block text-[11px] font-bold uppercase tracking-wider text-slate-400">{{ __('Expires at (optional)') }}</label>
                            <input type="datetime-local" name="expires_at" value="{{ old('expires_at') }}" class="form-control rounded-xl border-slate-200 text-sm">
                        </div>
                        <div class="flex gap-2 pt-2">
                            <button type="submit" name="action" value="draft" class="btn btn-outline-dark rounded-3">{{ __('Save draft') }}</button>
                            <button type="submit" name="action" value="publish" class="btn btn-dark rounded-3">{{ __('Save & publish') }}</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const audience = document.getElementById('announcement-audience');
            const planField = document.getElementById('plan-field');
            if (!audience || !planField) return;
            const sync = () => planField.classList.toggle('hidden', audience.value !== 'plan');
            audience.addEventListener('change', sync);
            sync();
        });
    </script>
</x-app-layout>
