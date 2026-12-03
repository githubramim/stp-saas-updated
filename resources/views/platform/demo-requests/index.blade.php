<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-lg font-semibold leading-tight text-slate-800">{{ __('Demo requests') }}</h2>
                <p class="text-xs text-slate-400">{{ __('Leads from the public website, newest first.') }}</p>
            </div>
            <a href="{{ route('platform.dashboard') }}" class="btn btn-outline-dark rounded-3">
                <i class="bi bi-speedometer2 me-1"></i> {{ __('Revenue dashboard') }}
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

            <div class="mb-4 flex flex-wrap gap-2">
                <a href="{{ route('platform.demo-requests.index') }}"
                   class="inline-flex items-center gap-2 rounded-xl px-3 py-2 text-xs font-bold uppercase tracking-wider {{ $status === '' ? 'bg-slate-900 text-white' : 'border border-slate-200 bg-white text-slate-600' }}">
                    {{ __('All') }}
                </a>
                @foreach(['new' => 'New', 'contacted' => 'Contacted', 'closed' => 'Closed'] as $key => $label)
                    <a href="{{ route('platform.demo-requests.index', ['status' => $key]) }}"
                       class="inline-flex items-center gap-2 rounded-xl px-3 py-2 text-xs font-bold uppercase tracking-wider {{ $status === $key ? 'bg-slate-900 text-white' : 'border border-slate-200 bg-white text-slate-600' }}">
                        {{ __($label) }} <span class="rounded-full bg-slate-100 px-1.5 text-[10px] text-slate-500">{{ $counts[$key] ?? 0 }}</span>
                    </a>
                @endforeach
            </div>

            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-slate-100 bg-slate-50 text-[11px] uppercase tracking-wider text-slate-400">
                            <tr>
                                <th class="px-4 py-3">{{ __('Contact') }}</th>
                                <th class="px-4 py-3">{{ __('Institute') }}</th>
                                <th class="px-4 py-3">{{ __('Message') }}</th>
                                <th class="px-4 py-3">{{ __('Received') }}</th>
                                <th class="px-4 py-3">{{ __('Status') }}</th>
                                <th class="px-4 py-3 text-right">{{ __('Action') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($requests as $demo)
                                <tr class="align-top">
                                    <td class="px-4 py-3">
                                        <div class="font-semibold text-slate-800">{{ $demo->name }}</div>
                                        <a href="mailto:{{ $demo->email }}" class="text-xs text-indigo-600 hover:underline">{{ $demo->email }}</a>
                                        <div class="text-xs text-slate-400">{{ $demo->phone ?: '—' }}</div>
                                        <div class="text-xs text-slate-400">{{ $demo->role ?: '—' }}</div>
                                    </td>
                                    <td class="px-4 py-3 text-xs font-medium text-slate-700">{{ $demo->institute_name }}</td>
                                    <td class="px-4 py-3 text-xs text-slate-500">
                                        <div class="max-w-xs whitespace-pre-line">{{ $demo->message ?: '—' }}</div>
                                    </td>
                                    <td class="px-4 py-3 text-xs text-slate-500">{{ $demo->created_at?->format('d M Y, H:i') }}</td>
                                    <td class="px-4 py-3">
                                        <span class="inline-flex rounded-full px-2.5 py-1 text-[10px] font-bold uppercase
                                            {{ $demo->status === 'new' ? 'bg-sky-50 text-sky-700' : ($demo->status === 'contacted' ? 'bg-amber-50 text-amber-700' : 'bg-slate-100 text-slate-600') }}">
                                            {{ __(ucfirst($demo->status)) }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 text-right">
                                        @if($demo->status !== 'contacted')
                                            <form method="POST" action="{{ route('platform.demo-requests.contacted', $demo) }}">
                                                @csrf
                                                <button type="submit" class="btn btn-sm btn-outline-primary rounded-3">
                                                    <i class="bi bi-check2 me-1"></i> {{ __('Mark contacted') }}
                                                </button>
                                            </form>
                                        @else
                                            <span class="text-xs text-slate-400">{{ $demo->contacted_at?->format('d M Y') }}</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-4 py-10 text-center text-sm text-slate-400">{{ __('No demo requests yet.') }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($requests->hasPages())
                    <div class="border-t border-slate-100 px-4 py-3">{{ $requests->links() }}</div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
