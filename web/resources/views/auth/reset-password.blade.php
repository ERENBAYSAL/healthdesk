<x-guest-layout>
    <div class="mb-6">
        <h2 class="hd-page-title !text-[2.4rem]">{{ __('auth.reset_title') }}</h2>
        <p class="text-sm text-gray-500 mt-1">{{ __('auth.reset_desc') }}</p>
    </div>

    <form method="POST" action="{{ route('password.store') }}">
        @csrf

        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        <div>
            <label for="email" class="hd-label">{{ __('auth.email') }}</label>
            <input id="email" class="hd-input" type="email" name="email" value="{{ old('email', $request->email) }}" required autofocus autocomplete="username">
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div class="mt-5">
            <label for="password" class="hd-label">{{ __('auth.new_password') }}</label>
            <input id="password" class="hd-input" type="password" name="password" required autocomplete="new-password">
            <p class="text-xs text-gray-400 mt-1.5">{{ __('auth.password_hint') }}</p>
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <div class="mt-5">
            <label for="password_confirmation" class="hd-label">{{ __('auth.password_confirm') }}</label>
            <input id="password_confirmation" class="hd-input" type="password" name="password_confirmation" required autocomplete="new-password">
            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
        </div>

        <div class="mt-6">
            <button class="hd-btn-primary w-full text-center">
                {{ __('auth.reset_button') }}
            </button>
        </div>
    </form>
</x-guest-layout>
