<!DOCTYPE html>
<html lang="en" data-theme-default="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Result - {{ $exam->title }}</title>
    @include('partials.theme-init')
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="theme-brand font-sans antialiased bg-slate-900 text-slate-100 min-h-screen">
    <header class="border-b border-slate-800 bg-slate-950/80 backdrop-blur sticky top-0 z-50 py-4 px-6">
        <div class="max-w-5xl mx-auto flex flex-wrap justify-between items-center gap-3">
            <div class="flex items-center space-x-3">
                <div class="w-10 h-10 rounded-xl bg-indigo-600 flex items-center justify-center font-bold text-xl text-white shadow-lg shadow-indigo-500/30">STP</div>
                <div>
                    <span class="font-bold text-lg tracking-tight block leading-none">Exam Result</span>
                    <span class="text-xs text-slate-400 font-mono">{{ $student->reference_no }}</span>
                </div>
            </div>
            <div class="flex items-center gap-2">
                <x-theme-toggle variant="dark" />
                <a href="{{ route('portal.exams.index') }}" class="text-xs text-slate-400 hover:text-white transition bg-slate-800 px-3 py-1.5 rounded-lg border border-slate-700">← My Exams</a>
            </div>
        </div>
    </header>

    <main class="max-w-5xl mx-auto py-8 px-4 sm:px-6 lg:px-8 space-y-6">
        @if(session('success'))
            <div class="p-4 rounded-xl bg-emerald-500/10 border border-emerald-500/30 text-emerald-300 text-sm">{{ session('success') }}</div>
        @endif

        <div class="rounded-2xl border border-slate-700/80 bg-slate-800/70 p-6 md:p-8 shadow-xl">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-bold text-white">{{ $exam->title }}</h1>
                    <p class="mt-1 text-sm text-slate-400">{{ $student->name }} · Attempt #{{ $attempt->attempt_number }} · Submitted {{ $attempt->submitted_at?->format('d M Y, h:i A') ?? '—' }}</p>
                </div>
                <span class="rounded-full px-4 py-1.5 text-sm font-bold uppercase {{ $attempt->is_pass ? 'bg-emerald-500/15 border border-emerald-500/40 text-emerald-300' : 'bg-rose-500/15 border border-rose-500/40 text-rose-300' }}">
                    {{ $attempt->is_pass ? 'Passed' : 'Not Passed' }}
                </span>
            </div>

            <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                @foreach([
                    ['Obtained Marks', $result->obtained_marks],
                    ['Total Marks', $result->total_marks],
                    ['Percentage', number_format((float) $result->percentage, 2).'%'],
                    ['Grade', $result->grade_letter ?: '—'],
                ] as $item)
                    <div class="rounded-xl border border-slate-700/70 bg-slate-900/50 p-4">
                        <p class="text-[10px] font-bold uppercase tracking-wider text-slate-500">{{ $item[0] }}</p>
                        <p class="mt-1 text-xl font-semibold text-white">{{ $item[1] }}</p>
                    </div>
                @endforeach
            </div>

            @if($result->feedback || $attempt->feedback)
                <div class="mt-6 rounded-xl border border-indigo-500/30 bg-indigo-500/10 p-4 text-sm text-indigo-200">
                    <p class="mb-1 text-xs font-bold uppercase tracking-wide text-indigo-300">Teacher Feedback</p>
                    <p class="whitespace-pre-line">{{ $result->feedback ?: $attempt->feedback }}</p>
                </div>
            @endif
        </div>

        <div class="rounded-2xl border border-slate-700/80 bg-slate-800/70 shadow-xl">
            <div class="border-b border-slate-700/70 px-5 py-4">
                <h2 class="text-sm font-bold uppercase tracking-wide text-slate-300">Question-wise Review</h2>
            </div>
            <div class="divide-y divide-slate-700/60">
                @foreach($answers as $answer)
                    @php($question = $answer->question)
                    <div class="p-5">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <p class="text-xs font-bold uppercase tracking-wide text-indigo-300">Question {{ $answer->question_order }}</p>
                                <p class="mt-1 text-sm font-medium text-slate-100">{{ $question?->question }}</p>
                                <p class="mt-1 text-xs text-slate-400">{{ strtoupper($question?->question_type ?? '') }} · {{ $question?->marks ?? 0 }} mark(s)</p>
                            </div>
                            <span class="rounded-full bg-slate-700/70 px-3 py-1 text-xs font-semibold text-slate-200">{{ $answer->marks_awarded }} / {{ $question?->marks ?? 0 }}</span>
                        </div>

                        <div class="mt-4 grid gap-4 md:grid-cols-2">
                            <div>
                                <p class="text-[10px] font-bold uppercase tracking-wide text-slate-500">Your Answer</p>
                                <p class="mt-1 whitespace-pre-line text-sm text-slate-300">{{ $answer->displayAnswer() ?: '—' }}</p>
                                @if($answer->file_path)
                                    <a href="{{ route('portal.exams.answer.file', $answer) }}" target="_blank" class="mt-2 inline-block text-xs font-semibold text-indigo-300 hover:text-white">View uploaded file</a>
                                @endif
                            </div>
                            <div>
                                <p class="text-[10px] font-bold uppercase tracking-wide text-slate-500">Evaluation</p>
                                @if($question?->isMcq())
                                    <p class="mt-1 text-sm {{ $answer->is_correct ? 'text-emerald-300' : 'text-rose-300' }}">{{ $answer->is_correct ? 'Correct answer' : 'Incorrect answer' }}</p>
                                    <p class="mt-1 text-xs text-slate-400">Correct option: {{ implode(', ', array_map('strtoupper', $question->correctOptionKeys())) }}</p>
                                @elseif($question?->isAutoGradable())
                                    <p class="mt-1 text-sm {{ $answer->is_correct ? 'text-emerald-300' : 'text-rose-300' }}">{{ $answer->is_correct ? 'Correct answer' : 'Incorrect answer' }}</p>
                                    @if($question->correct_answer)
                                        <p class="mt-1 text-xs text-slate-400">Correct answer: {{ $question->correct_answer }}</p>
                                    @endif
                                @else
                                    <p class="mt-1 text-sm text-slate-300">Evaluated by teacher</p>
                                    @if($question?->correct_answer)
                                        <p class="mt-1 text-xs text-slate-400">Model answer: {{ $question->correct_answer }}</p>
                                    @endif
                                @endif
                                @if($answer->feedback)
                                    <p class="mt-2 whitespace-pre-line text-xs text-slate-400">Feedback: {{ $answer->feedback }}</p>
                                @endif
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </main>
</body>
</html>
