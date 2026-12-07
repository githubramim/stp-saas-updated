<section class="space-y-5">
    <div class="flex items-center gap-3">
        <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-rose-50 text-rose-600">
            <i class="bi bi-exclamation-octagon text-lg"></i>
        </span>
        <div>
            <h2 class="text-sm font-black text-rose-700">{{ __('Danger zone') }}</h2>
            <p class="text-xs text-slate-400">{{ __('Permanently delete this account and all of its data.') }}</p>
        </div>
    </div>

    <div class="flex flex-col gap-3 rounded-2xl border border-rose-100 bg-rose-50/60 p-4 sm:flex-row sm:items-center sm:justify-between">
        <div class="text-xs text-rose-800">
            <div class="font-bold">{{ __('Delete account') }}</div>
            <p class="mt-0.5 text-rose-700/80">{{ __('Once deleted, your account and linked records cannot be recovered. Please export anything you need first.') }}</p>
        </div>

        <button type="button"
                x-data=""
                x-on:click.prevent="$dispatch('open-modal', 'confirm-user-deletion')"
                class="btn-solid-red shrink-0 rounded-xl">
            <i class="bi bi-trash3 me-1"></i>{{ __('Delete account') }}
        </button>
    </div>

    <x-modal name="confirm-user-deletion" :show="$errors->userDeletion->isNotEmpty()" focusable>
        <form method="post" action="{{ route('profile.destroy') }}" class="p-6">
            @csrf
            @method('delete')

            <div class="flex items-start gap-3">
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-rose-50 text-rose-600">
                    <i class="bi bi-exclamation-triangle-fill text-xl"></i>
                </span>
                <div>
                    <h2 class="text-base font-black text-slate-800">{{ __('Are you sure you want to delete your account?') }}</h2>
                    <p class="mt-1 text-sm text-slate-500">{{ __('This action cannot be undone. Enter your password to permanently delete this account and its data.') }}</p>
                </div>
            </div>

            <div class="mt-5">
                <x-input-label for="password" value="{{ __('Password') }}" />
                <x-text-input
                    id="password"
                    name="password"
                    type="password"
                    class="mt-1 block w-full rounded-xl"
                    placeholder="{{ __('Enter your password') }}"
                />
                <x-input-error :messages="$errors->userDeletion->get('password')" class="mt-2" />
            </div>

            <div class="mt-6 flex flex-wrap justify-end gap-2">
                <x-secondary-button class="rounded-xl" x-on:click="$dispatch('close')">
                    {{ __('Cancel') }}
                </x-secondary-button>

                <button type="submit" class="btn-solid-red rounded-xl">
                    <i class="bi bi-trash3 me-1"></i>{{ __('Delete account') }}
                </button>
            </div>
        </form>
    </x-modal>
</section>
