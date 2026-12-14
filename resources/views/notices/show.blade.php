<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="font-semibold text-lg sm:text-xl text-gray-800 leading-tight flex items-center gap-2 min-w-0">
                <i class="bi bi-megaphone text-pink-500"></i>
                <span class="truncate">{{ __('Notice Details') }}</span>
            </h2>
            <div class="flex items-center gap-2">
                <a href="{{ route('notices.edit', $notice) }}" class="btn-outline-gray">
                    <i class="bi bi-pencil-square"></i>
                    {{ __('Edit') }}
                </a>
                <a href="{{ route('notices.index') }}" class="btn-outline-gray">
                    <i class="bi bi-arrow-left"></i>
                    {{ __('Back') }}
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="mx-auto max-w-3xl sm:px-6 lg:px-8">
            <article class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-100 px-5 py-4">
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <h3 class="flex min-w-0 items-center gap-2 text-lg font-bold text-slate-800">
                            @if($notice->is_pinned)
                                <span class="inline-flex items-center gap-1 rounded-full bg-amber-100 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wide text-amber-700">
                                    <i class="bi bi-pin-angle-fill"></i> {{ __('Pinned') }}
                                </span>
                            @endif
                            <span class="break-words">{{ $notice->title }}</span>
                        </h3>
                        <span class="shrink-0 text-xs font-medium text-slate-400">
                            <i class="bi bi-calendar3 me-1"></i>
                            {{ $notice->expiry_date ? __('Expires :date', ['date' => $notice->expiry_date->format('d M Y')]) : __('No expiry') }}
                        </span>
                    </div>
                    <p class="mt-1 text-xs text-slate-400">
                        {{ __('Published :date', ['date' => optional($notice->created_at)->format('d M Y, h:i A')]) }}
                        @if($notice->creator)
                            &middot; {{ __('By :name', ['name' => $notice->creator->name]) }}
                        @endif
                    </p>
                </div>

                <div class="px-5 py-5">
                    <p class="whitespace-pre-line break-words text-sm leading-relaxed text-slate-700">{{ $notice->body }}</p>

                    @if($notice->attachment)
                        <div class="mt-4 border-t border-slate-100 pt-4">
                            <a href="{{ asset('storage/' . $notice->attachment) }}" target="_blank"
                               class="inline-flex items-center gap-1 text-sm font-semibold text-indigo-600 hover:text-indigo-700">
                                <i class="bi bi-paperclip"></i> {{ __('View Attachment') }}
                            </a>
                        </div>
                    @endif
                </div>
            </article>
        </div>
    </div>
</x-app-layout>
