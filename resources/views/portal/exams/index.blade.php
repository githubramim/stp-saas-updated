<!DOCTYPE html>
<html lang="en" data-theme-default="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Exams - Student Portal</title>
    @include('partials.theme-init')
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="theme-brand font-sans antialiased bg-slate-900 text-slate-100 min-h-screen">
    <header class="border-b border-slate-800 bg-slate-950/80 backdrop-blur sticky top-0 z-50 py-4 px-6">
        <div class="max-w-7xl mx-auto flex flex-wrap justify-between items-center gap-3">
            <div class="flex items-center space-x-3">
                <div class="w-10 h-10 rounded-xl bg-indigo-600 flex items-center justify-center font-bold text-xl text-white shadow-lg shadow-indigo-500/30">STP</div>
                <div>
                    <span class="font-bold text-lg tracking-tight block leading-none">My Exams</span>
                    <span class="text-xs text-slate-400 font-mono">{{ $student->reference_no }} · {{ $student->name }}</span>
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <x-theme-toggle variant="dark" />
                <a href="{{ route('portal.index') }}" class="text-xs text-indigo-300 hover:text-white transition bg-indigo-600/20 px-3 py-1.5 rounded-lg border border-indigo-500/40">Dashboard</a>
                <a href="{{ route('portal.index') }}" class="text-xs text-slate-400 hover:text-white transition bg-slate-800 px-3 py-1.5 rounded-lg border border-slate-700">Exit Portal</a>
            </div>
        </div>
    </header>

    <main class="max-w-7xl mx-auto py-8 px-4 sm:px-6 lg:px-8 space-y-8">
        @if(session('success'))
            <div class="p-4 rounded-xl bg-emerald-500/10 border border-emerald-500/30 text-emerald-300 text-sm">{{ session('success') }}</div>
        @endif
        @if(session('error'))
            <div class="p-4 rounded-xl bg-rose-500/10 border border-rose-500/30 text-rose-300 text-sm">{{ session('error') }}</div>
        @endif

        <section>
            <h2 class="text-lg font-bold text-white mb-1">Available Exams</h2>
            <p class="text-sm text-slate-400 mb-5">Exams assigned to your batch and currently open for submission.</p>

            @if($available->isEmpty())
                <div class="rounded-2xl border border-slate-700/80 bg-slate-800/60 p-10 text-center">
                    <i class="bi bi-inbox text-4xl text-slate-600"></i>
                    <p class="mt-3 text-sm text-slate-400">No exams are available right now. Please check again later.</p>
                </div>
            @else
                <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                    @foreach($available as $exam)
                        <div class="rounded-2xl border border-slate-700/80 bg-slate-800/70 p-5 shadow-xl">
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <h3 class="font-semibold text-white">{{ $exam->title }}</h3>
                                    <p class="mt-1 text-xs text-slate-400">{{ $exam->course?->name ?? '—' }} · {{ $exam->batch?->name ?? '—' }}</p>
                                </div>
                                <span class="shrink-0 rounded-full bg-emerald-500/15 border border-emerald-500/40 px-2 py-1 text-[10px] font-bold uppercase text-emerald-300">Open</span>
                            </div>
                            <dl class="mt-4 grid grid-cols-2 gap-3 text-xs">
                                <div><dt class="text-slate-500">Total Marks</dt><dd class="mt-0.5 font-semibold text-slate-200">{{ $exam->total_marks }}</dd></div>
                                <div><dt class="text-slate-500">Pass Marks</dt><dd class="mt-0.5 font-semibold text-slate-200">{{ $exam->pass_marks }}</dd></div>
                                <div><dt class="text-slate-500">Duration</dt><dd class="mt-0.5 font-semibold text-slate-200">{{ $exam->duration_minutes ?: 60 }} min</dd></div>
                                <div><dt class="text-slate-500">Attempts Allowed</dt><dd class="mt-0.5 font-semibold text-slate-200">{{ $exam->attempt_limit ?: 1 }}</dd></div>
                            </dl>
                            @if($exam->description)
                                <p class="mt-4 line-clamp-2 text-xs text-slate-400">{{ $exam->description }}</p>
                            @endif
                            <a href="{{ route('portal.exams.instructions', $exam) }}" class="mt-5 block w-full rounded-xl bg-indigo-600 px-4 py-2.5 text-center text-sm font-semibold text-white transition hover:bg-indigo-500">
                                View Instructions &amp; Start
                            </a>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>

        <section>
            <h2 class="text-lg font-bold text-white mb-1">My Attempts</h2>
            <p class="text-sm text-slate-400 mb-5">Your previous submissions and their publication state.</p>
            <div class="overflow-hidden rounded-2xl border border-slate-700/80 bg-slate-800/70">
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[720px] text-sm">
                        <thead class="bg-slate-900/60 text-left text-[11px] uppercase tracking-wide text-slate-400">
                            <tr>
                                <th class="px-4 py-3">Exam</th>
                                <th class="px-4 py-3">Attempt</th>
                                <th class="px-4 py-3">Submitted</th>
                                <th class="px-4 py-3 text-right">Marks</th>
                                <th class="px-4 py-3">Status</th>
                                <th class="px-4 py-3 text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-700/60">
                            @forelse($attempts as $attempt)
                                <tr>
                                    <td class="px-4 py-3">
                                        <p class="font-medium text-slate-200">{{ $attempt->exam?->title ?? '—' }}</p>
                                        <p class="text-xs text-slate-500">{{ $attempt->exam?->exam_date?->format('d M Y') }}</p>
                                    </td>
                                    <td class="px-4 py-3 text-slate-300">#{{ $attempt->attempt_number }}</td>
                                    <td class="px-4 py-3 text-slate-400">{{ $attempt->submitted_at?->format('d M Y, h:i A') ?? 'In progress' }}</td>
                                    <td class="px-4 py-3 text-right text-slate-200">{{ $attempt->obtained_marks }} / {{ $attempt->total_marks }}</td>
                                    <td class="px-4 py-3">
                                        @if($attempt->isInProgress())
                                            <span class="rounded-full bg-amber-500/15 border border-amber-500/40 px-2 py-1 text-[10px] font-bold uppercase text-amber-300">In Progress</span>
                                        @elseif(! $attempt->hasPendingManualEvaluation() && $attempt->result && $attempt->result->isPublishedForStudent())
                                            <span class="rounded-full bg-emerald-500/15 border border-emerald-500/40 px-2 py-1 text-[10px] font-bold uppercase text-emerald-300">Published</span>
                                        @else
                                            <span class="rounded-full bg-slate-600/30 border border-slate-500/40 px-2 py-1 text-[10px] font-bold uppercase text-slate-300">Awaiting Result</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-right">
                                        @if($attempt->isInProgress())
                                            <a href="{{ route('portal.exams.take', $attempt) }}" class="text-sm font-semibold text-indigo-300 hover:text-white">Resume</a>
                                        @elseif(! $attempt->hasPendingManualEvaluation() && $attempt->result && $attempt->result->isPublishedForStudent())
                                            <a href="{{ route('portal.exams.result', $attempt) }}" class="text-sm font-semibold text-emerald-300 hover:text-white">View Result</a>
                                        @else
                                            <span class="text-xs text-slate-500">—</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="px-4 py-10 text-center text-sm text-slate-400">You have not attempted any exams yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    </main>
</body>
</html>
