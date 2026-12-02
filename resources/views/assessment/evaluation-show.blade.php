<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-lg font-semibold leading-tight text-slate-800">{{ __('Evaluate Submission') }}</h2>
                <p class="text-xs text-slate-400">{{ $attempt->student->name_en }} · {{ $attempt->exam->title }} · Attempt #{{ $attempt->attempt_number }}</p>
            </div>
            <a href="{{ route('assessment.evaluations.index') }}" class="btn-outline-gray">{{ __('Back to Queue') }}</a>
        </div>
    </x-slot>

    <div class="py-6 sm:py-8">
        <div class="mx-auto max-w-6xl space-y-6 px-0 sm:px-6 lg:px-8">
            @if(session('success'))
                <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-700">{{ session('success') }}</div>
            @endif

            <div class="grid gap-4 sm:grid-cols-4">
                @foreach([
                    ['Started', $attempt->started_at?->format('d M, h:i A') ?? '—'],
                    ['Submitted', $attempt->submitted_at?->format('d M, h:i A') ?? '—'],
                    ['Auto Score', $attempt->auto_score],
                    ['Manual Score', $attempt->manual_score],
                ] as $item)
                    <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                        <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">{{ $item[0] }}</p>
                        <p class="mt-1 text-lg font-semibold text-slate-700">{{ $item[1] }}</p>
                    </div>
                @endforeach
            </div>

            <div class="space-y-5">
                @foreach($answers as $answer)
                    @php
                        $question = $answer->question;
                        $criteria = $criteriaByQuestion->get($question->id, collect());
                    @endphp
                    <div class="rounded-2xl border border-slate-200 bg-white shadow-sm">
                        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-4">
                            <div>
                                <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">Question {{ $answer->question_order }}</p>
                                <p class="mt-1 text-sm font-medium text-slate-700">{{ $question->question }}</p>
                                <p class="mt-1 text-xs text-slate-400">{{ strtoupper($question->question_type) }} · Maximum {{ $question->marks }} marks</p>
                            </div>
                            <span class="rounded-full px-2 py-1 text-xs font-semibold {{ $answer->manual_marks !== null ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700' }}">
                                {{ $answer->manual_marks !== null ? 'Graded: '.$answer->manual_marks : 'Pending' }}
                            </span>
                        </div>

                        <div class="grid gap-5 p-5 lg:grid-cols-2">
                            <div>
                                <h4 class="mb-2 text-xs font-bold uppercase tracking-wide text-slate-500">Student Response</h4>
                                <div class="min-h-24 whitespace-pre-line rounded-xl border border-slate-100 bg-slate-50/70 p-4 text-sm text-slate-600">
                                    {{ $answer->displayAnswer() ?: 'No written answer provided.' }}
                                </div>

                                @if($answer->file_path)
                                    <div class="mt-3 flex flex-wrap gap-2">
                                        <a href="{{ route('assessment.answer.file', $answer) }}" target="_blank" class="btn-outline-indigo">Preview File</a>
                                        <a href="{{ route('assessment.answer.download', $answer) }}" class="btn-outline-emerald">Download</a>
                                        <span class="self-center text-xs text-slate-400">{{ $answer->file_name }}</span>
                                    </div>
                                @endif
                            </div>

                            @if($question->isAutoGradable())
                                <div class="rounded-xl border border-slate-100 bg-slate-50/70 p-4">
                                    <h4 class="mb-2 text-xs font-bold uppercase tracking-wide text-slate-500">Auto-graded</h4>
                                    <p class="text-sm text-slate-600">Marks awarded: <strong>{{ $answer->marks_awarded }}</strong></p>
                                    <p class="mt-1 text-sm text-slate-600">Result: {{ $answer->is_correct ? 'Correct' : ($answer->is_correct === false ? 'Incorrect' : 'Not answered') }}</p>
                                    @if($question->correct_answer)<p class="mt-1 text-xs text-slate-400">Expected: {{ $question->correct_answer }}</p>@endif
                                </div>
                            @else
                                <div>
                                    <h4 class="mb-2 text-xs font-bold uppercase tracking-wide text-slate-500">Manual Grading</h4>
                                    <form method="POST" action="{{ route('assessment.evaluations.manual', [$attempt, $answer]) }}" class="space-y-3">
                                        @csrf
                                        <div class="grid gap-3 sm:grid-cols-2">
                                            <div>
                                                <label class="mb-1 block text-xs font-semibold uppercase text-slate-400">Marks (max {{ $question->marks }})</label>
                                                <input type="number" step="0.25" min="0" max="{{ $question->marks }}" name="marks" required value="{{ old('marks', $answer->manual_marks ?? 0) }}" class="w-full rounded-xl border-slate-300 text-sm">
                                            </div>
                                            <div>
                                                <label class="mb-1 block text-xs font-semibold uppercase text-slate-400">Existing Feedback</label>
                                                <p class="pt-2 text-xs text-slate-500">{{ $answer->feedback ?: '—' }}</p>
                                            </div>
                                        </div>
                                        <div>
                                            <label class="mb-1 block text-xs font-semibold uppercase text-slate-400">Feedback / Remarks</label>
                                            <textarea name="feedback" rows="3" maxlength="3000" class="w-full rounded-xl border-slate-300 text-sm">{{ old('feedback', $answer->feedback) }}</textarea>
                                        </div>
                                        <button class="btn-solid-indigo">Save Grade</button>
                                    </form>
                                </div>
                            @endif
                        </div>

                        @if($criteria->isNotEmpty())
                            <div class="border-t border-slate-100 p-5">
                                <h4 class="mb-3 text-xs font-bold uppercase tracking-wide text-slate-500">Criterion-based Grading</h4>
                                <div class="space-y-3">
                                    @foreach($criteria as $criterion)
                                        @php($grade = $attempt->criterionGrades->firstWhere('assessment_criterion_id', $criterion->id))
                                        <form method="POST" action="{{ route('assessment.evaluations.criterion', [$attempt, $criterion]) }}" class="grid gap-3 rounded-xl border border-slate-100 bg-slate-50/60 p-3 md:grid-cols-[2fr,1fr,2fr,auto]">
                                            @csrf
                                            <input type="hidden" name="answer_id" value="{{ $answer->id }}">
                                            <div class="self-center">
                                                <p class="text-sm font-medium text-slate-700">{{ $criterion->title }}</p>
                                                <p class="text-xs text-slate-400">Max {{ $criterion->marks }} marks</p>
                                            </div>
                                            <input type="number" step="0.25" min="0" max="{{ $criterion->marks }}" name="marks" required value="{{ old('marks', $grade?->marks ?? 0) }}" class="rounded-xl border-slate-300 text-sm">
                                            <input type="text" name="feedback" maxlength="3000" placeholder="Feedback" value="{{ old('feedback', $grade?->feedback) }}" class="rounded-xl border-slate-300 text-sm">
                                            <button class="btn-outline-indigo">Save</button>
                                        </form>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <h3 class="mb-3 text-sm font-bold uppercase tracking-wide text-slate-500">Grading History</h3>
                @if($attempt->grades->isEmpty())
                    <p class="text-sm text-slate-400">No manual grades recorded yet.</p>
                @else
                    <div class="divide-y divide-slate-100">
                        @foreach($attempt->grades->sortByDesc('created_at') as $grade)
                            <div class="flex items-start justify-between gap-4 py-2">
                                <div>
                                    <p class="text-sm text-slate-600">{{ str_replace('_', ' ', $grade->action) }} · {{ $grade->marks }} marks</p>
                                    <p class="text-xs text-slate-400">{{ $grade->grader?->name ?? 'System' }} · {{ $grade->created_at?->format('d M Y, h:i A') }}</p>
                                </div>
                                @if($grade->feedback)
                                    <p class="max-w-md text-right text-xs text-slate-500">{{ $grade->feedback }}</p>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
