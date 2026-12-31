<x-guest-layout>
    <div class="mb-6">
        <h2 class="hd-page-title !text-[2.4rem]">{{ __('auth.forgot_title') }}</h2>
        <p class="text-sm text-gray-500 mt-1">
            {{ __('auth.forgot_temp_desc') }}
        </p>
    </div>

    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('password.email') }}">
        @csrf

        <div>
            <label for="email" class="hd-label">{{ __('auth.email') }}</label>
            <input id="email" class="hd-input" type="email" name="email" value="{{ old('email') }}" required autofocus>
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div class="mt-6">
            <button class="hd-btn-primary w-full text-center">
                {{ __('auth.send_temp_password') }}
            </button>
        </div>

        <p class="text-sm text-gray-500 text-center mt-6">
            <a href="{{ route('login') }}" class="text-navy-700 font-semibold underline">{{ __('auth.back_to_login') }}</a>
        </p>
    </form>
</x-guest-layout>
