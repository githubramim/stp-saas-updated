<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-lg font-semibold leading-tight text-slate-800">{{ __('Question Bank') }}</h2>
                <p class="text-xs text-slate-400">Centralized reusable repository for assessment questions.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('assessment.question-bank.template') }}" class="btn-outline-gray">{{ __('Template') }}</a>
                <a href="{{ route('assessment.question-bank.export', request()->query()) }}" class="btn-outline-emerald">{{ __('Export Filtered') }}</a>
                <button type="button" class="btn-solid-indigo" data-bs-toggle="modal" data-bs-target="#createQuestionModal">{{ __('New Question') }}</button>
            </div>
        </div>
    </x-slot>

    <div class="py-6 sm:py-8">
        <div class="mx-auto max-w-7xl space-y-6 px-0 sm:px-6 lg:px-8">
            @if(session('success'))
                <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-700">{{ session('success') }}</div>
            @endif
            @if(session('error'))
                <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-700">{{ session('error') }}</div>
            @endif
            @if(session('import_summary'))
                @php($s = session('import_summary'))
                <div class="rounded-xl border border-indigo-200 bg-indigo-50 px-4 py-3 text-sm text-indigo-800">
                    <div class="font-semibold">Import summary</div>
                    <div>Total: {{ $s['total'] ?? 0 }} · Successful: {{ $s['success'] ?? 0 }} · Failed: {{ $s['failed'] ?? 0 }} · Duplicate: {{ $s['duplicate'] ?? 0 }}</div>
                </div>
            @endif
            @if(session('import_errors'))
                <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
                    <div class="font-semibold mb-1">Row-level errors</div>
                    <ul class="list-disc pl-5 max-h-48 overflow-auto">
                        @foreach(session('import_errors') as $err)<li>{{ $err }}</li>@endforeach
                    </ul>
                </div>
            @endif
            @if($errors->any())
                <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
                    <ul class="list-disc pl-5">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
                </div>
            @endif

            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-6">
                <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm"><p class="text-[11px] uppercase tracking-wide text-slate-400">Total Questions</p><p class="mt-1 text-2xl font-bold text-slate-800">{{ $stats['total'] }}</p></div>
                <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm"><p class="text-[11px] uppercase tracking-wide text-slate-400">MCQ / Choice</p><p class="mt-1 text-2xl font-bold text-indigo-600">{{ $stats['mcq'] }}</p></div>
                <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm"><p class="text-[11px] uppercase tracking-wide text-slate-400">Written / Manual</p><p class="mt-1 text-2xl font-bold text-emerald-600">{{ $stats['written'] }}</p></div>
                <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm"><p class="text-[11px] uppercase tracking-wide text-slate-400">Easy</p><p class="mt-1 text-2xl font-bold text-emerald-600">{{ $stats['easy'] }}</p></div>
                <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm"><p class="text-[11px] uppercase tracking-wide text-slate-400">Medium</p><p class="mt-1 text-2xl font-bold text-amber-600">{{ $stats['medium'] }}</p></div>
                <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm"><p class="text-[11px] uppercase tracking-wide text-slate-400">Hard</p><p class="mt-1 text-2xl font-bold text-rose-600">{{ $stats['hard'] }}</p></div>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <h3 class="mb-3 text-sm font-bold uppercase tracking-wide text-slate-500">Recently Added</h3>
                <div class="grid gap-2 md:grid-cols-2 xl:grid-cols-3">
                    @forelse($stats['recent'] as $rq)
                        <div class="rounded-xl border border-slate-100 bg-slate-50/70 p-3">
                            <div class="text-[11px] text-slate-400">{{ strtoupper($rq->question_type) }} · {{ ucfirst($rq->difficulty) }} · {{ $rq->created_at?->format('d M Y') }}</div>
                            <div class="text-sm font-medium text-slate-700">{{ \Illuminate\Support\Str::limit($rq->question, 90) }}</div>
                            <div class="text-[11px] text-slate-400">{{ $rq->course?->name ?? 'No course' }} @if($rq->creator) · {{ $rq->creator->name }} @endif</div>
                        </div>
                    @empty
                        <p class="text-sm text-slate-400">No questions yet.</p>
                    @endforelse
                </div>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="flex flex-wrap gap-3 items-end justify-between">
                    <form id="qbFilterForm" method="GET" class="grid flex-1 gap-3 md:grid-cols-7">
                        <div class="md:col-span-2">
                            <label class="mb-1 block text-[11px] font-semibold uppercase tracking-wide text-slate-400">Instant Search</label>
                            <input id="qbInstantSearch" type="text" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Question, subject, module, tag..." class="w-full rounded-xl border-slate-300 text-sm">
                        </div>
                        <div>
                            <label class="mb-1 block text-[11px] font-semibold uppercase tracking-wide text-slate-400">Type</label>
                            <select name="type" class="w-full rounded-xl border-slate-300 text-sm">
                                <option value="">All</option>
                                @foreach($types as $val => $label)<option value="{{ $val }}" @selected(($filters['type'] ?? '')===$val)>{{ $label }}</option>@endforeach
                            </select>
                        </div>
                        <div>
                            <label class="mb-1 block text-[11px] font-semibold uppercase tracking-wide text-slate-400">Difficulty</label>
                            <select name="difficulty" class="w-full rounded-xl border-slate-300 text-sm"><option value="">All</option>@foreach(['easy','medium','hard'] as $d)<option value="{{$d}}" @selected(($filters['difficulty'] ?? '')===$d)>{{ucfirst($d)}}</option>@endforeach</select>
                        </div>
                        <div>
                            <label class="mb-1 block text-[11px] font-semibold uppercase tracking-wide text-slate-400">Course</label>
                            <select name="course_id" class="w-full rounded-xl border-slate-300 text-sm"><option value="">All</option>@foreach($courses as $course)<option value="{{$course->id}}" @selected(($filters['course_id'] ?? '')==$course->id)>{{$course->name}}</option>@endforeach</select>
                        </div>
                        <div>
                            <label class="mb-1 block text-[11px] font-semibold uppercase tracking-wide text-slate-400">Tag</label>
                            <input list="qb-tags" name="tag" value="{{ $filters['tag'] ?? '' }}" class="w-full rounded-xl border-slate-300 text-sm" placeholder="Tag">
                            <datalist id="qb-tags">@foreach($tags as $tag)<option value="{{ $tag }}"></option>@endforeach</datalist>
                        </div>
                        <div>
                            <label class="mb-1 block text-[11px] font-semibold uppercase tracking-wide text-slate-400">Sort</label>
                            <select name="sort" class="w-full rounded-xl border-slate-300 text-sm">
                                @foreach(['created_at'=>'Recent','question'=>'Question','question_type'=>'Type','difficulty'=>'Difficulty','marks'=>'Marks'] as $k=>$v)
                                    <option value="{{$k}}" @selected(($filters['sort'] ?? 'created_at')===$k)>{{$v}}</option>
                                @endforeach
                            </select>
                            <select name="direction" class="mt-2 w-full rounded-xl border-slate-300 text-sm"><option value="desc" @selected(($filters['direction'] ?? 'desc')==='desc')>Desc</option><option value="asc" @selected(($filters['direction'] ?? '')==='asc')>Asc</option></select>
                        </div>
                        <div class="md:col-span-7 flex gap-2">
                            <button class="btn-solid-indigo" type="submit">Filter</button>
                            <a href="{{ route('assessment.question-bank.index') }}" class="btn-outline-gray">Reset</a>
                        </div>
                    </form>
                    <form method="POST" action="{{ route('assessment.question-bank.import') }}" enctype="multipart/form-data" class="flex flex-wrap items-end gap-2">
                        @csrf
                        <div>
                            <label class="mb-1 block text-[11px] font-semibold uppercase tracking-wide text-slate-400">Import (.xlsx/.xls/.csv)</label>
                            <input type="file" name="file" accept=".xlsx,.xls,.csv,.txt" required class="block text-xs text-slate-500">
                        </div>
                        <button type="submit" class="btn-outline-indigo">Import</button>
                    </form>
                </div>
            </div>

            <div class="overflow-x-auto rounded-2xl border border-slate-200 bg-white shadow-sm">
                <table class="min-w-full divide-y divide-slate-100" id="qbTable">
                    <thead class="bg-slate-50/70">
                        <tr>
                            <th class="px-4 py-3 text-left text-[11px] font-semibold uppercase tracking-wide text-slate-400">Question</th>
                            <th class="px-4 py-3 text-left text-[11px] font-semibold uppercase tracking-wide text-slate-400">Type / Difficulty</th>
                            <th class="px-4 py-3 text-left text-[11px] font-semibold uppercase tracking-wide text-slate-400">Course / Module</th>
                            <th class="px-4 py-3 text-left text-[11px] font-semibold uppercase tracking-wide text-slate-400">Tags</th>
                            <th class="px-4 py-3 text-right text-[11px] font-semibold uppercase tracking-wide text-slate-400">Marks</th>
                            <th class="px-4 py-3 text-right text-[11px] font-semibold uppercase tracking-wide text-slate-400">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($questions as $question)
                            <tr class="qb-row">
                                <td class="px-4 py-3 text-sm text-slate-700">
                                    <div class="font-medium">{{ \Illuminate\Support\Str::limit($question->question, 120) }}</div>
                                    <div class="text-[11px] text-slate-400">{{ $question->competency ? 'Competency: '.\Illuminate\Support\Str::limit($question->competency,40).' · ' : '' }}By {{ $question->creator?->name ?? '—' }} · {{ $question->created_at?->format('d M Y') }}</div>
                                </td>
                                <td class="px-4 py-3 text-xs text-slate-500"><span class="rounded-full bg-slate-100 px-2 py-0.5">{{ $question->typeLabel() }}</span><div class="mt-1 capitalize">{{ $question->difficulty }}</div></td>
                                <td class="px-4 py-3 text-xs text-slate-500"><div>{{ $question->course?->name ?? '—' }}</div><div class="text-slate-400">{{ $question->module_name ?: $question->topic ?: '—' }}{{ $question->unit_name ? ' / '.$question->unit_name : '' }}</div></td>
                                <td class="px-4 py-3 text-xs text-slate-500">{{ is_array($question->tags) ? implode(', ', array_slice($question->tags,0,4)) : '—' }}</td>
                                <td class="px-4 py-3 text-right text-sm text-slate-600">{{ $question->marks }}</td>
                                <td class="px-4 py-3 text-right">
                                    <div class="flex justify-end gap-2">
                                        <button type="button" class="btn-outline-gray" data-bs-toggle="modal" data-bs-target="#editQuestionModal{{ $question->id }}">Edit</button>
                                        <form method="POST" action="{{ route('assessment.question-bank.duplicate', $question) }}">@csrf<button type="submit" class="btn-outline-indigo">Duplicate</button></form>
                                        <form method="POST" action="{{ route('assessment.question-bank.destroy', $question) }}" onsubmit="return confirm('Delete this question?')">@csrf @method('DELETE')<button type="submit" class="btn-outline-red">Delete</button></form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-4 py-10 text-center text-sm text-slate-400">No questions found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $questions->links() }}
        </div>
    </div>

    <div class="modal fade" id="createQuestionModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable"><div class="modal-content">
            <form method="POST" action="{{ route('assessment.question-bank.store') }}" enctype="multipart/form-data">
                @csrf
                <div class="modal-header"><h5 class="modal-title">Add Question</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body">@include('assessment.partials.question-fields', ['question' => null, 'courses' => $courses])</div>
                <div class="modal-footer"><button type="button" class="btn-outline-gray" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn-solid-indigo">Save Question</button></div>
            </form>
        </div></div>
    </div>

    @foreach($questions as $question)
        <div class="modal fade" id="editQuestionModal{{ $question->id }}" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-lg modal-dialog-scrollable"><div class="modal-content">
                <form method="POST" action="{{ route('assessment.question-bank.update', $question) }}" enctype="multipart/form-data">
                    @csrf @method('PUT')
                    <div class="modal-header"><h5 class="modal-title">Edit Question</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                    <div class="modal-body">@include('assessment.partials.question-fields', ['question' => $question, 'courses' => $courses])</div>
                    <div class="modal-footer"><button type="button" class="btn-outline-gray" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn-solid-indigo">Update Question</button></div>
                </form>
            </div></div>
        </div>
    @endforeach

    @push('scripts')
    <script>
        (function(){
            const input = document.getElementById('qbInstantSearch');
            const table = document.getElementById('qbTable');
            if (!input || !table) return;
            let t;
            input.addEventListener('input', function(){
                clearTimeout(t);
                const q = this.value.toLowerCase().trim();
                t = setTimeout(() => {
                    table.querySelectorAll('tbody tr.qb-row').forEach(tr => {
                        tr.style.display = !q || tr.innerText.toLowerCase().includes(q) ? '' : 'none';
                    });
                }, 120);
            });
        })();
    </script>
    @endpush
</x-app-layout>