<section>
    <div class="mb-5 flex flex-wrap items-start justify-between gap-3">
        <div class="flex items-center gap-3">
            <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600">
                <i class="bi bi-pencil-square text-lg"></i>
            </span>
            <div>
                <h2 class="text-sm font-black text-slate-800">{{ __('Edit profile') }}</h2>
                <p class="text-xs text-slate-400">{{ __('Update the personal and contact details shown across the workspace.') }}</p>
            </div>
        </div>
        @if (session('status') === 'profile-updated')
            <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-3 py-1 text-[11px] font-bold text-emerald-700">
                <i class="bi bi-check-circle-fill"></i>{{ __('Saved') }}
            </span>
        @endif
    </div>

    <form id="send-verification" method="post" action="{{ route('verification.send') }}">
        @csrf
    </form>

    <form method="post" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="space-y-5">
        @csrf
        @method('patch')

        <div x-data="{ preview: null }" class="flex flex-col gap-4 rounded-2xl border border-slate-100 bg-slate-50 p-4 sm:flex-row sm:items-center">
            <div class="shrink-0">
                <template x-if="preview">
                    <img :src="preview" alt="{{ __('Photo preview') }}" class="h-20 w-20 rounded-2xl object-cover shadow ring-2 ring-white">
                </template>
                <template x-if="! preview">
                    <div>
                        @if ($user->photo_path)
                            <img src="{{ asset('storage/'.$user->photo_path) }}" alt="{{ $user->name }}" class="h-20 w-20 rounded-2xl object-cover shadow ring-2 ring-white">
                        @else
                            <div class="flex h-20 w-20 items-center justify-center rounded-2xl bg-gradient-to-br from-indigo-600 to-purple-600 text-2xl font-black text-white shadow ring-2 ring-white">
                                {{ collect(explode(' ', trim((string) $user->name)))->filter()->map(fn ($part) => mb_substr($part, 0, 1))->take(2)->implode('') ?: '?' }}
                            </div>
                        @endif
                    </div>
                </template>
            </div>

            <div class="min-w-0 flex-1">
                <label for="photo" class="form-label text-[11px] font-bold uppercase tracking-wide text-slate-400">{{ __('Profile photo') }}</label>
                <input id="photo"
                       name="photo"
                       type="file"
                       accept="image/jpeg,image/png,image/webp"
                       class="form-control form-control-sm rounded-xl"
                       x-on:change="const file = $event.target.files[0]; preview = file ? URL.createObjectURL(file) : null">
                <div class="form-text">{{ __('JPG, PNG or WebP · maximum 4 MB.') }}</div>
                @if ($user->photo_path)
                    <label class="mt-2 inline-flex items-center gap-2 text-xs font-semibold text-rose-600">
                        <input type="checkbox" name="remove_photo" value="1" @checked(old('remove_photo')) class="h-4 w-4 rounded border-slate-300 text-rose-600 focus:ring-rose-500">
                        {{ __('Remove current photo') }}
                    </label>
                @endif
                <x-input-error class="mt-1" :messages="$errors->get('photo')" />
            </div>
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <x-input-label for="name" :value="__('Full name')" />
                <x-text-input id="name" name="name" type="text" class="mt-1 block w-full rounded-xl" :value="old('name', $user->name)" required autofocus autocomplete="name" />
                <x-input-error class="mt-2" :messages="$errors->get('name')" />
            </div>

            <div>
                <x-input-label for="email" :value="__('Email address')" />
                <x-text-input id="email" name="email" type="email" class="mt-1 block w-full rounded-xl" :value="old('email', $user->email)" required autocomplete="username" />
                <x-input-error class="mt-2" :messages="$errors->get('email')" />
                <p class="mt-1 text-[11px] text-slate-400">{{ __('Changing your email address will require verification again.') }}</p>

                @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())
                    <div class="mt-2 rounded-xl border border-amber-200 bg-amber-50 px-3 py-2 text-xs text-amber-800">
                        {{ __('Your email address is unverified.') }}
                        <button form="send-verification" class="font-bold underline underline-offset-2">
                            {{ __('Resend verification email') }}
                        </button>
                    </div>
                @endif
            </div>

            <div>
                <x-input-label for="phone" :value="__('Phone number')" />
                <x-text-input id="phone" name="phone" type="tel" class="mt-1 block w-full rounded-xl" :value="old('phone', $user->phone)" autocomplete="tel" />
                <x-input-error class="mt-2" :messages="$errors->get('phone')" />
            </div>

            <div>
                <x-input-label for="designation" :value="__('Designation')" />
                <x-text-input id="designation" name="designation" type="text" class="mt-1 block w-full rounded-xl" :value="old('designation', $user->designation)" />
                <x-input-error class="mt-2" :messages="$errors->get('designation')" />
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-3 border-t border-slate-100 pt-4">
            <x-primary-button class="rounded-xl px-4">
                <i class="bi bi-check2 me-1"></i>{{ __('Save changes') }}
            </x-primary-button>

            @if (session('status') === 'profile-updated')
                <p
                    x-data="{ show: true }"
                    x-show="show"
                    x-transition
                    x-init="setTimeout(() => show = false, 2500)"
                    class="text-xs font-semibold text-emerald-600"
                >{{ __('Profile saved.') }}</p>
            @endif
        </div>
    </form>
</section>
