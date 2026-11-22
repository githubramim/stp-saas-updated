<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-lg font-semibold leading-tight text-slate-800">{{ __('Question Bank') }}</h2>
                <p class="text-xs text-slate-400">Reusable MCQ, written and practical questions.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('assessment.question-bank.template') }}" class="btn-outline-gray">{{ __('Import Template') }}</a>
                <a href="{{ route('assessment.question-bank.export') }}" class="btn-outline-emerald">{{ __('Export XLSX') }}</a>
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

            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                <form method="POST" action="{{ route('ui.set', 'assessment.question-bank.index') }}" class="flex flex-wrap items-end gap-3">
                    @csrf
                    <div>
                        <label class="mb-1 block text-xs font-semibold uppercase text-slate-400">Search</label>
                        <input type="text" name="search" value="{{ request('search') }}" placeholder="Question text" class="rounded-xl border-slate-300 text-sm">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold uppercase text-slate-400">Type</label>
                        <select name="type" class="rounded-xl border-slate-300 text-sm">
                            <option value="">All</option>
                            @foreach(['mcq', 'written', 'practical'] as $type)
                                <option value="{{ $type }}" @selected(request('type') === $type)>{{ ucfirst($type) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold uppercase text-slate-400">Difficulty</label>
                        <select name="difficulty" class="rounded-xl border-slate-300 text-sm">
                            <option value="">All</option>
                            @foreach(['easy', 'medium', 'hard'] as $difficulty)
                                <option value="{{ $difficulty }}" @selected(request('difficulty') === $difficulty)>{{ ucfirst($difficulty) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold uppercase text-slate-400">Course</label>
                        <select name="course_id" class="rounded-xl border-slate-300 text-sm">
                            <option value="">All</option>
                            @foreach($courses as $course)
                                <option value="{{ $course->id }}" @selected(request('course_id') == $course->id)>{{ $course->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <button class="btn-solid-indigo">{{ __('Filter') }}</button>
                    <a href="{{ route('assessment.question-bank.index') }}" class="btn-outline-gray">{{ __('Reset') }}</a>
                </form>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[900px] text-sm">
                        <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-400">
                            <tr>
                                <th class="p-3">Question</th>
                                <th class="p-3">Type</th>
                                <th class="p-3">Difficulty</th>
                                <th class="p-3">Course / Topic</th>
                                <th class="p-3 text-center">Marks</th>
                                <th class="p-3 text-center">Negative</th>
                                <th class="p-3">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                        @forelse($questions as $question)
                            <tr class="border-b border-slate-100">
                                <td class="p-3">
                                    <p class="font-medium text-slate-700">{{ Str::limit($question->question, 110) }}</p>
                                    @if($question->multiple_correct)
                                        <span class="text-[11px] font-semibold text-indigo-500">Multiple correct</span>
                                    @endif
                                </td>
                                <td class="p-3"><span class="rounded-full bg-slate-100 px-2 py-1 text-xs uppercase">{{ $question->question_type }}</span></td>
                                <td class="p-3 text-slate-500">{{ ucfirst($question->difficulty) }}</td>
                                <td class="p-3 text-slate-500">{{ $question->course?->name ?? '—' }} / {{ $question->topic ?? '—' }}</td>
                                <td class="p-3 text-center">{{ $question->marks }}</td>
                                <td class="p-3 text-center">{{ $question->negative_marks }}</td>
                                <td class="p-3">
                                    <div class="flex flex-wrap gap-2">
                                        <button type="button" class="btn-outline-indigo" data-bs-toggle="modal" data-bs-target="#editQuestion{{ $question->id }}">Edit</button>
                                        <form method="POST" action="{{ route('assessment.question-bank.destroy', $question) }}" onsubmit="return confirmDelete(event)">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn-outline-red">Delete</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="p-10 text-center text-sm text-slate-400">No questions found. Add one or import from a template.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="border-t border-slate-100 px-5 py-4">@include('partials.clean-pagination', ['paginator' => $questions])</div>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <h3 class="mb-3 text-sm font-bold uppercase tracking-wide text-slate-500">Import Questions</h3>
                <form method="POST" enctype="multipart/form-data" action="{{ route('assessment.question-bank.import') }}" class="flex flex-wrap items-end gap-3">
                    @csrf
                    <div>
                        <label class="mb-1 block text-xs font-semibold uppercase text-slate-400">XLSX or CSV file</label>
                        <input type="file" name="file" accept=".xlsx,.csv,.txt" required class="text-sm">
                    </div>
                    <button class="btn-solid-emerald">{{ __('Import') }}</button>
                </form>
            </div>
        </div>
    </div>

    {{-- Create modal --}}
    <div class="modal fade" id="createQuestionModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content rounded-4 border-0 shadow-lg">
                <form method="POST" enctype="multipart/form-data" action="{{ route('assessment.question-bank.store') }}">
                    @csrf
                    <div class="modal-header bg-slate-900 text-white rounded-top-4">
                        <h5 class="modal-title">New Question</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        @include('partials.modal-errors')
                        @include('assessment.partials.question-fields', ['question' => null, 'courses' => $courses])
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn-outline-gray" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn-solid-indigo">Save Question</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Edit modals --}}
    @foreach($questions as $question)
        <div class="modal fade" id="editQuestion{{ $question->id }}" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
                <div class="modal-content rounded-4 border-0 shadow-lg">
                    <form method="POST" enctype="multipart/form-data" action="{{ route('assessment.question-bank.update', $question) }}">
                        @csrf
                        @method('PUT')
                        <div class="modal-header bg-slate-900 text-white rounded-top-4">
                            <h5 class="modal-title">Edit Question</h5>
                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            @include('assessment.partials.question-fields', ['question' => $question, 'courses' => $courses])
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn-outline-gray" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn-solid-indigo">Update Question</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endforeach
</x-app-layout>
