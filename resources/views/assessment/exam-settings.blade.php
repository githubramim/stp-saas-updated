@php
    $criteriaJson = $exam->criteria
        ->map(fn ($criterion) => [
            'id' => $criterion->id,
            'exam_question_id' => $criterion->exam_question_id,
            'title' => $criterion->title,
            'marks' => $criterion->marks,
        ])
        ->values()
        ->toJson();
@endphp

<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-lg font-semibold leading-tight text-slate-800">{{ __('Assessment Settings') }}</h2>
                <p class="text-xs text-slate-400">{{ $exam->title }} · {{ $exam->batch?->name ?? '—' }}</p>
            </div>
            <a href="{{ route('exams.show', $exam) }}" class="btn-outline-gray">{{ __('Back to Exam') }}</a>
        </div>
    </x-slot>

    <div class="py-6 sm:py-8">
        <div class="mx-auto max-w-6xl space-y-6 px-0 sm:px-6 lg:px-8">
            @if(session('success'))
                <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-700">{{ session('success') }}</div>
            @endif
            @if($errors->any())
                <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
                    <ul class="list-disc pl-5">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('assessment.exam-settings.update', $exam) }}">
                @csrf
                @method('PUT')

                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <h3 class="mb-4 text-sm font-bold uppercase tracking-wide text-slate-500">Scheduling &amp; Availability</h3>
                    <div class="grid gap-4 md:grid-cols-2">
                        <div class="md:col-span-2">
                            <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-400">Description</label>
                            <textarea name="description" rows="2" maxlength="2000" class="w-full rounded-xl border-slate-300 text-sm">{{ old('description', $exam->description) }}</textarea>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-400">Category</label>
                            <input type="text" name="category" maxlength="100" value="{{ old('category', $exam->category) }}" class="w-full rounded-xl border-slate-300 text-sm">
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-400">Duration (minutes)</label>
                            <input type="number" name="duration_minutes" min="1" max="600" required value="{{ old('duration_minutes', $exam->duration_minutes ?: 60) }}" class="w-full rounded-xl border-slate-300 text-sm">
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-400">Starts At</label>
                            <input type="datetime-local" name="starts_at" value="{{ old('starts_at', $exam->starts_at?->format('Y-m-d\TH:i')) }}" class="w-full rounded-xl border-slate-300 text-sm">
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-400">Ends At</label>
                            <input type="datetime-local" name="ends_at" value="{{ old('ends_at', $exam->ends_at?->format('Y-m-d\TH:i')) }}" class="w-full rounded-xl border-slate-300 text-sm">
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-400">Attempt Limit</label>
                            <input type="number" name="attempt_limit" min="1" max="10" required value="{{ old('attempt_limit', $exam->attempt_limit ?: 1) }}" class="w-full rounded-xl border-slate-300 text-sm">
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-400">Exam-level Negative Marks</label>
                            <input type="number" step="0.25" min="0" name="negative_marks" value="{{ old('negative_marks', $exam->negative_marks) }}" class="w-full rounded-xl border-slate-300 text-sm">
                            <p class="mt-1 text-[11px] text-slate-400">Overrides per-question negative marks when greater than zero.</p>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-400">Result Release</label>
                            <select name="result_release" class="w-full rounded-xl border-slate-300 text-sm">
                                <option value="after_publish" @selected(old('result_release', $exam->result_release) === 'after_publish')>After exam publish</option>
                                <option value="immediate" @selected(old('result_release', $exam->result_release) === 'immediate')>Immediately after grading</option>
                                <option value="manual" @selected(old('result_release', $exam->result_release) === 'manual')>Manual publication only</option>
                            </select>
                        </div>
                    </div>

                    <div class="mt-5 grid gap-3 border-t border-slate-100 pt-5 sm:grid-cols-2 lg:grid-cols-5">
                        @foreach([
                            ['online_enabled', 'Online Attempts', $exam->online_enabled],
                            ['shuffle_questions', 'Shuffle Questions', $exam->shuffle_questions],
                            ['shuffle_options', 'Shuffle Options', $exam->shuffle_options],
                            ['allow_resume', 'Allow Resume', $exam->allow_resume],
                            ['auto_submit', 'Auto Submit', $exam->auto_submit],
                        ] as [$field, $label, $checked])
                            <label class="flex items-center gap-2 text-sm text-slate-600">
                                <input type="checkbox" name="{{ $field }}" value="1" @checked(old($field, $checked)) class="rounded border-slate-300 text-indigo-600">
                                <span>{{ $label }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm" x-data="criteriaRows({{ $criteriaJson }})">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-sm font-bold uppercase tracking-wide text-slate-500">Evaluation Criteria</h3>
                            <p class="mt-1 text-xs text-slate-400">Used for criterion-based practical and written grading.</p>
                        </div>
                        <button type="button" @click="add()" class="btn-outline-indigo">+ Add Criterion</button>
                    </div>

                    <template x-if="rows.length === 0">
                        <p class="py-6 text-center text-sm text-slate-400">No criteria configured. Manual per-question grading will be used.</p>
                    </template>

                    <div class="mt-4 space-y-3">
                        <template x-for="(row, index) in rows" :key="index">
                            <div class="grid gap-3 rounded-xl border border-slate-100 bg-slate-50/60 p-3 md:grid-cols-[2fr,2fr,1fr,auto]">
                                <input type="hidden" :name="`criteria[${index}][id]`" x-model="row.id">
                                <select :name="`criteria[${index}][question_id]`" x-model="row.exam_question_id" required class="rounded-xl border-slate-300 text-sm">
                                    <option value="">Select question</option>
                                    @foreach($exam->questions as $question)
                                        <option value="{{ $question->id }}">{{ Str::limit($question->question, 80) }}</option>
                                    @endforeach
                                </select>
                                <input type="text" :name="`criteria[${index}][title]`" x-model="row.title" placeholder="Criterion title" required class="rounded-xl border-slate-300 text-sm">
                                <input type="number" step="0.25" min="0.25" :name="`criteria[${index}][marks]`" x-model="row.marks" placeholder="Marks" required class="rounded-xl border-slate-300 text-sm">
                                <button type="button" @click="rows.splice(index, 1)" class="btn-outline-red">Remove</button>
                            </div>
                        </template>
                    </div>
                </div>

                <div class="mt-6 flex justify-end">
                    <button type="submit" class="btn-solid-indigo">{{ __('Save Assessment Settings') }}</button>
                </div>
            </form>

            <div class="grid gap-6 lg:grid-cols-2">
                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <h3 class="mb-4 text-sm font-bold uppercase tracking-wide text-slate-500">Add Questions From Bank</h3>
                    <form method="POST" action="{{ route('assessment.questions.attach', $exam) }}" class="space-y-3">
                        @csrf
                        <select name="question_ids[]" multiple required size="8" class="w-full rounded-xl border-slate-300 text-sm">
                            @foreach($questions as $question)
                                <option value="{{ $question->id }}">
                                    [{{ strtoupper($question->question_type) }}] {{ Str::limit($question->question, 100) }} — {{ $question->marks }} marks
                                </option>
                            @endforeach
                        </select>
                        <p class="text-xs text-slate-400">Hold Ctrl/Cmd to select multiple questions. Questions are copied into this exam and can be reused elsewhere.</p>
                        <button type="submit" class="btn-solid-emerald">{{ __('Add Selected Questions') }}</button>
                    </form>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <h3 class="mb-4 text-sm font-bold uppercase tracking-wide text-slate-500">Attached Questions ({{ $exam->questions->count() }})</h3>
                    @if($exam->questions->isEmpty())
                        <p class="py-6 text-center text-sm text-slate-400">No questions attached yet.</p>
                    @else
                        <div class="max-h-80 space-y-2 overflow-y-auto">
                            @foreach($exam->questions as $question)
                                <div class="flex items-start justify-between gap-3 rounded-xl border border-slate-100 p-3">
                                    <div>
                                        <p class="text-sm font-medium text-slate-700">{{ $question->question }}</p>
                                        <p class="text-xs text-slate-400">{{ strtoupper($question->question_type) }} · {{ $question->marks }} marks · {{ $question->criteria->count() }} criteria</p>
                                    </div>
                                    <form method="POST" action="{{ route('assessment.questions.detach', [$exam, $question]) }}" onsubmit="return confirm('Remove this question?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn-outline-red">{{ __('Remove') }}</button>
                                    </form>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
        <script>
            function criteriaRows(rows) {
                return {
                    rows,
                    add() {
                        this.rows.push({ id: '', exam_question_id: '', title: '', marks: 1 });
                    }
                };
            }
        </script>
    @endpush
</x-app-layout>
