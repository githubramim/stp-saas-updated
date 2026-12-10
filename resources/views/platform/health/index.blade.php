<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-lg font-semibold leading-tight text-slate-800">{{ __('System health') }}</h2>
                <p class="text-xs text-slate-400">{{ __('Readiness probes, queue, scheduler and backup status for the platform.') }}</p>
            </div>
            @if(\App\Support\PlatformPermissions::allows(auth()->user(), 'platform.health.manage'))
                <div class="flex flex-wrap items-center gap-2">
                    @if($backupConfig['enabled'])
                        <form method="POST" action="{{ route('platform.health.backup') }}" class="m-0">
                            @csrf
                            <button type="submit" class="btn btn-dark rounded-3 btn-sm">
                                <i class="bi bi-database-add me-1"></i> {{ __('Run backup now') }}
                            </button>
                        </form>
                    @endif
                    <form method="POST" action="{{ route('platform.health.drill') }}" class="m-0">
                        @csrf
                        <button type="submit" class="btn btn-outline-dark rounded-3 btn-sm">
                            <i class="bi bi-shield-check me-1"></i> {{ __('Run restore drill') }}
                        </button>
                    </form>
                </div>
            @endif
        </div>
    </x-slot>

    @php
        $checkLabels = [
            'database' => __('Database'),
            'cache' => __('Cache'),
            'storage' => __('Storage'),
            'queue' => __('Queue'),
            'scheduler' => __('Scheduler'),
        ];
        $statusLabels = [
            'ok' => __('Healthy'),
            'warning' => __('Warning'),
            'fail' => __('Failing'),
            'degraded' => __('Degraded'),
        ];
        $checkTone = fn (string $status) => match ($status) {
            'ok' => 'border-emerald-200 bg-emerald-50 text-emerald-700',
            'warning' => 'border-amber-200 bg-amber-50 text-amber-700',
            default => 'border-rose-200 bg-rose-50 text-rose-700',
        };
        $overallTone = match ($health['status']) {
            'ok' => 'border-emerald-200 bg-emerald-50 text-emerald-800',
            'degraded' => 'border-amber-200 bg-amber-50 text-amber-800',
            default => 'border-rose-200 bg-rose-50 text-rose-800',
        };
        $drillTone = ($lastDrill['status'] ?? null) === 'passed'
            ? 'border-emerald-200 bg-emerald-50 text-emerald-700'
            : (($lastDrill['status'] ?? null) === 'failed'
                ? 'border-rose-200 bg-rose-50 text-rose-700'
                : 'border-slate-200 bg-slate-50 text-slate-500');
    @endphp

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
                    <i class="bi bi-exclamation-triangle-fill me-1"></i> {{ $errors->first() }}
                </div>
            @endif

            @unless($backupConfig['enabled'])
                <div class="mb-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs font-medium text-amber-800">
                    <i class="bi bi-pause-circle me-1"></i> {{ __('Database backups are disabled in this environment. The scheduled backup command will skip its run.') }}
                </div>
            @endunless

            <div class="mb-5 rounded-2xl border p-5 shadow-sm {{ $overallTone }}">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <span class="flex h-11 w-11 items-center justify-center rounded-2xl bg-white/70 text-xl">
                            <i class="bi {{ $health['status'] === 'ok' ? 'bi-check-circle-fill' : ($health['status'] === 'degraded' ? 'bi-exclamation-triangle-fill' : 'bi-x-octagon-fill') }}"></i>
                        </span>
                        <div>
                            <div class="text-sm font-black uppercase tracking-wider">{{ $statusLabels[$health['status']] ?? $health['status'] }}</div>
                            <div class="text-xs opacity-80">{{ __('Overall platform readiness') }}</div>
                        </div>
                    </div>
                    <div class="text-xs font-medium opacity-80">
                        <i class="bi bi-clock me-1"></i>
                        {{ \Illuminate\Support\Carbon::parse($health['timestamp'])->timezone(config('app.display_timezone', 'Asia/Dhaka'))->format('d M Y, H:i') }}
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-5">
                @foreach($checks as $name => $check)
                    <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-bold text-slate-700">{{ $checkLabels[$name] ?? __(str_replace('_', ' ', $name)) }}</span>
                            <span class="rounded-full border px-2 py-0.5 text-[10px] font-bold uppercase {{ $checkTone($check['status']) }}">
                                {{ $statusLabels[$check['status']] ?? $check['status'] }}
                            </span>
                        </div>
                        <p class="mt-2 break-words text-[11px] leading-relaxed text-slate-500">{{ $check['detail'] }}</p>
                    </div>
                @endforeach
            </div>

            <div class="mt-5 grid grid-cols-1 gap-5 xl:grid-cols-2">
                <div class="rounded-2xl border border-slate-200 bg-white shadow-sm">
                    <div class="border-b border-slate-100 px-5 py-4">
                        <h3 class="text-sm font-bold text-slate-800">{{ __('Queue & scheduler') }}</h3>
                        <p class="text-[11px] text-slate-400">{{ __('Pending work, failed jobs and the scheduler heartbeat.') }}</p>
                    </div>
                    <div class="grid grid-cols-2 gap-3 px-5 py-4 sm:grid-cols-4">
                        <div class="rounded-xl bg-slate-50 px-3 py-2">
                            <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">{{ __('Pending jobs') }}</div>
                            <div class="text-lg font-black text-slate-800">{{ number_format($queue['pending']) }}</div>
                        </div>
                        <div class="rounded-xl bg-slate-50 px-3 py-2">
                            <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">{{ __('Failed 24h') }}</div>
                            <div class="text-lg font-black {{ $queue['failed_24h'] > 0 ? 'text-rose-600' : 'text-slate-800' }}">{{ number_format($queue['failed_24h']) }}</div>
                        </div>
                        <div class="rounded-xl bg-slate-50 px-3 py-2">
                            <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">{{ __('Failed total') }}</div>
                            <div class="text-lg font-black text-slate-800">{{ number_format($queue['failed_total']) }}</div>
                        </div>
                        <div class="rounded-xl bg-slate-50 px-3 py-2">
                            <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">{{ __('Oldest pending') }}</div>
                            <div class="text-xs font-bold text-slate-700">
                                {{ $queue['oldest_pending_at'] ? \Illuminate\Support\Carbon::parse($queue['oldest_pending_at'])->timezone(config('app.display_timezone', 'Asia/Dhaka'))->diffForHumans() : __('None') }}
                            </div>
                        </div>
                    </div>

                    <div class="border-t border-slate-100 px-5 py-4">
                        <h4 class="mb-2 text-[11px] font-bold uppercase tracking-wider text-slate-400">{{ __('Recent failed jobs') }}</h4>
                        @forelse($queue['recent_failed'] as $job)
                            <div class="mb-2 rounded-lg border border-rose-100 bg-rose-50/60 px-3 py-2">
                                <div class="flex flex-wrap items-center justify-between gap-2 text-[10px] font-semibold text-rose-700">
                                    <span>{{ $job['connection'] }} / {{ $job['queue'] }}</span>
                                    <span>{{ $job['failed_at'] ? \Illuminate\Support\Carbon::parse($job['failed_at'])->timezone(config('app.display_timezone', 'Asia/Dhaka'))->diffForHumans() : '' }}</span>
                                </div>
                                <p class="mt-1 break-words text-[11px] text-slate-600">{{ $job['exception'] }}</p>
                            </div>
                        @empty
                            <p class="text-xs text-slate-400">{{ __('No recent failed jobs.') }}</p>
                        @endforelse
                    </div>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-white shadow-sm">
                    <div class="border-b border-slate-100 px-5 py-4">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <h3 class="text-sm font-bold text-slate-800">{{ __('Database backups') }}</h3>
                                <p class="text-[11px] text-slate-400">{{ __('Archives, retention and restore-drill evidence.') }}</p>
                            </div>
                            <span class="rounded-full border px-2.5 py-1 text-[10px] font-bold uppercase {{ $drillTone }}">
                                {{ __('Drill') }}: {{ $statusLabels[$lastDrill['status'] ?? ''] ?? __('Not run') }}
                            </span>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3 border-b border-slate-100 px-5 py-4 sm:grid-cols-4">
                        <div>
                            <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">{{ __('Disk') }}</div>
                            <div class="text-xs font-semibold text-slate-700">{{ $backupConfig['disk'] }}</div>
                        </div>
                        <div>
                            <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">{{ __('Path') }}</div>
                            <div class="truncate text-xs font-semibold text-slate-700">{{ $backupConfig['path'] }}</div>
                        </div>
                        <div>
                            <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">{{ __('Retention') }}</div>
                            <div class="text-xs font-semibold text-slate-700">{{ $backupConfig['retention_days'] }} {{ __('days') }}</div>
                        </div>
                        <div>
                            <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">{{ __('Archives') }}</div>
                            <div class="text-xs font-semibold text-slate-700">{{ $backups->count() }}</div>
                        </div>
                    </div>

                    <div class="border-b border-slate-100 px-5 py-3">
                        @if($lastDrill)
                            <div class="text-xs text-slate-600">
                                <span class="font-semibold">{{ __('Last drill') }}:</span>
                                {{ $statusLabels[$lastDrill['status']] ?? $lastDrill['status'] }}
                                @if(! empty($lastDrill['path']))
                                    · <span class="font-mono text-[10px]">{{ basename($lastDrill['path']) }}</span>
                                @endif
                                · {{ \Illuminate\Support\Carbon::parse($lastDrill['verified_at'])->timezone(config('app.display_timezone', 'Asia/Dhaka'))->diffForHumans() }}
                            </div>
                            @if(! empty($lastDrill['error']))
                                <p class="mt-1 break-words text-[11px] text-rose-600">{{ $lastDrill['error'] }}</p>
                            @endif
                        @else
                            <p class="text-xs text-slate-400">{{ __('No restore drill has been recorded yet.') }}</p>
                        @endif
                    </div>

                    <div class="overflow-x-auto">
                        <table class="table mb-0 align-middle">
                            <thead>
                                <tr>
                                    <th>{{ __('Archive') }}</th>
                                    <th>{{ __('Size') }}</th>
                                    <th>{{ __('Modified') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($backups as $backup)
                                    @php
                                        $sizeKb = $backup['bytes'] / 1024;
                                    @endphp
                                    <tr>
                                        <td class="font-mono text-[11px] text-slate-600">{{ basename($backup['path']) }}</td>
                                        <td class="text-xs text-slate-500">{{ $sizeKb >= 1024 ? number_format($sizeKb / 1024, 2).' MB' : number_format($sizeKb, 0).' KB' }}</td>
                                        <td class="text-xs text-slate-500">{{ \Illuminate\Support\Carbon::parse($backup['modified_at'])->timezone(config('app.display_timezone', 'Asia/Dhaka'))->diffForHumans() }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="3" class="py-8 text-center text-sm text-slate-400">{{ __('No backups found yet. Check the ops:backup schedule.') }}</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="mt-5 rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-100 px-5 py-4">
                    <h3 class="text-sm font-bold text-slate-800">{{ __('Runtime information') }}</h3>
                    <p class="text-[11px] text-slate-400">{{ __('The environment this platform is currently serving traffic from.') }}</p>
                </div>
                @php
                    $runtimeLabels = [
                        'environment' => __('Environment'),
                        'debug' => __('Debug mode'),
                        'laravel' => __('Laravel'),
                        'php' => __('PHP'),
                        'timezone' => __('Storage timezone'),
                        'display_timezone' => __('Display timezone'),
                        'database' => __('Database driver'),
                        'cache' => __('Cache driver'),
                        'queue' => __('Queue driver'),
                        'filesystem' => __('Filesystem disk'),
                        'url' => __('Application URL'),
                    ];
                @endphp
                <div class="grid grid-cols-1 gap-x-8 gap-y-2 px-5 py-4 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach($runtime as $key => $value)
                        <div class="flex items-center justify-between gap-3 border-b border-slate-100 py-1.5 text-xs">
                            <span class="font-semibold text-slate-500">{{ $runtimeLabels[$key] ?? __(str_replace('_', ' ', $key)) }}</span>
                            <span class="truncate text-end font-medium text-slate-700">
                                @if(is_bool($value))
                                    {{ $value ? __('On') : __('Off') }}
                                @else
                                    {{ $value }}
                                @endif
                            </span>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
