<!DOCTYPE html>
<html lang="en" data-theme-default="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $exam->title }} - In Progress</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @include('partials.theme-init')
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        .q-panel { display: none; }
        .q-panel.active { display: block; }
        .palette-btn { width: 38px; height: 38px; border-radius: 10px; border: 1px solid #334155; background: #1e293b; color: #94a3b8; font-size: 12px; font-weight: 700; transition: all .15s; }
        html:not(.dark) .palette-btn { border-color: #cbd5e1; background: #f1f5f9; color: #475569; }
        .palette-btn.answered { background: #0f766e; border-color: #14b8a6; color: #fff; }
        .palette-btn.reviewed { background: #b45309; border-color: #f59e0b; color: #fff; }
        .palette-btn.current { outline: 2px solid #818cf8; outline-offset: 2px; color: #fff; }
        .save-dot { width: 8px; height: 8px; border-radius: 50%; background: #64748b; display: inline-block; margin-right: 6px; }
        .save-dot.saved { background: #34d399; }
        .save-dot.saving { background: #fbbf24; }
        .save-dot.failed { background: #fb7185; }
    </style>
</head>
<body class="theme-brand font-sans antialiased bg-slate-900 text-slate-100 min-h-screen" x-data="examSession({{ (int) $remaining }})" x-init="startTimer()">
    <header class="border-b border-slate-800 bg-slate-950/90 backdrop-blur sticky top-0 z-50 py-3 px-6">
        <div class="max-w-7xl mx-auto flex flex-wrap justify-between items-center gap-3">
            <div class="flex items-center space-x-3">
                <div class="w-9 h-9 rounded-xl bg-indigo-600 flex items-center justify-center font-bold text-white">STP</div>
                <div>
                    <span class="font-bold text-sm tracking-tight block leading-none">{{ $exam->title }}</span>
                    <span class="text-xs text-slate-400 font-mono">{{ $student->reference_no }} · Attempt #{{ $attempt->attempt_number }}</span>
                </div>
            </div>
            <div class="flex items-center gap-3">
                <x-theme-toggle variant="dark" />
                <div class="rounded-xl border px-4 py-2 text-center" :class="seconds <= 60 ? 'border-rose-500/60 bg-rose-500/10' : 'border-slate-700 bg-slate-800/70'">
                    <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Time Remaining</p>
                    <p class="font-mono text-lg font-bold" :class="seconds <= 60 ? 'text-rose-300' : 'text-white'" x-text="clock"></p>
                </div>
                <button type="button" @click="confirmSubmit()" class="rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-emerald-500">
                    Submit Exam
                </button>
            </div>
        </div>
    </header>

    <main class="max-w-7xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-700/70 bg-slate-800/60 px-4 py-3">
            <div class="text-xs text-slate-400">
                <span class="save-dot" :class="saveState" x-show="true"></span>
                <span x-text="saveLabel">Answers save automatically as you work.</span>
            </div>
            <div class="flex items-center gap-3 text-xs">
                <span class="text-slate-400"><span class="inline-block w-3 h-3 rounded bg-teal-700 mr-1"></span> Answered</span>
                <span class="text-slate-400"><span class="inline-block w-3 h-3 rounded bg-amber-700 mr-1"></span> For review</span>
                <span class="text-slate-400">{{ count($questions) }} question(s)</span>
            </div>
        </div>

        @if($errors->any())
            <div class="mb-4 rounded-xl border border-rose-500/40 bg-rose-500/10 p-4 text-sm text-rose-300">
                {{ $errors->first() }}
            </div>
        @endif

        <div class="grid gap-6 lg:grid-cols-[260px,1fr]">
            <aside class="rounded-2xl border border-slate-700/80 bg-slate-800/70 p-4 shadow-xl lg:sticky lg:top-24 lg:self-start">
                <h2 class="mb-3 text-xs font-bold uppercase tracking-wide text-slate-400">Question Navigator</h2>
                <div class="flex flex-wrap gap-2">
                    @foreach($questions as $index => $question)
                        <button type="button"
                                class="palette-btn"
                                :class="{ 'current': current === {{ $index }}, 'answered': isAnswered({{ $index }}), 'reviewed': isReviewed({{ $index }}) }"
                                @click="goTo({{ $index }})"
                                aria-label="Question {{ $index + 1 }}">
                            {{ $index + 1 }}
                        </button>
                    @endforeach
                </div>
                <div class="mt-5 border-t border-slate-700/70 pt-4">
                    <button type="button" @click="goTo(current - 1)" :disabled="current === 0" class="mb-2 w-full rounded-lg bg-slate-700 px-3 py-2 text-xs font-semibold text-white disabled:opacity-40">← Previous</button>
                    <button type="button" @click="goTo(current + 1)" :disabled="current === {{ count($questions) - 1 }}" class="w-full rounded-lg bg-slate-700 px-3 py-2 text-xs font-semibold text-white disabled:opacity-40">Next →</button>
                </div>
            </aside>

            <section class="space-y-5">
                @foreach($questions as $index => $question)
                    <div class="q-panel rounded-2xl border border-slate-700/80 bg-slate-800/70 p-5 shadow-xl md:p-7 {{ $index === 0 ? 'active' : '' }}" data-panel="{{ $index }}">
                        <div class="flex flex-wrap items-start justify-between gap-3 border-b border-slate-700/70 pb-4">
                            <div>
                                <p class="text-xs font-bold uppercase tracking-wide text-indigo-300">Question {{ $index + 1 }} of {{ count($questions) }}</p>
                                <p class="mt-2 text-base font-medium leading-relaxed text-slate-100">{{ $question['question'] }}</p>
                                <p class="mt-2 text-xs text-slate-400">{{ strtoupper($question['type']) }} · {{ $question['marks'] }} mark(s) @if($question['type'] === 'mcq' && $question['negative_marks'] > 0) · −{{ $question['negative_marks'] }} for wrong answer @endif @if($question['multiple_correct']) · Select all that apply @endif</p>
                            </div>
                            <label class="flex items-center gap-2 rounded-lg border border-slate-600 bg-slate-900/60 px-3 py-2 text-xs text-slate-300">
                                <input type="checkbox" class="review-toggle rounded border-slate-500 text-amber-500" @checked($question['marked_for_review']) @change="saveAnswer({{ $index }})">
                                Mark for review
                            </label>
                        </div>

                        <div class="mt-5">
                            @if(in_array($question['type'], ['mcq','mcq_single','true_false']))
                                <div class="space-y-3" data-answer-block data-qtype="{{ $question['type'] }}">
                                    @foreach($question['options'] as $key => $text)
                                        <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-slate-700 bg-slate-900/50 p-4 transition hover:border-indigo-500/70">
                                            <input type="{{ $question['multiple_correct'] ? 'checkbox' : 'radio' }}"
                                                   name="q{{ $index }}_option"
                                                   value="{{ $key }}"
                                                   class="option-input mt-0.5 rounded border-slate-500 text-indigo-500"
                                                   @checked(in_array($key, $question['selected'], true))
                                                   @change="saveAnswer({{ $index }})">
                                            <span class="text-sm text-slate-200"><span class="mr-2 font-bold text-indigo-300">{{ strtoupper($key) }}.</span> {{ $text }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            @elseif($question['type'] === 'fill_in_blanks')
                                @php($blanks = data_get($question, 'answer_meta.blanks', []))
                                <div data-answer-block data-qtype="fill_in_blanks">
                                    <p class="mb-3 text-xs text-slate-400">Fill each blank. Your answers are auto-saved.</p>
                                    <div class="space-y-3">
                                        @foreach(($blanks ?: [1]) as $bi => $blank)
                                            @php($val = data_get($question, 'structured_answer.'.$bi, ''))
                                            <div>
                                                <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-400">Blank {{ $bi + 1 }}</label>
                                                <input type="text" class="blank-input w-full rounded-xl border-slate-600 bg-slate-900/60 p-3 text-sm text-slate-100" value="{{ is_array($val) ? '' : $val }}" @input="queueSave({{ $index }})">
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @elseif($question['type'] === 'matching')
                                @php($pairs = data_get($question, 'answer_meta.pairs', []))
                                @php($rights = collect($pairs)->pluck('right')->shuffle()->values()->all())
                                <div data-answer-block data-qtype="matching">
                                    <p class="mb-3 text-xs text-slate-400">Match each item on the left with the correct option.</p>
                                    <div class="space-y-3">
                                        @foreach($pairs as $pi => $pair)
                                            @php($selectedRight = data_get($question, 'structured_answer.'.$pair['left'], ''))
                                            <div class="grid gap-2 md:grid-cols-2 md:items-center rounded-xl border border-slate-700 bg-slate-900/40 p-3">
                                                <div class="text-sm text-slate-200">{{ $pi + 1 }}. {{ $pair['left'] }}</div>
                                                <select class="match-select rounded-xl border-slate-600 bg-slate-900/60 p-2 text-sm text-slate-100" data-left="{{ $pair['left'] }}" @change="saveAnswer({{ $index }})">
                                                    <option value="">Select match</option>
                                                    @foreach($rights as $right)
                                                        <option value="{{ $right }}" @selected($selectedRight === $right)>{{ $right }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @else
                                <div data-answer-block data-qtype="{{ $question['type'] }}">
                                    <label class="mb-2 block text-xs font-semibold uppercase tracking-wide text-slate-400">Your Answer</label>
                                    <textarea class="answer-text w-full rounded-xl border-slate-600 bg-slate-900/60 p-4 text-sm text-slate-100" rows="8" placeholder="Type your answer here…" @input="queueSave({{ $index }})">{{ $question['answer_text'] }}</textarea>
                                    @if(in_array($question['type'], ['descriptive','practical','written']))
                                    <div class="mt-4 rounded-xl border border-dashed border-slate-600 bg-slate-900/40 p-4">
                                        <label class="mb-2 block text-xs font-semibold uppercase tracking-wide text-slate-400">Or upload a PDF / image answer sheet (max 10 MB)</label>
                                        <input type="file" class="answer-file block w-full text-xs text-slate-400 file:mr-3 file:rounded-lg file:border-0 file:bg-indigo-600 file:px-4 file:py-2 file:text-xs file:font-semibold file:text-white" accept=".pdf,.jpg,.jpeg,.png" @change="saveAnswer({{ $index }})">
                                        @if($question['file_name'])
                                            <a href="{{ route('portal.exams.answer.file', $question['answer_id']) }}" target="_blank" class="mt-2 inline-block text-xs font-semibold text-indigo-300 hover:text-white">Current file: {{ $question['file_name'] }}</a>
                                        @endif
                                    </div>
                                    @endif
                                </div>
                            @endif
                        </div>

                        <div class="mt-6 flex flex-wrap items-center justify-between gap-3 border-t border-slate-700/70 pt-4">
                            <span class="text-xs text-slate-500" x-text="'Saved ' + (savedAt[{{ $index }}] || '—')"></span>
                            <div class="flex gap-2">
                                <button type="button" @click="goTo(current - 1)" :disabled="current === 0" class="rounded-lg bg-slate-700 px-4 py-2 text-xs font-semibold text-white disabled:opacity-40">Previous</button>
                                <button type="button" @click="goTo(current + 1)" :disabled="current === {{ count($questions) - 1 }}" class="rounded-lg bg-indigo-600 px-4 py-2 text-xs font-semibold text-white hover:bg-indigo-500 disabled:opacity-40">Next</button>
                            </div>
                        </div>
                    </div>
                @endforeach
            </section>
        </div>

        <form id="submitForm" method="POST" action="{{ route('portal.exams.submit', $attempt) }}" class="mt-8 flex justify-end">
            @csrf
            <button type="button" @click="confirmSubmit()" class="rounded-xl bg-emerald-600 px-6 py-3 text-sm font-semibold text-white transition hover:bg-emerald-500">Submit Exam</button>
        </form>
    </main>

    <script>
        const CSRF = document.querySelector('meta[name="csrf-token"]').content;
        const SAVE_URL = '{{ route('portal.exams.answer', [$attempt, '__Q__']) }}';
        const QUESTION_IDS = @json(collect($questions)->pluck('question_id'));
        const LAST_SAVED = @json(collect($questions)->pluck('question_id')->mapWithKeys(fn ($id, $i) => [$i => '']));

        function examSession(remaining) {
            return {
                seconds: remaining,
                current: 0,
                saveState: '',
                saveLabel: 'Answers save automatically as you work.',
                savedAt: { ...LAST_SAVED },
                pending: {},
                timers: {},
                submitting: false,

                startTimer() {
                    const tick = setInterval(() => {
                        if (this.submitting) { clearInterval(tick); return; }
                        this.seconds--;
                        if (this.seconds <= 0) {
                            clearInterval(tick);
                            this.seconds = 0;
                            alert('Time is up. Your exam will be submitted automatically.');
                            this.submit(true);
                        }
                    }, 1000);
                    window.addEventListener('beforeunload', (event) => {
                        if (this.submitting || Object.keys(this.pending).length === 0) return;
                        event.preventDefault();
                        event.returnValue = '';
                    });
                },

                get clock() {
                    const hours = Math.floor(this.seconds / 3600);
                    const minutes = Math.floor((this.seconds % 3600) / 60);
                    const secs = this.seconds % 60;
                    const pad = (n) => String(n).padStart(2, '0');
                    return hours > 0 ? `${pad(hours)}:${pad(minutes)}:${pad(secs)}` : `${pad(minutes)}:${pad(secs)}`;
                },

                goTo(index) {
                    if (index < 0 || index >= {{ count($questions) }}) return;
                    this.flush(index);
                    this.current = index;
                    document.querySelectorAll('.q-panel').forEach((panel, i) => panel.classList.toggle('active', i === index));
                    window.scrollTo({ top: 0, behavior: 'smooth' });
                },

                isAnswered(index) {
                    const panel = document.querySelector(`[data-panel="${index}"]`);
                    if (! panel) return false;
                    const block = panel.querySelector('[data-answer-block]');
                    if (! block) return false;
                    if (block.querySelector('.option-input')) return [...block.querySelectorAll('.option-input')].some((i) => i.checked);
                    if (block.querySelector('.blank-input')) return [...block.querySelectorAll('.blank-input')].some((i) => i.value.trim() !== '');
                    if (block.querySelector('.match-select')) return [...block.querySelectorAll('.match-select')].every((i) => i.value.trim() !== '');
                    const text = block.querySelector('.answer-text');
                    const file = block.querySelector('.answer-file');
                    return (text && text.value.trim() !== '') || (file && file.files.length > 0);
                },

                isReviewed(index) {
                    const toggle = document.querySelector(`[data-panel="${index}"] .review-toggle`);
                    return toggle ? toggle.checked : false;
                },

                queueSave(index) {
                    this.pending[index] = true;
                    this.saveState = 'saving';
                    this.saveLabel = 'Saving answer…';
                    clearTimeout(this.timers[index]);
                    this.timers[index] = setTimeout(() => this.saveAnswer(index), 700);
                },

                flush(index) {
                    if (! this.pending[index]) return;
                    clearTimeout(this.timers[index]);
                    this.saveAnswer(index);
                },

                async saveAnswer(index) {
                    clearTimeout(this.timers[index]);
                    const url = SAVE_URL.replace('__Q__', QUESTION_IDS[index]);
                    const panel = document.querySelector(`[data-panel="${index}"]`);
                    if (! panel) return;

                    const data = new FormData();
                    data.append('_token', CSRF);
                    const review = panel.querySelector('.review-toggle');
                    if (review && review.checked) data.append('marked_for_review', '1');

                    const block = panel.querySelector('[data-answer-block]');
                    const qtype = block?.dataset.qtype;
                    if (block?.querySelector('.option-input')) {
                        [...block.querySelectorAll('.option-input:checked')].map((i) => i.value).forEach((v) => data.append('selected_options[]', v));
                    } else if (qtype === 'fill_in_blanks') {
                        [...block.querySelectorAll('.blank-input')].forEach((i) => data.append('selected_options[]', i.value));
                    } else if (qtype === 'matching') {
                        [...block.querySelectorAll('.match-select')].forEach((s) => { data.append(`selected_options[${s.dataset.left}]`, s.value); });
                    } else {
                        const text = block?.querySelector('.answer-text');
                        if (text) data.append('answer_text', text.value);
                        const file = block?.querySelector('.answer-file');
                        if (file && file.files.length > 0) data.append('file', file.files[0]);
                    }

                    this.saveState = 'saving';
                    this.saveLabel = 'Saving answer…';

                    try {
                        const response = await fetch(url, { method: 'POST', body: data, headers: { 'X-Requested-With': 'XMLHttpRequest' } });
                        if (! response.ok) throw new Error('Save failed');
                        const result = await response.json();
                        this.savedAt[index] = result.saved_at;
                        delete this.pending[index];
                        this.saveState = 'saved';
                        this.saveLabel = 'All answers saved.';
                    } catch (error) {
                        this.saveState = 'failed';
                        this.saveLabel = 'Could not save — retrying automatically.';
                        this.timers[index] = setTimeout(() => this.saveAnswer(index), 3000);
                    }
                },

                confirmSubmit() {
                    const unanswered = [];
                    for (let i = 0; i < {{ count($questions) }}; i++) {
                        if (! this.isAnswered(i)) unanswered.push(i + 1);
                    }
                    let message = 'Submit your exam? You cannot change answers after submission.';
                    if (unanswered.length) {
                        message = `You have ${unanswered.length} unanswered question(s): ${unanswered.join(', ')}.\n\nSubmit anyway?`;
                    }
                    if (confirm(message)) this.submit(false);
                },

                async submit(auto) {
                    if (this.submitting) return;
                    this.submitting = true;
                    this.saveLabel = auto ? 'Time expired — submitting…' : 'Submitting…';
                    await Promise.all(Object.keys(this.pending).map((index) => this.saveAnswer(index)));
                    document.getElementById('submitForm').submit();
                }
            };
        }
    </script>
</body>
</html>
