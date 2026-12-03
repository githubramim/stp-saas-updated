@php
    $usage = $usage ?? [];
@endphp

<div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">
    @foreach($usage as $metric)
        @php
            $bar = $metric['exceeded'] ? 'bg-rose-500' : ($metric['percent'] >= 80 ? 'bg-amber-500' : 'bg-indigo-500');
        @endphp
        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="flex items-start justify-between gap-2">
                <div>
                    <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">{{ $metric['label'] }}</div>
                    <div class="mt-1 text-xl font-black text-slate-800">
                        {{ number_format($metric['used']) }}
                        @if($metric['unlimited'])
                            <span class="text-xs font-semibold text-slate-400">/ ∞</span>
                        @else
                            <span class="text-xs font-semibold text-slate-400">/ {{ number_format($metric['limit']) }}</span>
                        @endif
                    </div>
                </div>
                <span class="flex h-8 w-8 items-center justify-center rounded-xl {{ $metric['exceeded'] ? 'bg-rose-50 text-rose-600' : 'bg-indigo-50 text-indigo-600' }}">
                    <i class="bi bi-graph-up-arrow"></i>
                </span>
            </div>

            <div class="mt-3 h-2 overflow-hidden rounded-full bg-slate-100">
                <div class="h-full rounded-full {{ $bar }}" style="width: {{ $metric['unlimited'] ? 100 : $metric['percent'] }}%"></div>
            </div>

            <div class="mt-2 flex items-center justify-between text-[11px] font-semibold">
                @if($metric['unlimited'])
                    <span class="text-slate-400">{{ __('Unlimited on this plan') }}</span>
                @elseif($metric['exceeded'])
                    <span class="text-rose-600">{{ __('Limit reached') }}</span>
                    <a href="{{ route('billing.plans') }}" class="text-indigo-600 hover:text-indigo-800">{{ __('Upgrade') }} →</a>
                @else
                    <span class="text-slate-400">{{ $metric['percent'] }}% {{ __('used') }}</span>
                    <span class="text-slate-500">{{ number_format($metric['remaining']) }} {{ __('left') }}</span>
                @endif
            </div>
        </div>
    @endforeach
</div>
