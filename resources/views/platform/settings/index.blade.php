<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="text-lg font-semibold leading-tight text-slate-800">{{ __('Platform settings') }}</h2>
            <p class="text-xs text-slate-400">{{ __('Database-backed overrides for billing, security, retention, limits and modules.') }}</p>
        </div>
    </x-slot>

    <div class="py-6 sm:py-8">
        <div class="mx-auto max-w-7xl px-3 sm:px-6 lg:px-8">
            @include('platform.partials.nav')

            @if(session('success'))
                <div class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
                    <i class="bi bi-check-circle-fill me-1"></i> {{ session('success') }}
                </div>
            @endif
            @if($errors->any())
                <div class="mb-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-800">
                    <i class="bi bi-exclamation-triangle-fill me-1"></i> {{ $errors->first() }}
                </div>
            @endif

            <div class="mb-5 rounded-2xl border border-indigo-200 bg-indigo-50 px-4 py-3 text-xs text-indigo-800">
                <i class="bi bi-info-circle me-1"></i>
                {{ __('A blank value keeps the code default. Overrides are stored in the database, encrypted when they are secrets, and every change is audited.') }}
            </div>

            <div class="space-y-5">
                @foreach($groups as $groupKey => $group)
                    <form method="POST" action="{{ route('platform.settings.update') }}" class="rounded-2xl border border-slate-200 bg-white shadow-sm">
                        @csrf
                        @method('PUT')
                        <div class="border-b border-slate-100 px-5 py-4">
                            <h3 class="text-sm font-bold text-slate-800">{{ __($group['meta']['label']) }}</h3>
                            @if(! empty($group['meta']['description']))
                                <p class="text-[11px] text-slate-400">{{ __($group['meta']['description']) }}</p>
                            @endif
                        </div>

                        <div class="grid grid-cols-1 gap-4 px-5 py-4 md:grid-cols-2">
                            @foreach($group['items'] as $item)
                                @php
                                    $fieldName = 'settings['.$item['field'].']';
                                    $isBoolean = $item['type'] === 'boolean';
                                    $isNumeric = in_array($item['type'], ['integer', 'decimal'], true);
                                @endphp
                                <div class="rounded-xl border {{ $item['overridden'] ? 'border-indigo-200 bg-indigo-50/40' : 'border-slate-100' }} px-3 py-3">
                                    <div class="mb-1 flex items-center justify-between gap-2">
                                        <label class="text-xs font-bold text-slate-700" for="setting-{{ $item['field'] }}">
                                            {{ __($item['label']) }}
                                        </label>
                                        <div class="flex items-center gap-1.5">
                                            @if($item['overridden'])
                                                <span class="rounded-full bg-indigo-100 px-2 py-0.5 text-[10px] font-bold uppercase text-indigo-700">{{ __('Override') }}</span>
                                            @endif
                                            @if($item['overridden'])
                                                <button type="submit" name="reset_key" value="{{ $item['key'] }}"
                                                        class="rounded-full border border-slate-200 bg-white px-2 py-0.5 text-[10px] font-bold text-slate-500 hover:bg-slate-100"
                                                        title="{{ __('Reset to code default') }}">
                                                    {{ __('Reset') }}
                                                </button>
                                            @endif
                                        </div>
                                    </div>

                                    @if($isBoolean)
                                        <input type="hidden" name="{{ $fieldName }}" value="0">
                                        <label class="flex cursor-pointer items-center gap-2 text-xs text-slate-600">
                                            <input type="checkbox" id="setting-{{ $item['field'] }}" name="{{ $fieldName }}" value="1" class="form-check-input" @checked((bool) $item['value'])>
                                            {{ $item['value'] ? __('Enabled') : __('Disabled') }}
                                        </label>
                                    @elseif($item['type'] === 'secret')
                                        <input type="password" id="setting-{{ $item['field'] }}" name="{{ $fieldName }}"
                                               value="" autocomplete="new-password" placeholder="{{ $item['has_secret'] ? __('Stored securely — leave blank to keep') : __('Not set') }}"
                                               class="form-control form-control-sm">
                                    @elseif($isNumeric)
                                        <input type="number" step="{{ $item['type'] === 'decimal' ? '0.01' : '1' }}" min="0"
                                               id="setting-{{ $item['field'] }}" name="{{ $fieldName }}"
                                               value="{{ $item['value'] !== null ? $item['value'] : '' }}"
                                               placeholder="{{ $item['overridden'] ? '' : __('Code default') }}"
                                               class="form-control form-control-sm">
                                    @else
                                        <input type="text" id="setting-{{ $item['field'] }}" name="{{ $fieldName }}"
                                               value="{{ $item['value'] }}"
                                               maxlength="255" class="form-control form-control-sm">
                                    @endif

                                    @if(! empty($item['help']))
                                        <p class="mt-1 text-[11px] text-slate-400">{{ __($item['help']) }}</p>
                                    @endif
                                </div>
                            @endforeach
                        </div>

                        <div class="border-t border-slate-100 px-5 py-3">
                            <button type="submit" class="btn btn-dark rounded-3 btn-sm">
                                <i class="bi bi-save me-1"></i> {{ __('Save :group', ['group' => __($group['meta']['label'])]) }}
                            </button>
                        </div>
                    </form>
                @endforeach
            </div>
        </div>
    </div>
</x-app-layout>
