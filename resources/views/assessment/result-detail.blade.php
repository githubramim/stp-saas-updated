<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-lg font-semibold leading-tight text-slate-800">{{ __('Attempt Result') }}</h2>
                <p class="text-xs text-slate-400">{{ $attempt->student->name_en }} · {{ $attempt->exam->title }} · Attempt #{{ $attempt->attempt_number }}</p>
            </div>
            <a href="{{ route('assessment.results') }}" class="btn-outline-gray">{{ __('Back to Reports') }}</a>
        </div>
    </x-slot>

    <div class="py-6 sm:py-8">
        <div class="mx-auto max-w-6xl space-y-6 px-0 sm:px-6 lg:px-8">
            <div class="grid gap-4 sm:grid-cols-3 lg:grid-cols-6">
                @foreach([
                    ['Total', $attempt->total_marks],
                    ['Auto', $attempt->auto_score],
                    ['Manual', $attempt->manual_score],
                    ['Obtained', $attempt->obtained_marks],
                    ['Percentage', ($attempt->result?->percentage ?? 0).'%'],
                    ['Result', $attempt->is_pass ? 'Pass' : 'Fail'],
                ] as $item)
                    <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                        <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">{{ $item[0] }}</p>
                        <p class="mt-1 text-lg font-semibold {{ $item[0] === 'Result' ? ($attempt->is_pass ? 'text-emerald-600' : 'text-rose-600') : 'text-slate-700' }}">{{ $item[1] }}</p>
                    </div>
                @endforeach
            </div>

            @if($attempt->feedback)
                <div class="rounded-2xl border border-indigo-100 bg-indigo-50 p-4 text-sm text-indigo-700">{{ $attempt->feedback }}</div>
            @endif

            <div class="space-y-4">
                @foreach($attempt->answers->sortBy('question_order') as $answer)
                    @php($question = $answer->question)
                    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">Question {{ $answer->question_order }}</p>
                                <p class="mt-1 text-sm font-medium text-slate-700">{{ $question->question }}</p>
                                <p class="mt-1 text-xs text-slate-400">{{ strtoupper($question->question_type) }} · {{ $question->marks }} marks</p>
                            </div>
                            <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-600">{{ $answer->marks_awarded }} awarded</span>
                        </div>

                        <div class="mt-4 grid gap-4 md:grid-cols-2">
                            <div>
                                <p class="text-xs font-bold uppercase tracking-wide text-slate-500">Student Answer</p>
                                <p class="mt-1 whitespace-pre-line text-sm text-slate-600">{{ $answer->displayAnswer() ?: '—' }}</p>
                                @if($answer->file_path)
                                    <a href="{{ route('assessment.answer.file', $answer) }}" target="_blank" class="mt-2 inline-block text-sm font-semibold text-indigo-600">View uploaded file</a>
                                @endif
                            </div>
                            <div>
                                <p class="text-xs font-bold uppercase tracking-wide text-slate-500">Evaluation</p>
                                <p class="mt-1 text-sm text-slate-600">Correct: {{ $question?->isAutoGradable() ? ($answer->is_correct ? 'Yes' : 'No') : 'Manual evaluation' }}</p>
                                @if($question?->isMcq())
                                    <p class="mt-1 text-xs text-slate-400">Key: {{ implode(', ', array_map('strtoupper', $question->correctOptionKeys())) }}</p>
                                @elseif($question?->correct_answer)
                                    <p class="mt-1 text-xs text-slate-400">Expected: {{ $question->correct_answer }}</p>
                                @endif
                                @if($answer->feedback)
                                    <p class="mt-2 text-sm text-slate-500">Feedback: {{ $answer->feedback }}</p>
                                @endif
                            </div>
                        </div>

                        @if($answer->criterionGrades->isNotEmpty())
                            <div class="mt-4 border-t border-slate-100 pt-4">
                                <p class="mb-2 text-xs font-bold uppercase tracking-wide text-slate-500">Criteria</p>
                                <div class="divide-y divide-slate-100">
                                    @foreach($answer->criterionGrades as $grade)
                                        <div class="flex justify-between py-1 text-sm">
                                            <span class="text-slate-600">{{ $grade->criterion->title }}</span>
                                            <span class="font-semibold text-slate-700">{{ $grade->marks }} / {{ $grade->criterion->marks }}</span>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</x-app-layout>
