<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="font-semibold text-lg sm:text-xl text-gray-800 leading-tight flex items-center gap-2 min-w-0">
                <i class="bi bi-diagram-2 text-indigo-500"></i>
                <span class="truncate">{{ __('Edit Branch') }}</span>
            </h2>
            <a href="{{ route('branches.index') }}" class="btn-outline-gray">
                <i class="bi bi-arrow-left"></i>
                {{ __('Back') }}
            </a>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="mx-auto max-w-3xl sm:px-6 lg:px-8">
            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-100 px-5 py-4">
                    <h3 class="text-sm font-bold uppercase tracking-wide text-slate-500">{{ $branch->name }}</h3>
                </div>

                <form method="POST" action="{{ route('branches.update', $branch) }}" class="p-5 space-y-4">
                    @csrf
                    @method('PUT')

                    <div>
                        <label class="form-label fw-semibold text-slate-700 small">{{ __('Branch Name') }} *</label>
                        <input type="text" name="name" value="{{ old('name', $branch->name) }}" required class="form-control rounded-3">
                        <x-input-error :messages="$errors->get('name')" class="mt-2" />
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label class="form-label fw-semibold text-slate-700 small">{{ __('Branch Code') }}</label>
                            <input type="text" name="code" value="{{ old('code', $branch->code) }}" class="form-control rounded-3">
                            <x-input-error :messages="$errors->get('code')" class="mt-2" />
                        </div>
                        <div>
                            <label class="form-label fw-semibold text-slate-700 small">{{ __('Phone') }}</label>
                            <input type="text" name="phone" value="{{ old('phone', $branch->phone) }}" class="form-control rounded-3">
                            <x-input-error :messages="$errors->get('phone')" class="mt-2" />
                        </div>
                    </div>

                    <div>
                        <label class="form-label fw-semibold text-slate-700 small">{{ __('Address') }}</label>
                        <textarea name="address" rows="3" class="form-control rounded-3">{{ old('address', $branch->address) }}</textarea>
                        <x-input-error :messages="$errors->get('address')" class="mt-2" />
                    </div>

                    <div>
                        <label class="form-label fw-semibold text-slate-700 small">{{ __('Status') }}</label>
                        <select name="status" class="form-select rounded-3">
                            <option value="active" @selected(old('status', $branch->status) === 'active')>{{ __('Active') }}</option>
                            <option value="inactive" @selected(old('status', $branch->status) === 'inactive')>{{ __('Inactive') }}</option>
                        </select>
                        <x-input-error :messages="$errors->get('status')" class="mt-2" />
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-2">
                        <a href="{{ route('branches.index') }}" class="btn-outline-gray">{{ __('Cancel') }}</a>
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
