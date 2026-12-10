<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="font-semibold text-lg sm:text-xl text-gray-800 leading-tight flex items-center gap-2 min-w-0">
                <i class="bi bi-award text-orange-500"></i>
                <span class="truncate">{{ __('Edit Certificate') }}</span>
            </h2>
            <a href="{{ route('certificates.index') }}" class="btn-outline-gray">
                <i class="bi bi-arrow-left"></i>
                {{ __('Back') }}
            </a>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="mx-auto max-w-3xl sm:px-6 lg:px-8">
            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-100 px-5 py-4">
                    <p class="text-xs font-bold uppercase tracking-wide text-slate-400">{{ __('Certificate') }}</p>
                    <h3 class="mt-1 text-sm font-bold text-slate-800">{{ $certificate->certificate_no }}</h3>
                </div>

                <form method="POST" action="{{ route('certificates.update', $certificate) }}" class="p-5 space-y-4">
                    @csrf
                    @method('PUT')

                    <div>
                        <label class="form-label fw-semibold text-slate-700 small">{{ __('Certificate Title') }} *</label>
                        <input type="text" name="title" value="{{ old('title', $certificate->title) }}" required class="form-control rounded-3">
                        <x-input-error :messages="$errors->get('title')" class="mt-2" />
                    </div>

                    <div>
                        <label class="form-label fw-semibold text-slate-700 small">{{ __('Issued Date') }}</label>
                        <input type="date" name="issued_date" value="{{ old('issued_date', optional($certificate->issued_date)->format('Y-m-d')) }}" class="form-control rounded-3">
                        <x-input-error :messages="$errors->get('issued_date')" class="mt-2" />
                    </div>

                    <div class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-600">
                        <p><span class="font-semibold text-slate-700">{{ __('Student') }}:</span> {{ $certificate->student?->name_en ?? '—' }}</p>
                        <p class="mt-1"><span class="font-semibold text-slate-700">{{ __('Exam') }}:</span> {{ $certificate->exam?->title ?? '—' }}</p>
                        <p class="mt-1"><span class="font-semibold text-slate-700">{{ __('Verification Code') }}:</span> <span class="font-mono">{{ $certificate->verification_code }}</span></p>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-2">
                        <a href="{{ route('certificates.index') }}" class="btn-outline-gray">{{ __('Cancel') }}</a>
                        <button type="submit" class="btn-solid-indigo">
                            <i class="bi bi-check2-circle"></i>
                            {{ __('Save Changes') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
