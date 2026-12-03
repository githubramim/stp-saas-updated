<!DOCTYPE html>
<html lang="en" data-theme-default="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $exam->title }} - Instructions</title>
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
                    <span class="font-bold text-lg tracking-tight block leading-none">Exam Instructions</span>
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
        @if(session('error'))
            <div class="p-4 rounded-xl bg-rose-500/10 border border-rose-500/30 text-rose-300 text-sm">{{ session('error') }}</div>
        @endif

        <div class="rounded-2xl border border-slate-700/80 bg-slate-800/70 p-6 md:p-8 shadow-xl">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-bold text-white">{{ $exam->title }}</h1>
                    <p class="mt-1 text-sm text-slate-400">{{ $exam->course?->name ?? '—' }} · {{ $exam->batch?->name ?? '—' }}</p>
                </div>
                <span class="rounded-full bg-emerald-500/15 border border-emerald-500/40 px-3 py-1 text-xs font-bold uppercase text-emerald-300">Open for submission</span>
            </div>

            @if($exam->description)
                <p class="mt-5 whitespace-pre-line text-sm leading-relaxed text-slate-300">{{ $exam->description }}</p>
            @endif

            <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                @foreach([
                    ['Total Marks', $exam->total_marks],
                    ['Pass Marks', $exam->pass_marks],
                    ['Duration', ($exam->duration_minutes ?: 60).' minutes'],
                    ['Attempt', ($attempts + 1).' of '.($exam->attempt_limit ?: 1)],
                ] as $item)
                    <div class="rounded-xl border border-slate-700/70 bg-slate-900/50 p-4">
                        <p class="text-[10px] font-bold uppercase tracking-wider text-slate-500">{{ $item[0] }}</p>
                        <p class="mt-1 text-lg font-semibold text-white">{{ $item[1] }}</p>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="rounded-2xl border border-slate-700/80 bg-slate-800/70 p-6 md:p-8 shadow-xl">
            <h2 class="text-sm font-bold uppercase tracking-wide text-indigo-300">Before You Begin</h2>
            <ul class="mt-4 space-y-3 text-sm text-slate-300">
                <li class="flex gap-3"><span class="text-indigo-400">1.</span> The timer starts as soon as you click <strong class="text-white">Start Exam</strong> and cannot be paused.</li>
                <li class="flex gap-3"><span class="text-indigo-400">2.</span> Answers are saved automatically. You may leave questions marked for review and return to them.</li>
                <li class="flex gap-3"><span class="text-indigo-400">3.</span> Written answers may be typed or uploaded as a PDF/image (max 10 MB). MCQ selections are graded automatically.</li>
                <li class="flex gap-3"><span class="text-indigo-400">4.</span> @if($exam->auto_submit) The exam submits automatically when time expires. @else Submit your exam before the timer ends. @endif</li>
                <li class="flex gap-3"><span class="text-indigo-400">5.</span> @if($exam->allow_resume) An unfinished attempt can be resumed from My Exams. @else Once started, you must finish this attempt in one sitting. @endif</li>
                <li class="flex gap-3"><span class="text-indigo-400">6.</span> Results are shown only after the examiner publishes them. You have used <strong class="text-white">{{ $attempts }}</strong> of {{ $exam->attempt_limit ?: 1 }} permitted attempt(s).</li>
            </ul>

            @if($exam->instructions)
                <div class="mt-6 rounded-xl border border-slate-700/70 bg-slate-900/50 p-5">
                    <h3 class="text-xs font-bold uppercase tracking-wide text-slate-400">Additional Instructions</h3>
                    <div class="mt-2 whitespace-pre-line text-sm leading-relaxed text-slate-300">{{ $exam->instructions }}</div>
                </div>
            @endif

            <form method="POST" action="{{ route('portal.exams.start', $exam) }}" class="mt-8 flex flex-wrap items-center gap-4">
                @csrf
                <button type="submit" class="rounded-xl bg-indigo-600 px-6 py-3 text-sm font-semibold text-white transition hover:bg-indigo-500" onclick="return confirm('Start the exam now? The timer will begin immediately.')">
                    Start Exam
                </button>
                <a href="{{ route('portal.exams.index') }}" class="text-sm text-slate-400 hover:text-white">Cancel</a>
            </form>
        </div>
    </main>
</body>
</html>
