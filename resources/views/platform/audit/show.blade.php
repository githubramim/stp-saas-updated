@php
    $category = $log->category();
    $categories = (array) config('platform_audit.categories', []);
    $categoryLabel = __($categories[$category]['label'] ?? 'Other');
    $old = is_array($log->old_values) ? $log->old_values : [];
    $new = is_array($log->new_values) ? $log->new_values : [];
    $fields = array_values(array_unique(array_merge(array_keys($old), array_keys($new))));
    $render = static function ($value): string {
        if ($value === null) {
            return '—';
        }

        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }

        if (is_array($value) || is_object($value)) {
            return (string) json_encode($value, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }

        return (string) $value;
    };
@endphp

<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <a href="{{ route('platform.audit.index') }}" class="text-xs font-semibold text-indigo-600 hover:text-indigo-800">
                    <i class="bi bi-arrow-left me-1"></i> {{ __('Back to audit log') }}
                </a>
                <h2 class="mt-1 text-lg font-semibold leading-tight text-slate-800">{{ __($log->actionLabel()) }}</h2>
                <p class="text-xs text-slate-400">{{ $log->action }}</p>
            </div>
            <span class="inline-flex items-center gap-1.5 rounded-full border border-slate-200 bg-white px-3 py-1 text-[11px] font-bold text-slate-600">
                <i class="bi {{ $categories[$category]['icon'] ?? 'bi-activity' }}"></i> {{ $categoryLabel }}
            </span>
        </div>
    </x-slot>

    <div class="py-6 sm:py-8">
        <div class="mx-auto max-w-7xl px-3 sm:px-6 lg:px-8">
            @include('platform.partials.nav')

            <div class="mb-4 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs text-emerald-800">
                <i class="bi bi-lock-fill me-1"></i>
                {{ __('This audit record is immutable. It cannot be edited or deleted from the console.') }}
            </div>

            <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
                <div class="space-y-4 lg:col-span-2">
                    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                        <h3 class="mb-3 text-sm font-bold text-slate-800">{{ __('Event details') }}</h3>
                        <dl class="grid grid-cols-1 gap-3 text-xs sm:grid-cols-2">
                            <div>
                                <dt class="text-[11px] font-bold uppercase tracking-wider text-slate-400">{{ __('Time') }}</dt>
                                <dd class="mt-0.5 font-semibold text-slate-700">{{ \App\Support\DisplayTime::format($log->created_at) }}</dd>
                            </div>
                            <div>
                                <dt class="text-[11px] font-bold uppercase tracking-wider text-slate-400">{{ __('Category') }}</dt>
                                <dd class="mt-0.5 font-semibold text-slate-700">{{ $categoryLabel }}</dd>
                            </div>
                            <div>
                                <dt class="text-[11px] font-bold uppercase tracking-wider text-slate-400">{{ __('Actor') }}</dt>
                                <dd class="mt-0.5 font-semibold text-slate-700">{{ $log->actor_name ?: __('System') }}</dd>
                            </div>
                            <div>
                                <dt class="text-[11px] font-bold uppercase tracking-wider text-slate-400">{{ __('Actor email') }}</dt>
                                <dd class="mt-0.5 font-semibold text-slate-700">{{ $log->actor_email ?: '—' }}</dd>
                            </div>
                            <div>
                                <dt class="text-[11px] font-bold uppercase tracking-wider text-slate-400">{{ __('Actor role') }}</dt>
                                <dd class="mt-0.5 font-semibold text-slate-700">{{ $log->actor_role ? ucfirst($log->actor_role) : '—' }}</dd>
                            </div>
                            <div>
                                <dt class="text-[11px] font-bold uppercase tracking-wider text-slate-400">{{ __('Tenant') }}</dt>
                                <dd class="mt-0.5 font-semibold text-slate-700">
                                    {{ $log->institute?->name ?? ($log->institute_id ? '#'.$log->institute_id : '—') }}
                                </dd>
                            </div>
                            <div>
                                <dt class="text-[11px] font-bold uppercase tracking-wider text-slate-400">{{ __('Target') }}</dt>
                                <dd class="mt-0.5 font-semibold text-slate-700">
                                    {{ $log->target_type ? $log->target_type.' #'.$log->target_id : '—' }}
                                </dd>
                            </div>
                            <div>
                                <dt class="text-[11px] font-bold uppercase tracking-wider text-slate-400">{{ __('IP address') }}</dt>
                                <dd class="mt-0.5 font-semibold text-slate-700">{{ $log->ip_address ?: '—' }}</dd>
                            </div>
                            <div>
                                <dt class="text-[11px] font-bold uppercase tracking-wider text-slate-400">{{ __('Request ID') }}</dt>
                                <dd class="mt-0.5 break-all font-semibold text-slate-700">{{ $log->request_id ?: '—' }}</dd>
                            </div>
                            <div>
                                <dt class="text-[11px] font-bold uppercase tracking-wider text-slate-400">{{ __('User agent') }}</dt>
                                <dd class="mt-0.5 break-all font-semibold text-slate-700">{{ $log->user_agent ?: '—' }}</dd>
                            </div>
                        </dl>

                        @if($log->description)
                            <div class="mt-4 rounded-xl border border-slate-100 bg-slate-50 px-3 py-2 text-xs text-slate-600">
                                <span class="font-bold text-slate-700">{{ __('Description') }}:</span> {{ $log->description }}
                            </div>
                        @endif
                    </div>

                    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                        <h3 class="mb-3 text-sm font-bold text-slate-800">{{ __('Before / after') }}</h3>

                        @if($fields === [])
                            <p class="text-xs text-slate-400">{{ __('No before/after values were recorded.') }}</p>
                        @else
                            <div class="overflow-x-auto">
                                <table class="table table-sm mb-0 align-middle">
                                    <thead>
                                        <tr>
                                            <th>{{ __('Field') }}</th>
                                            <th>{{ __('Before') }}</th>
                                            <th>{{ __('After') }}</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($fields as $field)
                                            <tr>
                                                <td class="text-xs font-bold text-slate-700">{{ $field }}</td>
                                                <td class="whitespace-pre-wrap break-all text-xs text-slate-500">{{ $render($old[$field] ?? null) }}</td>
                                                <td class="whitespace-pre-wrap break-all text-xs text-slate-700">{{ $render($new[$field] ?? null) }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </div>
                </div>

                <div class="space-y-4">
                    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                        <h3 class="mb-3 text-sm font-bold text-slate-800">{{ __('Raw payload') }}</h3>
                        <div class="space-y-3">
                            <div>
                                <div class="mb-1 text-[11px] font-bold uppercase tracking-wider text-slate-400">{{ __('Old values') }}</div>
                                <pre class="max-h-64 overflow-auto rounded-xl bg-slate-900 p-3 text-[11px] leading-5 text-slate-100">{{ $old === [] ? '{}' : $render($old) }}</pre>
                            </div>
                            <div>
                                <div class="mb-1 text-[11px] font-bold uppercase tracking-wider text-slate-400">{{ __('New values') }}</div>
                                <pre class="max-h-64 overflow-auto rounded-xl bg-slate-900 p-3 text-[11px] leading-5 text-slate-100">{{ $new === [] ? '{}' : $render($new) }}</pre>
                            </div>
                        </div>
                    </div>

                    <div class="rounded-2xl border border-slate-200 bg-white p-5 text-xs text-slate-500 shadow-sm">
                        <div class="mb-1 font-bold text-slate-700">{{ __('Record ID') }}</div>
                        <div class="font-mono">#{{ $log->id }}</div>
                        <div class="mt-3 mb-1 font-bold text-slate-700">{{ __('Recorded at') }}</div>
                        <div>{{ \App\Support\DisplayTime::format($log->created_at) }}</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
