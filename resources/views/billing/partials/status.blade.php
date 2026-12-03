@php
    $tone = $subscription?->statusTone() ?? 'slate';
    $classes = [
        'sky' => 'bg-sky-50 text-sky-700 border-sky-200',
        'emerald' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
        'amber' => 'bg-amber-50 text-amber-700 border-amber-200',
        'rose' => 'bg-rose-50 text-rose-700 border-rose-200',
        'slate' => 'bg-slate-100 text-slate-600 border-slate-200',
    ][$tone] ?? 'bg-slate-100 text-slate-600 border-slate-200';
@endphp
<span class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-1 text-[11px] font-bold uppercase tracking-wide {{ $classes }}">
    <span class="h-1.5 w-1.5 rounded-full bg-current"></span>
    {{ $subscription?->statusLabel() ?? __('No plan') }}
</span>
