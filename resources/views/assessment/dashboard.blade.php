<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-lg font-semibold leading-tight text-slate-800">{{ __('Assessment Dashboard') }}</h2>
                <p class="text-xs text-slate-400">MCQ, written and practical examination overview.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('assessment.question-bank.index') }}" class="btn-outline-indigo">{{ __('Question Bank') }}</a>
                <a href="{{ route('assessment.evaluations.index') }}" class="btn-outline-amber">{{ __('Pending Evaluations') }}</a>
                <a href="{{ route('exams.index') }}" class="btn-outline-gray">{{ __('Manage Exams') }}</a>
            </div>
        </div>
    </x-slot>

    <div class="py-6 sm:py-8">
        <div class="mx-auto max-w-7xl space-y-6 px-0 sm:px-6 lg:px-8">
            @if(session('success'))
                <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-700">{{ session('success') }}</div>
            @endif

            <div class="grid grid-cols-2 gap-4 md:grid-cols-4 xl:grid-cols-6">
                @foreach([
                    ['Total Exams', $stats['exams'], 'bi-journal-check', 'indigo'],
                    ['Published', $stats['published'], 'bi-send-check', 'emerald'],
                    ['Ongoing', $stats['ongoing'], 'bi-hourglass-split', 'amber'],
                    ['Completed', $stats['completed'], 'bi-check2-circle', 'sky'],
                    ['Participants', $stats['participants'], 'bi-people', 'violet'],
                    ['Pending Evaluations', $stats['pending'], 'bi-pencil-square', 'rose'],
                ] as $card)
                    <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                        <div class="flex items-center justify-between">
                            <span class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">{{ $card[0] }}</span>
                            <i class="bi {{ $card[2] }} text-{{ $card[3] }}-500"></i>
                        </div>
                        <div class="mt-2 text-2xl font-semibold text-slate-800">{{ $card[1] }}</div>
                    </div>
                @endforeach
            </div>

            <div class="grid grid-cols-1 gap-4 md:grid-cols-4">
                @foreach([
                    ['Average Score', number_format($stats['average'], 2).'%', 'sky'],
                    ['Passed', $stats['passed'], 'emerald'],
                    ['Failed', $stats['failed'], 'rose'],
                    ['Pass Rate', number_format($stats['pass_rate'], 2).'%', 'indigo'],
                ] as $card)
                    <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">{{ $card[0] }}</p>
                        <p class="mt-2 text-xl font-bold text-{{ $card[2] }}-600">{{ $card[1] }}</p>
                    </div>
                @endforeach
            </div>

            <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm lg:col-span-2">
                    <h3 class="mb-4 text-sm font-bold uppercase tracking-wide text-slate-500">Attempts Trend</h3>
                    <canvas id="assessmentTrend" height="110"></canvas>
                </div>
                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <h3 class="mb-4 text-sm font-bold uppercase tracking-wide text-slate-500">Pass / Fail</h3>
                    <canvas id="assessmentOutcome" height="220"></canvas>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                <div class="rounded-2xl border border-slate-200 bg-white shadow-sm">
                    <div class="border-b border-slate-100 px-5 py-4">
                        <h3 class="text-sm font-bold uppercase tracking-wide text-slate-500">Upcoming &amp; Active Exams</h3>
                    </div>
                    @if($upcoming->isEmpty())
                        <p class="px-5 py-10 text-center text-sm text-slate-400">No active or upcoming exams.</p>
                    @else
                        <div class="divide-y divide-slate-100">
                            @foreach($upcoming as $exam)
                                <div class="flex items-center justify-between gap-3 px-5 py-3">
                                    <div>
                                        <p class="text-sm font-semibold text-slate-700">{{ $exam->title }}</p>
                                        <p class="text-xs text-slate-400">{{ $exam->batch?->name ?? '—' }} · {{ $exam->windowStart()?->format('d M Y, h:i A') ?? '—' }}</p>
                                    </div>
                                    <a href="{{ route('assessment.exam-settings', $exam) }}" class="btn-outline-indigo">{{ __('Configure') }}</a>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

                <div class="rounded-2xl border border-slate-200 bg-white shadow-sm">
                    <div class="border-b border-slate-100 px-5 py-4">
                        <h3 class="text-sm font-bold uppercase tracking-wide text-slate-500">Recent Activity</h3>
                    </div>
                    @if($activities->isEmpty())
                        <p class="px-5 py-10 text-center text-sm text-slate-400">No assessment activity recorded yet.</p>
                    @else
                        <div class="divide-y divide-slate-100">
                            @foreach($activities as $activity)
                                <div class="px-5 py-3">
                                    <p class="text-sm font-medium text-slate-700">{{ str_replace(['exam.', 'question.'], '', $activity->action) }}</p>
                                    <p class="text-xs text-slate-400">
                                        {{ $activity->user?->name ?? 'Student portal' }} · {{ $activity->created_at?->diffForHumans() }}
                                    </p>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
        <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
        <script>
            new Chart(document.getElementById('assessmentTrend'), {
                type: 'bar',
                data: {
                    labels: @json($trend->pluck('label')),
                    datasets: [{
                        label: 'Attempts',
                        data: @json($trend->pluck('attempts')),
                        backgroundColor: 'rgba(99, 102, 241, 0.65)',
                        borderRadius: 8
                    }]
                },
                options: { responsive: true, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
            });

            new Chart(document.getElementById('assessmentOutcome'), {
                type: 'doughnut',
                data: {
                    labels: @json(collect($outcome)->pluck('label')),
                    datasets: [{
                        data: @json(collect($outcome)->pluck('value')),
                        backgroundColor: ['#10b981', '#f43f5e']
                    }]
                },
                options: { responsive: true, cutout: '68%' }
            });
        </script>
    @endpush
</x-app-layout>
