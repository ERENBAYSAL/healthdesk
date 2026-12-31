<section>
    <form method="post" action="{{ route('password.update') }}" class="space-y-5" x-data="{
        password: '',
        showCurrent: false,
        showNew: false,
        showConfirm: false,
        get hasLength() { return this.password.length >= 8 },
        get hasUpper() { return /[A-Z]/.test(this.password) },
        get hasLower() { return /[a-z]/.test(this.password) },
        get hasNumber() { return /[0-9]/.test(this.password) },
        get strengthCount() { return [this.hasLength, this.hasUpper, this.hasLower, this.hasNumber].filter(Boolean).length },
        get strengthPercent() { return (this.strengthCount / 4) * 100 },
        get strengthColor() {
            if (this.strengthCount <= 1) return '#dc2626';
            if (this.strengthCount === 2) return '#f59e0b';
            if (this.strengthCount === 3) return '#eab308';
            return '#059669';
        },
        get strengthLabel() {
            if (this.password.length === 0) return '';
            if (this.strengthCount <= 1) return '{{ __('auth.pw_strength_weak') }}';
            if (this.strengthCount === 2) return '{{ __('auth.pw_strength_medium') }}';
            if (this.strengthCount === 3) return '{{ __('auth.pw_strength_good') }}';
            return '{{ __('auth.pw_strength_strong') }}';
        }
    }">
        @csrf
        @method('put')

        <div>
            <label for="update_password_current_password" class="hd-label">{{ __('account.current_password') }}</label>
            <div class="relative">
                <input id="update_password_current_password" name="current_password" class="hd-input pr-10" :type="showCurrent ? 'text' : 'password'" autocomplete="current-password">
                <button type="button" @click="showCurrent = ! showCurrent" class="absolute right-0 top-1/2 -translate-y-1/2 flex h-11 items-center px-3 text-gray-400 hover:text-navy-700 transition-colors">
                    <svg x-show="!showCurrent" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                    <svg x-show="showCurrent" style="display:none;" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 001.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.45 10.45 0 0112 4.5c4.756 0 8.773 3.162 10.065 7.498a10.523 10.523 0 01-4.293 5.774M6.228 6.228L3 3m3.228 3.228l3.65 3.65m7.894 7.894L21 21m-3.228-3.228l-3.65-3.65m0 0a3 3 0 10-4.243-4.243m4.242 4.242L9.88 9.88"/></svg>
                </button>
            </div>
            <x-input-error :messages="$errors->updatePassword->get('current_password')" class="mt-2" />
        </div>

        <div>
            <label for="update_password_password" class="hd-label">{{ __('account.new_password') }}</label>
            <div class="relative">
                <input id="update_password_password" name="password" class="hd-input pr-10" :type="showNew ? 'text' : 'password'" x-model="password" autocomplete="new-password">
                <button type="button" @click="showNew = ! showNew" class="absolute right-0 top-1/2 -translate-y-1/2 flex h-11 items-center px-3 text-gray-400 hover:text-navy-700 transition-colors">
                    <svg x-show="!showNew" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                    <svg x-show="showNew" style="display:none;" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 001.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.45 10.45 0 0112 4.5c4.756 0 8.773 3.162 10.065 7.498a10.523 10.523 0 01-4.293 5.774M6.228 6.228L3 3m3.228 3.228l3.65 3.65m7.894 7.894L21 21m-3.228-3.228l-3.65-3.65m0 0a3 3 0 10-4.243-4.243m4.242 4.242L9.88 9.88"/></svg>
                </button>
            </div>

            <div class="mt-3" x-show="password.length > 0" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100" style="display:none;">
                <div class="flex items-center justify-between mb-1">
                    <div class="h-1.5 flex-1 rounded-full overflow-hidden" style="background-color:#e5e7eb;">
                        <div class="h-full rounded-full transition-all duration-500 ease-out" :style="`width: ${strengthPercent}%; background-color: ${strengthColor};`"></div>
                    </div>
                    <span class="ml-3 text-xs font-semibold transition-colors duration-300 shrink-0" :style="`color: ${strengthColor};`" x-text="strengthLabel"></span>
                </div>
            </div>

            <div class="mt-2.5 grid grid-cols-2 gap-x-4 gap-y-1.5">
                <div class="flex items-center gap-1.5 text-xs transition-colors duration-300" :class="hasLength ? 'text-emerald-700' : 'text-gray-400'">
                    <svg class="w-3.5 h-3.5 shrink-0 transition-transform duration-300 ease-out" :class="hasLength ? 'scale-110' : 'scale-90 opacity-60'" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>
                    <span>{{ __('auth.pw_check_length') }}</span>
                </div>
                <div class="flex items-center gap-1.5 text-xs transition-colors duration-300" :class="hasUpper ? 'text-emerald-700' : 'text-gray-400'">
                    <svg class="w-3.5 h-3.5 shrink-0 transition-transform duration-300 ease-out" :class="hasUpper ? 'scale-110' : 'scale-90 opacity-60'" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>
                    <span>{{ __('auth.pw_check_upper') }}</span>
                </div>
                <div class="flex items-center gap-1.5 text-xs transition-colors duration-300" :class="hasLower ? 'text-emerald-700' : 'text-gray-400'">
                    <svg class="w-3.5 h-3.5 shrink-0 transition-transform duration-300 ease-out" :class="hasLower ? 'scale-110' : 'scale-90 opacity-60'" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>
                    <span>{{ __('auth.pw_check_lower') }}</span>
                </div>
                <div class="flex items-center gap-1.5 text-xs transition-colors duration-300" :class="hasNumber ? 'text-emerald-700' : 'text-gray-400'">
                    <svg class="w-3.5 h-3.5 shrink-0 transition-transform duration-300 ease-out" :class="hasNumber ? 'scale-110' : 'scale-90 opacity-60'" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>
                    <span>{{ __('auth.pw_check_number') }}</span>
                </div>
            </div>

            <x-input-error :messages="$errors->updatePassword->get('password')" class="mt-2" />
        </div>

        <div>
            <label for="update_password_password_confirmation" class="hd-label">{{ __('account.confirm_password') }}</label>
            <div class="relative">
                <input id="update_password_password_confirmation" name="password_confirmation" class="hd-input pr-10" :type="showConfirm ? 'text' : 'password'" autocomplete="new-password">
                <button type="button" @click="showConfirm = ! showConfirm" class="absolute right-0 top-1/2 -translate-y-1/2 flex h-11 items-center px-3 text-gray-400 hover:text-navy-700 transition-colors">
                    <svg x-show="!showConfirm" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                    <svg x-show="showConfirm" style="display:none;" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 001.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.45 10.45 0 0112 4.5c4.756 0 8.773 3.162 10.065 7.498a10.523 10.523 0 01-4.293 5.774M6.228 6.228L3 3m3.228 3.228l3.65 3.65m7.894 7.894L21 21m-3.228-3.228l-3.65-3.65m0 0a3 3 0 10-4.243-4.243m4.242 4.242L9.88 9.88"/></svg>
                </button>
            </div>
            <x-input-error :messages="$errors->updatePassword->get('password_confirmation')" class="mt-2" />
        </div>

        <div class="flex items-center gap-4">
            <button class="hd-btn-primary">{{ __('account.save') }}</button>

            @if (session('status') === 'password-updated')
                <p x-data="{ show: true }" x-show="show" x-transition x-init="setTimeout(() => show = false, 2000)" class="text-sm text-emerald-700 font-medium">
                    {{ __('account.saved') }}
                </p>
            @endif
        </div>
    </form>
</section>
