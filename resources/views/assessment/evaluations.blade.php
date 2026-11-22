<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="text-lg font-semibold leading-tight text-slate-800">{{ __('Pending Evaluations') }}</h2>
            <p class="text-xs text-slate-400">Manual grading queue for written, descriptive and practical submissions.</p>
        </div>
    </x-slot>

    <div class="py-6 sm:py-8">
        <div class="mx-auto max-w-7xl space-y-6 px-0 sm:px-6 lg:px-8">
            @if(session('success'))
                <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-700">{{ session('success') }}</div>
            @endif

            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                <form method="POST" action="{{ route('ui.set', 'assessment.evaluations.index') }}" class="flex flex-wrap items-end gap-3">
                    @csrf
                    <div>
                        <label class="mb-1 block text-xs font-semibold uppercase text-slate-400">Exam</label>
                        <select name="exam_id" class="rounded-xl border-slate-300 text-sm">
                            <option value="">All Exams</option>
                            @foreach($exams as $exam)
                                <option value="{{ $exam->id }}" @selected(request('exam_id') == $exam->id)>{{ $exam->title }}</option>
                            @endforeach
                        </select>
                    </div>
                    <button class="btn-solid-indigo">{{ __('Filter') }}</button>
                    <a href="{{ route('assessment.evaluations.index') }}" class="btn-outline-gray">{{ __('Reset') }}</a>
                    <span class="ml-auto rounded-full bg-amber-100 px-3 py-1 text-xs font-semibold text-amber-700">{{ $pending }} pending on this page</span>
                </form>
            </div>

            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[850px] text-sm">
                        <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-400">
                            <tr>
                                <th class="p-3">Student</th>
                                <th class="p-3">Exam</th>
                                <th class="p-3">Attempt</th>
                                <th class="p-3">Submitted</th>
                                <th class="p-3">Marks</th>
                                <th class="p-3">Status</th>
                                <th class="p-3">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                        @forelse($attempts as $attempt)
                            @php($isPending = $attempt->hasPendingManualEvaluation())
                            <tr class="border-b border-slate-100">
                                <td class="p-3">
                                    <p class="font-medium text-slate-700">{{ $attempt->student->name_en }}</p>
                                    <p class="text-xs text-slate-400">{{ $attempt->student->reference_no }}</p>
                                </td>
                                <td class="p-3 text-slate-600">{{ $attempt->exam->title }}</td>
                                <td class="p-3 text-slate-500">#{{ $attempt->attempt_number }}</td>
                                <td class="p-3 text-slate-500">{{ $attempt->submitted_at?->format('d M Y, h:i A') ?? '—' }}</td>
                                <td class="p-3 text-slate-600">{{ $attempt->obtained_marks }} / {{ $attempt->total_marks }}</td>
                                <td class="p-3">
                                    <span class="rounded-full px-2 py-1 text-xs font-semibold {{ $isPending ? 'bg-amber-100 text-amber-700' : 'bg-emerald-100 text-emerald-700' }}">
                                        {{ $isPending ? 'Pending' : 'Graded' }}
                                    </span>
                                </td>
                                <td class="p-3">
                                    <a href="{{ route('assessment.evaluations.show', $attempt) }}" class="btn-outline-indigo">Evaluate</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="p-10 text-center text-sm text-slate-400">No submitted attempts found.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="border-t border-slate-100 px-5 py-4">@include('partials.clean-pagination', ['paginator' => $attempts])</div>
            </div>
        </div>
    </div>
</x-app-layout>
