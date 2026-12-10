<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="font-semibold text-lg sm:text-xl text-gray-800 leading-tight flex items-center gap-2 min-w-0">
                <i class="bi bi-award text-orange-500"></i>
                <span class="truncate">{{ __('Certificate Details') }}</span>
            </h2>
            <div class="flex items-center gap-2">
                <a href="{{ route('certificates.edit', $certificate) }}" class="btn-outline-gray">
                    <i class="bi bi-pencil-square"></i>
                    {{ __('Edit') }}
                </a>
                <a href="{{ route('certificates.index') }}" class="btn-outline-gray">
                    <i class="bi bi-arrow-left"></i>
                    {{ __('Back') }}
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="mx-auto max-w-4xl sm:px-6 lg:px-8">
            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-100 px-5 py-4">
                    <p class="text-xs font-bold uppercase tracking-wide text-slate-400">{{ __('Certificate') }}</p>
                    <h3 class="mt-1 text-lg font-bold text-slate-800">{{ $certificate->title }}</h3>
                </div>

                <div class="grid grid-cols-1 gap-0 sm:grid-cols-2">
                    <div class="border-b border-slate-100 px-5 py-4 sm:border-r">
                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">{{ __('Certificate No') }}</p>
                        <p class="mt-1 font-mono text-sm font-semibold text-indigo-600">{{ $certificate->certificate_no }}</p>
                    </div>
                    <div class="border-b border-slate-100 px-5 py-4">
                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">{{ __('Verification Code') }}</p>
                        <p class="mt-1 font-mono text-sm font-semibold text-slate-700">{{ $certificate->verification_code }}</p>
                    </div>
                    <div class="border-b border-slate-100 px-5 py-4 sm:border-r">
                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">{{ __('Student') }}</p>
                        <p class="mt-1 text-sm font-medium text-slate-800">{{ $certificate->student?->name_en ?? '—' }}</p>
                        @if($certificate->student?->reference_no)
                            <p class="text-xs text-slate-500">{{ $certificate->student->reference_no }}</p>
                        @endif
                    </div>
                    <div class="border-b border-slate-100 px-5 py-4">
                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">{{ __('Exam') }}</p>
                        <p class="mt-1 text-sm font-medium text-slate-800">{{ $certificate->exam?->title ?? '—' }}</p>
                    </div>
                    <div class="px-5 py-4 sm:border-r">
                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">{{ __('Issued Date') }}</p>
                        <p class="mt-1 text-sm font-medium text-slate-800">{{ optional($certificate->issued_date)->format('d M Y') ?? '—' }}</p>
                    </div>
                    <div class="px-5 py-4">
                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">{{ __('Created') }}</p>
                        <p class="mt-1 text-sm font-medium text-slate-800">{{ optional($certificate->created_at)->format('d M Y, h:i A') }}</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
