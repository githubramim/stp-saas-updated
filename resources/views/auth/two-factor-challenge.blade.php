<x-guest-layout>
    <x-auth-session-status class="mb-4" :status="session('status')" />

    <div class="mb-4 text-center">
        <h4 class="font-semibold text-gray-800">Two-factor verification</h4>
        <p class="text-sm text-gray-500">
            Enter the 6-digit code sent to <strong>{{ $email }}</strong>.
        </p>
    </div>

    <form method="POST" action="{{ route('two-factor.verify') }}">
        @csrf

        <div>
            <x-input-label for="code" :value="__('Verification code')" />
            <x-text-input id="code" class="block mt-1 w-full tracking-widest text-center"
                type="text" inputmode="numeric" maxlength="6" name="code"
                :value="old('code')" required autofocus autocomplete="one-time-code" />
            <x-input-error :messages="$errors->get('code')" class="mt-2" />
        </div>

        <div class="flex items-center justify-end mt-4">
            <x-primary-button>
                {{ __('Verify') }}
            </x-primary-button>
        </div>
    </form>

    <form method="POST" action="{{ route('two-factor.resend') }}" class="mt-3 text-center">
        @csrf
        <button type="submit"
            class="underline text-sm text-gray-600 hover:text-gray-900 rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
            {{ __('Resend code') }}
        </button>
    </form>

    <p class="text-center text-sm text-gray-500 mt-4">
        <a class="underline" href="{{ route('login') }}">{{ __('Back to login') }}</a>
    </p>
</x-guest-layout>
