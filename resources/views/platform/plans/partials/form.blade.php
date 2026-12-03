@php
    $selectedFeatures = old('features', $plan?->featureKeys() ?? []);
@endphp

<div class="grid grid-cols-1 gap-3 md:grid-cols-2 xl:grid-cols-4">
    <div>
        <label class="mb-1 block text-[10px] font-bold uppercase tracking-wider text-slate-400">{{ __('Name') }}</label>
        <input type="text" name="name" required maxlength="255" value="{{ old('name', $plan?->name) }}" class="form-control rounded-xl border-slate-200 text-sm">
    </div>
    <div>
        <label class="mb-1 block text-[10px] font-bold uppercase tracking-wider text-slate-400">{{ __('Code') }}</label>
        <input type="text" name="code" required maxlength="50" value="{{ old('code', $plan?->code) }}" class="form-control rounded-xl border-slate-200 text-sm">
    </div>
    <div>
        <label class="mb-1 block text-[10px] font-bold uppercase tracking-wider text-slate-400">{{ __('Price') }}</label>
        <input type="number" name="price" required min="0" step="0.01" value="{{ old('price', $plan?->price ?? 0) }}" class="form-control rounded-xl border-slate-200 text-sm">
    </div>
    <div>
        <label class="mb-1 block text-[10px] font-bold uppercase tracking-wider text-slate-400">{{ __('Interval') }}</label>
        <select name="billing_interval" class="form-select rounded-xl border-slate-200 text-sm">
            <option value="month" @selected(old('billing_interval', $plan?->billing_interval ?? 'month') === 'month')>{{ __('Monthly') }}</option>
            <option value="year" @selected(old('billing_interval', $plan?->billing_interval ?? 'month') === 'year')>{{ __('Yearly') }}</option>
        </select>
    </div>

    <div>
        <label class="mb-1 block text-[10px] font-bold uppercase tracking-wider text-slate-400">{{ __('Trial days') }}</label>
        <input type="number" name="trial_days" required min="0" max="365" value="{{ old('trial_days', $plan?->trial_days ?? 14) }}" class="form-control rounded-xl border-slate-200 text-sm">
    </div>
    <div>
        <label class="mb-1 block text-[10px] font-bold uppercase tracking-wider text-slate-400">{{ __('Max students') }}</label>
        <input type="number" name="max_students" min="0" value="{{ old('max_students', $plan?->max_students) }}" placeholder="{{ __('Unlimited') }}" class="form-control rounded-xl border-slate-200 text-sm">
    </div>
    <div>
        <label class="mb-1 block text-[10px] font-bold uppercase tracking-wider text-slate-400">{{ __('Max branches') }}</label>
        <input type="number" name="max_branches" min="0" value="{{ old('max_branches', $plan?->max_branches) }}" placeholder="{{ __('Unlimited') }}" class="form-control rounded-xl border-slate-200 text-sm">
    </div>
    <div>
        <label class="mb-1 block text-[10px] font-bold uppercase tracking-wider text-slate-400">{{ __('Max staff users') }}</label>
        <input type="number" name="max_users" min="0" value="{{ old('max_users', $plan?->max_users) }}" placeholder="{{ __('Unlimited') }}" class="form-control rounded-xl border-slate-200 text-sm">
    </div>

    <div>
        <label class="mb-1 block text-[10px] font-bold uppercase tracking-wider text-slate-400">{{ __('Max storage (MB)') }}</label>
        <input type="number" name="max_storage_mb" min="0" value="{{ old('max_storage_mb', $plan?->max_storage_mb) }}" placeholder="{{ __('Unlimited') }}" class="form-control rounded-xl border-slate-200 text-sm">
    </div>
    <div>
        <label class="mb-1 block text-[10px] font-bold uppercase tracking-wider text-slate-400">{{ __('SMS credits / month') }}</label>
        <input type="number" name="sms_credits" min="0" value="{{ old('sms_credits', $plan?->sms_credits) }}" placeholder="{{ __('Unlimited') }}" class="form-control rounded-xl border-slate-200 text-sm">
    </div>
    <div>
        <label class="mb-1 block text-[10px] font-bold uppercase tracking-wider text-slate-400">{{ __('Sort order') }}</label>
        <input type="number" name="sort_order" min="0" value="{{ old('sort_order', $plan?->sort_order ?? 0) }}" class="form-control rounded-xl border-slate-200 text-sm">
    </div>
    <div>
        <label class="mb-1 block text-[10px] font-bold uppercase tracking-wider text-slate-400">{{ __('Currency') }}</label>
        <input type="text" name="currency" maxlength="3" value="{{ old('currency', $plan?->currency ?? 'BDT') }}" class="form-control rounded-xl border-slate-200 text-sm">
    </div>
</div>

<div class="mt-3">
    <label class="mb-1 block text-[10px] font-bold uppercase tracking-wider text-slate-400">{{ __('Description') }}</label>
    <input type="text" name="description" maxlength="1000" value="{{ old('description', $plan?->description) }}" class="form-control rounded-xl border-slate-200 text-sm">
</div>

<div class="mt-3 flex flex-wrap items-center gap-4">
    <label class="inline-flex items-center gap-2 text-xs font-semibold text-slate-600">
        <input type="checkbox" name="is_active" value="1" class="form-check-input" @checked(old('is_active', $plan?->is_active ?? true))>
        {{ __('Active / purchasable') }}
    </label>
    <label class="inline-flex items-center gap-2 text-xs font-semibold text-slate-600">
        <input type="checkbox" name="is_featured" value="1" class="form-check-input" @checked(old('is_featured', $plan?->is_featured ?? false))>
        {{ __('Featured (most popular)') }}
    </label>
</div>

<div class="mt-3">
    <div class="mb-1 text-[10px] font-bold uppercase tracking-wider text-slate-400">{{ __('Included modules (feature flags)') }}</div>
    <div class="grid grid-cols-2 gap-1.5 rounded-xl border border-slate-200 bg-slate-50 p-3 sm:grid-cols-3 xl:grid-cols-4">
        @foreach($featureOptions as $key => $label)
            <label class="inline-flex items-center gap-2 text-xs font-medium text-slate-600">
                <input type="checkbox" name="features[]" value="{{ $key }}" class="form-check-input" @checked(in_array($key, $selectedFeatures, true))>
                {{ $label }}
            </label>
        @endforeach
    </div>
    <p class="mt-1 text-[10px] text-slate-400">{{ __('Plans with no modules selected are treated as unrestricted for backwards compatibility.') }}</p>
</div>
