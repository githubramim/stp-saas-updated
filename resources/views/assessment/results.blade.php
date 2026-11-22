<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="text-lg font-semibold leading-tight text-slate-800">{{ __('Assessment Reports') }}</h2>
            <p class="text-xs text-slate-400">Attempt statistics, publication controls and result exports.</p>
        </div>
    </x-slot>

    <div class="py-6 sm:py-8">
        <div class="mx-auto max-w-7xl space-y-6 px-0 sm:px-6 lg:px-8">
            @if(session('success'))
                <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-700">{{ session('success') }}</div>
            @endif

            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                <form method="POST" action="{{ route('ui.set', 'assessment.results') }}" class="flex flex-wrap items-end gap-3">
                    @csrf
                    <div>
                        <label class="mb-1 block text-xs font-semibold uppercase text-slate-400">Exam</label>
                        <select name="exam_id" class="rounded-xl border-slate-300 text-sm">
                            <option value="">All Exams</option>
                            @foreach($allExams as $exam)
                                <option value="{{ $exam->id }}" @selected(request('exam_id') == $exam->id)>{{ $exam->title }}</option>
                            @endforeach
                        </select>
                    </div>
                    <button class="btn-solid-indigo">{{ __('Filter') }}</button>
                    <a href="{{ route('assessment.results') }}" class="btn-outline-gray">{{ __('Reset') }}</a>
                </form>
            </div>

            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[1000px] text-sm">
                        <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-400">
                            <tr>
                                <th class="p-3">Exam</th>
                                <th class="p-3">Status</th>
                                <th class="p-3 text-center">Attempts</th>
                                <th class="p-3 text-center">Results</th>
                                <th class="p-3 text-center">Pending</th>
                                <th class="p-3 text-center">Average %</th>
                                <th class="p-3 text-center">Pass Rate</th>
                                <th class="p-3">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                        @forelse($exams as $exam)
                            @php
                                $examAttempts = $exam->attempts()->get();
                                $pending = $examAttempts->filter(fn ($attempt) => $attempt->hasPendingManualEvaluation())->count();
                                $results = $exam->results()->where('is_absent', false)->get();
                                $passed = $results->filter(fn ($result) => $result->is_pass)->count();
                                $average = $results->isEmpty() ? 0 : $results->avg(fn ($result) => (float) $result->percentage);
                                $passRate = $results->isEmpty() ? 0 : ($passed / $results->count()) * 100;
                            @endphp
                            <tr class="border-b border-slate-100">
                                <td class="p-3">
                                    <p class="font-semibold text-slate-700">{{ $exam->title }}</p>
                                    <p class="text-xs text-slate-400">{{ $exam->batch?->name ?? '—' }} · {{ $exam->exam_date->format('d M Y') }}</p>
                                </td>
                                <td class="p-3"><span class="rounded-full bg-slate-100 px-2 py-1 text-xs uppercase text-slate-600">{{ $exam->status }}</span></td>
                                <td class="p-3 text-center">{{ $examAttempts->count() }}</td>
                                <td class="p-3 text-center">{{ $results->count() }}</td>
                                <td class="p-3 text-center">
                                    <span class="rounded-full px-2 py-1 text-xs font-semibold {{ $pending > 0 ? 'bg-amber-100 text-amber-700' : 'bg-emerald-100 text-emerald-700' }}">{{ $pending }}</span>
                                </td>
                                <td class="p-3 text-center">{{ number_format($average, 2) }}</td>
                                <td class="p-3 text-center">{{ number_format($passRate, 2) }}</td>
                                <td class="p-3">
                                    <div class="flex flex-wrap gap-2">
                                        <a href="{{ route('exams.results', $exam) }}" class="btn-outline-violet">Merit List</a>
                                        <a href="{{ route('assessment.results.csv', $exam) }}" class="btn-outline-emerald">CSV</a>
                                        @unless(Auth::user()->isTrainer())
                                            <form method="POST" action="{{ route('assessment.results.publish', $exam) }}" onsubmit="return confirm('Publish results for this exam?')">
                                                @csrf
                                                <button class="btn-solid-indigo">Publish</button>
                                            </form>
                                        @endunless
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="p-10 text-center text-sm text-slate-400">No exams found.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="border-t border-slate-100 px-5 py-4">@include('partials.clean-pagination', ['paginator' => $exams])</div>
            </div>
        </div>
    </div>
</x-app-layout>
