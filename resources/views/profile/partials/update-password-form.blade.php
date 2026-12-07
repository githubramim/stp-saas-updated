<section>
    <div class="mb-5 flex items-center gap-3">
        <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-amber-50 text-amber-600">
            <i class="bi bi-shield-lock text-lg"></i>
        </span>
        <div>
            <h2 class="text-sm font-black text-slate-800">{{ __('Change password') }}</h2>
            <p class="text-xs text-slate-400">{{ __('Use a long, unique password to keep your account secure.') }}</p>
        </div>
    </div>

    <form method="post" action="{{ route('password.update') }}" class="space-y-5">
        @csrf
        @method('put')

        <div class="grid gap-4 sm:grid-cols-3">
            <div>
                <x-input-label for="update_password_current_password" :value="__('Current password')" />
                <x-text-input id="update_password_current_password" name="current_password" type="password" class="mt-1 block w-full rounded-xl" autocomplete="current-password" />
                <x-input-error :messages="$errors->updatePassword->get('current_password')" class="mt-2" />
            </div>

            <div>
                <x-input-label for="update_password_password" :value="__('New password')" />
                <x-text-input id="update_password_password" name="password" type="password" class="mt-1 block w-full rounded-xl" autocomplete="new-password" />
                <x-input-error :messages="$errors->updatePassword->get('password')" class="mt-2" />
            </div>

            <div>
                <x-input-label for="update_password_password_confirmation" :value="__('Confirm new password')" />
                <x-text-input id="update_password_password_confirmation" name="password_confirmation" type="password" class="mt-1 block w-full rounded-xl" autocomplete="new-password" />
                <x-input-error :messages="$errors->updatePassword->get('password_confirmation')" class="mt-2" />
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-3 border-t border-slate-100 pt-4">
            <x-primary-button class="rounded-xl px-4">
                <i class="bi bi-key me-1"></i>{{ __('Update password') }}
            </x-primary-button>

            @if (session('status') === 'password-updated')
                <p
                    x-data="{ show: true }"
                    x-show="show"
                    x-transition
                    x-init="setTimeout(() => show = false, 2500)"
                    class="text-xs font-semibold text-emerald-600"
                >{{ __('Password updated.') }}</p>
            @endif
        </div>
    </form>
</section>
