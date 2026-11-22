@php
    $selectedCorrect = (array) old('correct_options', $question?->correct_options ?? []);
    $type = old('question_type', $question?->question_type ?? 'mcq');
@endphp

<div class="grid gap-4 md:grid-cols-2">
    <div class="md:col-span-2">
        <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-400">Question <span class="text-rose-500">*</span></label>
        <textarea name="question" rows="3" maxlength="5000" required class="w-full rounded-xl border-slate-300 text-sm">{{ old('question', $question?->question) }}</textarea>
    </div>
    <div>
        <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-400">Question Type</label>
        <select name="question_type" class="w-full rounded-xl border-slate-300 text-sm">
            @foreach(['mcq', 'written', 'practical'] as $option)
                <option value="{{ $option }}" @selected($type === $option)>{{ ucfirst($option) }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-400">Difficulty</label>
        <select name="difficulty" class="w-full rounded-xl border-slate-300 text-sm">
            @foreach(['easy', 'medium', 'hard'] as $option)
                <option value="{{ $option }}" @selected(old('difficulty', $question?->difficulty ?? 'medium') === $option)>{{ ucfirst($option) }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-400">Course</label>
        <select name="course_id" class="w-full rounded-xl border-slate-300 text-sm">
            <option value="">—</option>
            @foreach($courses as $course)
                <option value="{{ $course->id }}" @selected(old('course_id', $question?->course_id) == $course->id)>{{ $course->name }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-400">Subject</label>
        <input type="text" name="subject" maxlength="100" value="{{ old('subject', $question?->subject) }}" class="w-full rounded-xl border-slate-300 text-sm">
    </div>
    <div>
        <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-400">Topic</label>
        <input type="text" name="topic" maxlength="100" value="{{ old('topic', $question?->topic) }}" class="w-full rounded-xl border-slate-300 text-sm">
    </div>
    <div>
        <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-400">Category</label>
        <input type="text" name="category" maxlength="100" value="{{ old('category', $question?->category) }}" class="w-full rounded-xl border-slate-300 text-sm">
    </div>
    <div>
        <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-400">Marks</label>
        <input type="number" step="0.25" min="0.25" max="1000" name="marks" required value="{{ old('marks', $question?->marks ?? 1) }}" class="w-full rounded-xl border-slate-300 text-sm">
    </div>
    <div>
        <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-400">Negative Marks</label>
        <input type="number" step="0.25" min="0" max="1000" name="negative_marks" value="{{ old('negative_marks', $question?->negative_marks ?? 0) }}" class="w-full rounded-xl border-slate-300 text-sm">
    </div>
</div>

<div class="mt-5 rounded-xl border border-slate-100 bg-slate-50/70 p-4">
    <p class="mb-3 text-xs font-bold uppercase tracking-wide text-slate-500">MCQ Options &amp; Answer Key</p>
    <div class="grid gap-3 md:grid-cols-2">
        @foreach(['a', 'b', 'c', 'd'] as $option)
            <div>
                <label class="mb-1 block text-[11px] font-semibold uppercase text-slate-400">Option {{ strtoupper($option) }}</label>
                <input type="text" name="option_{{ $option }}" maxlength="1000" value="{{ old('option_'.$option, $question?->{'option_'.$option}) }}" class="w-full rounded-xl border-slate-300 text-sm">
            </div>
        @endforeach
    </div>
    <div class="mt-4 grid gap-3 md:grid-cols-2">
        <div>
            <label class="mb-1 block text-[11px] font-semibold uppercase text-slate-400">Single Correct Answer</label>
            <select name="correct_option" class="w-full rounded-xl border-slate-300 text-sm">
                <option value="">—</option>
                @foreach(['a', 'b', 'c', 'd'] as $option)
                    <option value="{{ $option }}" @selected(old('correct_option', $question?->correct_option) === $option)>{{ strtoupper($option) }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="mb-1 block text-[11px] font-semibold uppercase text-slate-400">Multiple Correct Answers</label>
            <div class="flex gap-3 pt-2">
                @foreach(['a', 'b', 'c', 'd'] as $option)
                    <label class="flex items-center gap-1 text-sm text-slate-600">
                        <input type="checkbox" name="correct_options[]" value="{{ $option }}" @checked(in_array($option, $selectedCorrect, true)) class="rounded border-slate-300 text-indigo-600">
                        {{ strtoupper($option) }}
                    </label>
                @endforeach
            </div>
            <label class="mt-2 flex items-center gap-2 text-xs text-slate-500">
                <input type="checkbox" name="multiple_correct" value="1" @checked(old('multiple_correct', $question?->multiple_correct)) class="rounded border-slate-300 text-indigo-600">
                Enable multiple-correct scoring (exact set match)
            </label>
        </div>
    </div>
</div>

<div class="mt-4 grid gap-4 md:grid-cols-2">
    <div>
        <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-400">Reference File (optional)</label>
        <input type="file" name="reference_file" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx" class="text-sm">
        @if($question?->reference_file_path)
            <p class="mt-1 text-xs text-slate-400">A reference file is already attached.</p>
        @endif
    </div>
    <label class="flex items-center gap-2 pt-6 text-sm text-slate-600">
        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $question?->is_active ?? true)) class="rounded border-slate-300 text-indigo-600">
        Active (available for exams)
    </label>
</div>
