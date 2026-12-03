<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Finish setting up') }} {{ $institute->name }}</h2>
            <span class="text-xs font-medium text-gray-400">Institute Code: {{ $institute->code }}</span>
        </div>
    </x-slot>

    <div class="py-6 sm:py-8">
        <div class="mx-auto max-w-5xl px-4 sm:px-6 lg:px-8">
            @if(session('success'))
                <div class="mb-5 rounded-xl border-l-4 border-emerald-500 bg-emerald-50 p-4 text-sm text-emerald-700">{{ session('success') }}</div>
            @endif
            @if(session('error'))
                <div class="mb-5 rounded-xl border-l-4 border-rose-500 bg-rose-50 p-4 text-sm text-rose-700">{{ session('error') }}</div>
            @endif

            @php
                $steps = [
                    ['key' => 'profile', 'label' => 'Institute profile', 'done' => true, 'icon' => 'bi-building'],
                    ['key' => 'course', 'label' => 'First course', 'done' => $stats['courses'] > 0, 'icon' => 'bi-journal-bookmark'],
                    ['key' => 'batch', 'label' => 'First batch', 'done' => $stats['batches'] > 0, 'icon' => 'bi-people'],
                    ['key' => 'staff', 'label' => 'Invite staff', 'done' => $stats['staff'] > 0, 'icon' => 'bi-person-plus'],
                ];
                $doneCount = collect($steps)->where('done', true)->count();
            @endphp

            <div class="mb-6 rounded-2xl border border-indigo-100 bg-gradient-to-r from-indigo-600 to-purple-700 p-6 text-white shadow-lg">
                <div class="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-widest text-indigo-200">Setup progress</p>
                        <h3 class="mt-1 text-2xl font-bold">{{ $doneCount }} of {{ count($steps) }} steps complete</h3>
                        <p class="mt-1 text-sm text-indigo-100">You can leave and come back at any time. The app is already usable.</p>
                    </div>
                    <form method="POST" action="{{ route('onboarding.complete') }}">
                        @csrf
                        <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-white px-5 py-3 text-sm font-bold text-indigo-700 shadow transition hover:bg-indigo-50">
                            <i class="bi bi-check2-circle"></i>
                            {{ $institute->isOnboarded() ? 'Back to dashboard' : 'Skip / finish setup' }}
                        </button>
                    </form>
                </div>
                <div class="mt-5 grid grid-cols-2 gap-2 sm:grid-cols-4">
                    @foreach($steps as $step)
                        <div class="flex items-center gap-2 rounded-xl bg-white/10 px-3 py-2.5 ring-1 ring-white/15">
                            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg {{ $step['done'] ? 'bg-emerald-400 text-emerald-950' : 'bg-white/15 text-white' }}">
                                <i class="bi {{ $step['done'] ? 'bi-check-lg' : $step['icon'] }}"></i>
                            </span>
                            <span class="text-xs font-semibold {{ $step['done'] ? 'text-white' : 'text-indigo-100' }}">{{ $step['label'] }}</span>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="grid gap-5 lg:grid-cols-2">
                {{-- 1. Profile --}}
                <section class="rounded-2xl border border-gray-100 bg-white p-6 shadow-sm">
                    <div class="mb-4 flex items-center gap-3">
                        <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600"><i class="bi bi-building"></i></span>
                        <div>
                            <h3 class="font-bold text-gray-800">Institute profile</h3>
                            <p class="text-xs text-gray-500">Name, contact details and logo.</p>
                        </div>
                    </div>

                    <form method="POST" action="{{ route('onboarding.institute') }}" enctype="multipart/form-data" class="space-y-3">
                        @csrf
                        @method('PATCH')
                        <div class="flex items-center gap-4">
                            <div class="h-16 w-16 overflow-hidden rounded-xl bg-indigo-50 flex items-center justify-center">
                                @if($institute->logo)
                                    <img src="{{ asset('storage/'.$institute->logo) }}" alt="Logo" class="h-full w-full object-cover">
                                @else
                                    <i class="bi bi-image text-2xl text-indigo-400"></i>
                                @endif
                            </div>
                            <div class="flex-1">
                                <label class="block text-xs font-semibold text-gray-600" for="logo">Logo</label>
                                <input id="logo" name="logo" type="file" accept="image/*" class="mt-1 block w-full text-xs text-gray-500">
                                @error('logo')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                            </div>
                        </div>

                        <div class="grid gap-3 sm:grid-cols-2">
                            <div>
                                <label class="text-xs font-semibold text-gray-600" for="name">Institute name *</label>
                                <input id="name" name="name" value="{{ old('name', $institute->name) }}" required class="mt-1 w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                                @error('name')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label class="text-xs font-semibold text-gray-600" for="name_bn">Name (Bangla)</label>
                                <input id="name_bn" name="name_bn" value="{{ old('name_bn', $institute->name_bn) }}" class="mt-1 w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                            </div>
                            <div>
                                <label class="text-xs font-semibold text-gray-600" for="mobile">Mobile *</label>
                                <input id="mobile" name="mobile" value="{{ old('mobile', $institute->mobile) }}" required class="mt-1 w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                                @error('mobile')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label class="text-xs font-semibold text-gray-600" for="email">Email *</label>
                                <input id="email" name="email" type="email" value="{{ old('email', $institute->email) }}" required class="mt-1 w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                                @error('email')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                            </div>
                        </div>
                        <div>
                            <label class="text-xs font-semibold text-gray-600" for="tagline">Tagline</label>
                            <input id="tagline" name="tagline" value="{{ old('tagline', $institute->tagline) }}" class="mt-1 w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                        </div>
                        <div>
                            <label class="text-xs font-semibold text-gray-600" for="address">Address</label>
                            <textarea id="address" name="address" rows="2" class="mt-1 w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">{{ old('address', $institute->address) }}</textarea>
                        </div>
                        <button type="submit" class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                            <i class="bi bi-save"></i> Save profile
                        </button>
                    </form>
                </section>

                {{-- 2. Course --}}
                <section class="rounded-2xl border border-gray-100 bg-white p-6 shadow-sm">
                    <div class="mb-4 flex items-center gap-3">
                        <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-fuchsia-50 text-fuchsia-600"><i class="bi bi-journal-bookmark"></i></span>
                        <div>
                            <h3 class="font-bold text-gray-800">First course</h3>
                            <p class="text-xs text-gray-500">Add the course you want to start with.</p>
                        </div>
                    </div>
                    <form method="POST" action="{{ route('onboarding.courses.store') }}" class="space-y-3">
                        @csrf
                        <div>
                            <label class="text-xs font-semibold text-gray-600" for="course_name">Course name *</label>
                            <input id="course_name" name="name" value="{{ old('name') }}" required placeholder="e.g. Electrical Installation & Maintenance" class="mt-1 w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                            @error('name')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                        </div>
                        <div class="grid gap-3 sm:grid-cols-3">
                            <div>
                                <label class="text-xs font-semibold text-gray-600" for="course_duration">Duration</label>
                                <input id="course_duration" name="duration" value="{{ old('duration') }}" placeholder="3 months" class="mt-1 w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                            </div>
                            <div>
                                <label class="text-xs font-semibold text-gray-600" for="course_fee">Fee (৳) *</label>
                                <input id="course_fee" name="fee" type="number" step="0.01" min="0" value="{{ old('fee', 0) }}" required class="mt-1 w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                                @error('fee')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label class="text-xs font-semibold text-gray-600" for="course_seats">Seats *</label>
                                <input id="course_seats" name="seat_capacity" type="number" min="0" value="{{ old('seat_capacity', 30) }}" required class="mt-1 w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                                @error('seat_capacity')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                            </div>
                        </div>
                        <button type="submit" class="inline-flex items-center gap-2 rounded-lg bg-fuchsia-600 px-4 py-2 text-sm font-semibold text-white hover:bg-fuchsia-700">
                            <i class="bi bi-plus-lg"></i> Add course
                        </button>
                    </form>
                </section>

                {{-- 3. Batch --}}
                <section class="rounded-2xl border border-gray-100 bg-white p-6 shadow-sm">
                    <div class="mb-4 flex items-center gap-3">
                        <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-amber-50 text-amber-600"><i class="bi bi-people"></i></span>
                        <div>
                            <h3 class="font-bold text-gray-800">First batch</h3>
                            <p class="text-xs text-gray-500">Group students into a scheduled batch.</p>
                        </div>
                    </div>
                    @if($courses->isEmpty())
                        <p class="rounded-lg bg-amber-50 p-3 text-xs text-amber-700">Add a course first, then create its batch here.</p>
                    @else
                        <form method="POST" action="{{ route('onboarding.batches.store') }}" class="space-y-3">
                            @csrf
                            <div class="grid gap-3 sm:grid-cols-2">
                                <div>
                                    <label class="text-xs font-semibold text-gray-600" for="batch_course">Course *</label>
                                    <select id="batch_course" name="course_id" required class="mt-1 w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                                        @foreach($courses as $course)
                                            <option value="{{ $course->id }}">{{ $course->name }}</option>
                                        @endforeach
                                    </select>
                                    @error('course_id')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                                </div>
                                <div>
                                    <label class="text-xs font-semibold text-gray-600" for="batch_name">Batch name *</label>
                                    <input id="batch_name" name="name" value="{{ old('name') }}" required placeholder="e.g. EIM-01" class="mt-1 w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                                    @error('name')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                                </div>
                                <div>
                                    <label class="text-xs font-semibold text-gray-600" for="batch_shift">Shift</label>
                                    <select id="batch_shift" name="shift" class="mt-1 w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                                        <option value="Morning">Morning</option>
                                        <option value="Day">Day</option>
                                        <option value="Evening">Evening</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="text-xs font-semibold text-gray-600" for="batch_seats">Seats *</label>
                                    <input id="batch_seats" name="seat_capacity" type="number" min="0" value="{{ old('seat_capacity', 30) }}" required class="mt-1 w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                                    @error('seat_capacity')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                                </div>
                                <div>
                                    <label class="text-xs font-semibold text-gray-600" for="batch_start">Start date</label>
                                    <input id="batch_start" name="start_date" type="date" value="{{ old('start_date') }}" class="mt-1 w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                                </div>
                                <div>
                                    <label class="text-xs font-semibold text-gray-600" for="batch_end">End date</label>
                                    <input id="batch_end" name="end_date" type="date" value="{{ old('end_date') }}" class="mt-1 w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                                    @error('end_date')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                                </div>
                            </div>
                            <button type="submit" class="inline-flex items-center gap-2 rounded-lg bg-amber-600 px-4 py-2 text-sm font-semibold text-white hover:bg-amber-700">
                                <i class="bi bi-plus-lg"></i> Add batch
                            </button>
                        </form>
                    @endif
                </section>

                {{-- 4. Staff --}}
                <section class="rounded-2xl border border-gray-100 bg-white p-6 shadow-sm">
                    <div class="mb-4 flex items-center gap-3">
                        <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600"><i class="bi bi-person-plus"></i></span>
                        <div>
                            <h3 class="font-bold text-gray-800">Invite staff</h3>
                            <p class="text-xs text-gray-500">Send a secure password-setup link by email.</p>
                        </div>
                    </div>
                    <form method="POST" action="{{ route('onboarding.staff.invite') }}" class="space-y-3">
                        @csrf
                        <div class="grid gap-3 sm:grid-cols-2">
                            <div>
                                <label class="text-xs font-semibold text-gray-600" for="staff_name">Full name *</label>
                                <input id="staff_name" name="name" value="{{ old('name') }}" required class="mt-1 w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                                @error('name')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label class="text-xs font-semibold text-gray-600" for="staff_email">Email *</label>
                                <input id="staff_email" name="email" type="email" value="{{ old('email') }}" required class="mt-1 w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                                @error('email')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label class="text-xs font-semibold text-gray-600" for="staff_role">Role *</label>
                                <select id="staff_role" name="role" required class="mt-1 w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                                    <option value="staff">Staff</option>
                                    <option value="trainer">Trainer</option>
                                </select>
                            </div>
                            <div>
                                <label class="text-xs font-semibold text-gray-600" for="staff_designation">Designation</label>
                                <input id="staff_designation" name="designation" value="{{ old('designation') }}" placeholder="e.g. Instructor" class="mt-1 w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                            </div>
                        </div>
                        <button type="submit" class="inline-flex items-center gap-2 rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700">
                            <i class="bi bi-envelope-plus"></i> Send invite
                        </button>
                    </form>
                </section>
            </div>
        </div>
    </div>
</x-app-layout>
