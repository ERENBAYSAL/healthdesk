@php
    $isLogin = $mode === 'login';
@endphp

<div x-data="{
        mode: @js($mode),
        go(next) {
            this.mode = next;
            history.replaceState(null, '', next === 'login' ? @js(route('login', [], false)) : @js(route('register', [], false)));
            this.$nextTick(() => document.getElementById(next === 'login' ? 'email' : 'reg-name')?.focus());
        }
    }">

    {{-- Giris --}}
    <div x-show="mode === 'login'" x-transition.opacity.duration.200ms @unless($isLogin) style="display:none;" @endunless>
        <div class="mb-7">
            <h2 class="hd-page-title !text-[2.4rem]">{{ __('auth.login_title') }}</h2>
            <p class="text-sm text-slate-500 mt-1.5">{{ __('auth.login_desc') }}</p>
        </div>

        <x-auth-session-status class="mb-4" :status="session('status')" />

        <form method="POST" action="{{ route('login') }}">
            @csrf

            <div>
                <label for="email" class="hd-label">{{ __('auth.email') }}</label>
                <input id="email" class="hd-input" type="email" name="email" value="{{ $isLogin ? old('email') : '' }}" required @if($isLogin) autofocus @endif autocomplete="username">
                @if($isLogin)
                    <x-input-error :messages="$errors->get('email')" class="mt-2" />
                @endif
            </div>

            <div class="mt-5">
                <x-password-field id="password" name="password" :label="__('auth.password')" autocomplete="current-password">
                    @if($isLogin)
                        <x-input-error :messages="$errors->get('password')" class="mt-2" />
                    @endif
                </x-password-field>
            </div>

            <div class="flex items-center justify-between mt-5">
                <label for="remember_me" class="inline-flex items-center">
                    <input id="remember_me" type="checkbox" class="rounded border-slate-300 text-teal-600 focus:ring-teal-500" name="remember">
                    <span class="ms-2 text-sm text-slate-600">{{ __('auth.remember_me') }}</span>
                </label>

                @if (Route::has('password.request'))
                    <a class="text-sm font-medium text-teal-700 hover:text-teal-900" href="{{ route('password.request') }}">
                        {{ __('auth.forgot_password') }}
                    </a>
                @endif
            </div>

            <div class="mt-7">
                <button class="hd-btn-primary w-full">{{ __('auth.login_button') }}</button>
            </div>
        </form>

        <div class="mt-8 pt-6 border-t border-slate-100 text-center">
            <p class="text-sm text-slate-500 mb-3">{{ __('auth.no_account') }}</p>
            <a href="{{ route('register') }}" @click.prevent="go('register')" class="hd-btn-secondary w-full">{{ __('auth.register_link') }}</a>
        </div>
    </div>

    {{-- Kayit --}}
    <div x-show="mode === 'register'" x-transition.opacity.duration.200ms @if($isLogin) style="display:none;" @endif>
        <div class="mb-7">
            <h2 class="hd-page-title !text-[2.4rem]">{{ __('auth.register_title') }}</h2>
            <p class="text-sm text-slate-500 mt-1.5">{{ __('auth.register_desc') }}</p>
        </div>

        <form method="POST" action="{{ route('register') }}" x-data="{
            password: '',
            termsAccepted: false,
            showPrivacyModal: false,
            get hasLength() { return this.password.length >= 8 },
            get hasUpper() { return /[A-Z]/.test(this.password) },
            get hasLower() { return /[a-z]/.test(this.password) },
            get hasNumber() { return /[0-9]/.test(this.password) },
            get strengthCount() { return [this.hasLength, this.hasUpper, this.hasLower, this.hasNumber].filter(Boolean).length },
            get strengthPercent() { return (this.strengthCount / 4) * 100 },
            get strengthColor() { return ['#dc2626', '#dc2626', '#f59e0b', '#eab308', '#059669'][this.strengthCount] },
            get strengthLabel() {
                if (this.password.length === 0) return '';
                return [@js(__('auth.pw_strength_weak')), @js(__('auth.pw_strength_weak')), @js(__('auth.pw_strength_medium')), @js(__('auth.pw_strength_good')), @js(__('auth.pw_strength_strong'))][this.strengthCount];
            }
        }">
            @csrf

            <div>
                <label for="reg-name" class="hd-label">{{ __('auth.name') }}</label>
                <input id="reg-name" class="hd-input" type="text" name="name" value="{{ $isLogin ? '' : old('name') }}" required @unless($isLogin) autofocus @endunless autocomplete="name">
                @unless($isLogin)
                    <x-input-error :messages="$errors->get('name')" class="mt-2" />
                @endunless
            </div>

            <div class="mt-5">
                <label for="reg-email" class="hd-label">{{ __('auth.email') }}</label>
                <input id="reg-email" class="hd-input" type="email" name="email" value="{{ $isLogin ? '' : old('email') }}" required autocomplete="username">
                @unless($isLogin)
                    <x-input-error :messages="$errors->get('email')" class="mt-2" />
                @endunless
            </div>

            <div class="mt-5">
                <x-password-field id="reg-password" name="password" :label="__('auth.password')" autocomplete="new-password" model="password">
                    <div class="mt-3" x-show="password.length > 0" style="display:none;">
                        <div class="flex items-center gap-3">
                            <div class="h-1.5 flex-1 rounded-full overflow-hidden bg-slate-200">
                                <div class="h-full rounded-full transition-all duration-500 ease-out" :style="`width: ${strengthPercent}%; background-color: ${strengthColor};`"></div>
                            </div>
                            <span class="text-xs font-semibold shrink-0" :style="`color: ${strengthColor};`" x-text="strengthLabel"></span>
                        </div>
                    </div>

                    <div class="mt-2.5 grid grid-cols-2 gap-x-4 gap-y-1.5">
                        @foreach(['hasLength' => 'pw_check_length', 'hasUpper' => 'pw_check_upper', 'hasLower' => 'pw_check_lower', 'hasNumber' => 'pw_check_number'] as $flag => $key)
                            <div class="flex items-center gap-1.5 text-xs transition-colors duration-300" :class="{{ $flag }} ? 'text-emerald-700' : 'text-slate-400'">
                                <svg class="w-3.5 h-3.5 shrink-0 transition-transform duration-300" :class="{{ $flag }} ? 'scale-110' : 'scale-90 opacity-60'" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>
                                <span>{{ __('auth.' . $key) }}</span>
                            </div>
                        @endforeach
                    </div>

                    @unless($isLogin)
                        <x-input-error :messages="$errors->get('password')" class="mt-2" />
                    @endunless
                </x-password-field>
            </div>

            <div class="mt-5">
                <x-password-field id="reg-password-confirmation" name="password_confirmation" :label="__('auth.password_confirm')" autocomplete="new-password">
                    @unless($isLogin)
                        <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
                    @endunless
                </x-password-field>
            </div>

            <div class="mt-6">
                <label for="reg-terms" class="inline-flex items-start gap-2.5">
                    <input id="reg-terms" type="checkbox" name="terms" value="1" required x-model="termsAccepted" class="mt-0.5 rounded border-slate-300 text-teal-600 focus:ring-teal-500">
                    <span class="text-xs text-slate-500 leading-relaxed">
                        {{ __('auth.terms_prefix') }}
                        <button type="button" @click="showPrivacyModal = true" class="text-teal-700 underline hover:text-teal-900">{{ __('legal.privacy_title') }}</button>{{ __('auth.terms_suffix') }}
                    </span>
                </label>
                @unless($isLogin)
                    <x-input-error :messages="$errors->get('terms')" class="mt-2" />
                @endunless
            </div>

            <div x-show="showPrivacyModal" style="display:none;" class="fixed inset-0 z-50 flex items-center justify-center p-4">
                <div class="absolute inset-0 bg-black/50 backdrop-blur-sm" @click="showPrivacyModal = false"></div>
                <div class="relative bg-white rounded-2xl shadow-lift max-w-lg w-full max-h-[80vh] flex flex-col"
                     x-show="showPrivacyModal" x-transition:enter="transition ease-out duration-150" x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100">
                    <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between shrink-0">
                        <h3 class="font-semibold text-navy-900">{{ __('legal.privacy_title') }}</h3>
                        <button type="button" @click="showPrivacyModal = false" class="text-slate-400 hover:text-navy-900 text-xl leading-none">&times;</button>
                    </div>
                    <div class="px-6 py-4 overflow-y-auto text-sm text-slate-600 space-y-4 flex-1">
                        <p>{{ __('legal.privacy_intro') }}</p>
                        @foreach(__('legal.privacy_sections') as $section)
                            <div>
                                <p class="font-semibold text-navy-900 mb-1">{{ $section['title'] }}</p>
                                <p>{{ $section['body'] }}</p>
                            </div>
                        @endforeach
                    </div>
                    <div class="px-6 py-4 border-t border-slate-100 flex justify-end shrink-0">
                        <button type="button" @click="termsAccepted = true; showPrivacyModal = false" class="hd-btn-primary text-sm">{{ __('auth.accept_read') }}</button>
                    </div>
                </div>
            </div>

            <div class="mt-7">
                <button class="hd-btn-primary w-full">{{ __('auth.register_button') }}</button>
            </div>
        </form>

        <div class="mt-8 pt-6 border-t border-slate-100 text-center">
            <p class="text-sm text-slate-500 mb-3">{{ __('auth.have_account') }}</p>
            <a href="{{ route('login') }}" @click.prevent="go('login')" class="hd-btn-secondary w-full">{{ __('auth.login_link') }}</a>
        </div>
    </div>
</div>
