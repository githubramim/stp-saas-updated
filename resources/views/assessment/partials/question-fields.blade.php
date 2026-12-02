@php
    $selectedCorrect = (array) old('correct_options', $question?->correct_options ?? []);
    $type = old('question_type', $question?->question_type ?? 'mcq_single');
    $tags = old('tags', is_array($question?->tags) ? implode(', ', $question->tags) : ($question?->tags ?? ''));
    $meta = old('answer_meta', $question?->answer_meta ?? []);
    if (is_string($meta)) { $decoded = json_decode($meta, true); $meta = is_array($decoded) ? $decoded : []; }
    $blanks = data_get($meta, 'blanks', []);
    $pairs = data_get($meta, 'pairs', [['left'=>'','right'=>''],['left'=>'','right'=>'']]);
@endphp

<div class="grid gap-4 md:grid-cols-2" x-data="{type:'{{ $type }}'}">
    <div class="md:col-span-2">
        <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-400">Question <span class="text-rose-500">*</span></label>
        <textarea name="question" rows="3" maxlength="5000" required class="w-full rounded-xl border-slate-300 text-sm">{{ old('question', $question?->question) }}</textarea>
    </div>
    <div>
        <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-400">Question Type</label>
        <select name="question_type" x-model="type" class="w-full rounded-xl border-slate-300 text-sm">
            @foreach(\App\Models\AssessmentQuestion::creatableTypes() as $value => $label)
                <option value="{{ $value }}" @selected($type === $value)>{{ $label }}</option>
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
                <option value="{{ $course->id }}" @selected((string) old('course_id', $question?->course_id) === (string) $course->id)>{{ $course->name }}</option>
            @endforeach
        </select>
    </div>
    <div><label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-400">Subject</label><input type="text" name="subject" maxlength="100" value="{{ old('subject', $question?->subject) }}" class="w-full rounded-xl border-slate-300 text-sm"></div>
    <div><label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-400">Module</label><input type="text" name="module_name" maxlength="150" value="{{ old('module_name', $question?->module_name) }}" class="w-full rounded-xl border-slate-300 text-sm"></div>
    <div><label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-400">Unit</label><input type="text" name="unit_name" maxlength="150" value="{{ old('unit_name', $question?->unit_name) }}" class="w-full rounded-xl border-slate-300 text-sm"></div>
    <div><label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-400">Topic / Chapter</label><input type="text" name="topic" maxlength="100" value="{{ old('topic', $question?->topic) }}" class="w-full rounded-xl border-slate-300 text-sm"></div>
    <div><label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-400">Competency</label><input type="text" name="competency" maxlength="255" value="{{ old('competency', $question?->competency) }}" class="w-full rounded-xl border-slate-300 text-sm"></div>
    <div><label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-400">Learning Outcome</label><input type="text" name="learning_outcome" maxlength="255" value="{{ old('learning_outcome', $question?->learning_outcome) }}" class="w-full rounded-xl border-slate-300 text-sm"></div>
    <div><label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-400">Category</label><input type="text" name="category" maxlength="100" value="{{ old('category', $question?->category) }}" class="w-full rounded-xl border-slate-300 text-sm"></div>
    <div><label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-400">Tags (comma separated)</label><input type="text" name="tags" value="{{ $tags }}" class="w-full rounded-xl border-slate-300 text-sm" placeholder="e.g. safety, module1"></div>
    <div><label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-400">Marks</label><input type="number" step="0.25" min="0.25" name="marks" required value="{{ old('marks', $question?->marks ?? 1) }}" class="w-full rounded-xl border-slate-300 text-sm"></div>
    <div><label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-400">Negative Marks</label><input type="number" step="0.25" min="0" name="negative_marks" value="{{ old('negative_marks', $question?->negative_marks ?? 0) }}" class="w-full rounded-xl border-slate-300 text-sm"></div>

    <div class="md:col-span-2 grid gap-4 md:grid-cols-2" x-show="['mcq_single','mcq','true_false'].includes(type)">
        <template x-if="type !== 'true_false'">
            <div class="md:col-span-2 grid gap-4 md:grid-cols-2">
                @foreach(['a', 'b', 'c', 'd'] as $option)
                    <div>
                        <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-400">Option {{ strtoupper($option) }}</label>
                        <input type="text" name="option_{{ $option }}" maxlength="1000" value="{{ old('option_'.$option, $question?->{'option_'.$option}) }}" class="w-full rounded-xl border-slate-300 text-sm">
                    </div>
                @endforeach
            </div>
        </template>
        <div>
            <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-400">Correct Option (single)</label>
            <select name="correct_option" class="w-full rounded-xl border-slate-300 text-sm">
                <option value="">—</option>
                @foreach(['a', 'b', 'c', 'd'] as $option)
                    <option value="{{ $option }}" @selected(old('correct_option', $question?->correct_option) === $option)>{{ strtoupper($option) }}</option>
                @endforeach
            </select>
        </div>
        <div x-show="type !== 'true_false'">
            <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-400">Correct Options (multi)</label>
            <select name="correct_options[]" multiple class="w-full rounded-xl border-slate-300 text-sm">
                @foreach(['a', 'b', 'c', 'd'] as $option)
                    <option value="{{ $option }}" @selected(in_array($option, $selectedCorrect, true))>{{ strtoupper($option) }}</option>
                @endforeach
            </select>
            <label class="mt-2 flex items-center gap-2 text-xs text-slate-500"><input type="checkbox" name="multiple_correct" value="1" @checked(old('multiple_correct', $question?->multiple_correct)) class="rounded border-slate-300 text-indigo-600">Multiple correct answers</label>
        </div>
    </div>

    <div class="md:col-span-2" x-show="['short_answer','descriptive','practical','written'].includes(type)">
        <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-400">Model Answer / Correct Answer</label>
        <textarea name="correct_answer" rows="3" maxlength="5000" class="w-full rounded-xl border-slate-300 text-sm">{{ old('correct_answer', $question?->correct_answer) }}</textarea>
    </div>

    <div class="md:col-span-2" x-show="type==='fill_in_blanks'">
        <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-400">Blank Answers (use | between blanks, || for alternates)</label>
        <input type="text" name="correct_answer" value="{{ old('correct_answer', $question?->correct_answer) }}" class="w-full rounded-xl border-slate-300 text-sm" placeholder="answer1|answer2||alt2">
        <p class="mt-1 text-[11px] text-slate-400">Example: <code>MVC|Blade</code>. Use <code>||</code> for accepted alternates in a blank.</p>
    </div>

    <div class="md:col-span-2" x-show="type==='matching'" x-data="{pairs: {{ \Illuminate\Support\Js::from(array_values($pairs)) }} }">
        <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-400">Matching Pairs</label>
        <template x-for="(pair, i) in pairs" :key="i">
            <div class="grid gap-2 md:grid-cols-[1fr,1fr,auto] mb-2">
                <input type="text" :name="`match_left[${i}]`" x-model="pair.left" class="rounded-xl border-slate-300 text-sm" placeholder="Left item">
                <input type="text" :name="`match_right[${i}]`" x-model="pair.right" class="rounded-xl border-slate-300 text-sm" placeholder="Right match">
                <button type="button" class="btn-outline-red" @click="pairs.splice(i,1)" x-show="pairs.length>2">Remove</button>
            </div>
        </template>
        <button type="button" class="btn-outline-indigo" @click="pairs.push({left:'',right:''})">+ Add Pair</button>
        <p class="mt-1 text-[11px] text-slate-400">Import/export also supports <code>left=>right; left2=>right2</code> in correct_answer.</p>
    </div>

    <div class="md:col-span-2">
        <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-400">Explanation</label>
        <textarea name="explanation" rows="2" maxlength="5000" class="w-full rounded-xl border-slate-300 text-sm">{{ old('explanation', $question?->explanation) }}</textarea>
    </div>
    <div>
        <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-400">Attachment (optional)</label>
        <input type="file" name="reference_file" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx" class="block w-full text-xs text-slate-500">
    </div>
    <label class="flex items-center gap-2 pt-6 text-sm text-slate-600">
        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $question?->is_active ?? true)) class="rounded border-slate-300 text-indigo-600">
        <span>Active in bank</span>
    </label>
</div>