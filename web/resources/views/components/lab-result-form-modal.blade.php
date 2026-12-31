@props(['appointment', 'testOptions' => []])

@php
    $formKey = 'lab_result_' . $appointment->id;
    $isActive = old('form_key') === $formKey;
@endphp

<div x-data="{ open: {{ $isActive ? 'true' : 'false' }} }" class="inline-block">
    <button type="button" @click="open = true" class="hd-btn-sm hd-btn-sm--neutral">{{ __('dashboard.lab_result') }}</button>

    <template x-teleport="body">
        <div x-show="open" style="display:none;" class="fixed inset-0 z-[100] flex items-center justify-center p-4">
            <div class="absolute inset-0 bg-black/50" @click="open = false"></div>
            <div class="relative bg-white rounded-3xl shadow-lift w-full p-8 overflow-y-auto"
                 style="max-width: 460px; max-height: 90vh;"
                 x-show="open"
                 x-transition:enter="transition ease-out duration-150"
                 x-transition:enter-start="opacity-0 scale-95"
                 x-transition:enter-end="opacity-100 scale-100">

                <button type="button" @click="open = false" class="absolute top-4 right-4 text-gray-300 hover:text-gray-500 transition-colors">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>

                <h3 class="font-display text-xl text-navy-900 mb-1">{{ __('clinical.lab_title') }}</h3>
                <p class="text-sm text-gray-400 mb-4">{{ $appointment->patient->user->name }}</p>
                <p class="text-xs text-gray-500 mb-6">{{ __('clinical.lab_hint') }}</p>

                <form method="POST" action="{{ route('lab-results.store', $appointment) }}">
                    @csrf
                    <input type="hidden" name="form_key" value="{{ $formKey }}">

                    <div>
                        <label class="hd-label">{{ __('clinical.test_name') }}</label>
                        <select name="test_name" class="hd-input" required>
                            <option value="">{{ __('clinical.choose') }}</option>
                            @foreach($testOptions as $option)
                                <option value="{{ $option }}" {{ ($isActive ? old('test_name') : '') == $option ? 'selected' : '' }}>{{ $option }}</option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('test_name')" class="mt-2" />
                    </div>

                    <div class="mt-4">
                        <label class="hd-label">{{ __('clinical.measured_value') }}</label>
                        <input class="hd-input" type="text" name="result" value="{{ $isActive ? old('result') : '' }}" required placeholder="{{ __('clinical.measured_placeholder') }}">
                        <x-input-error :messages="$errors->get('result')" class="mt-2" />
                    </div>

                    <div class="mt-4">
                        <label class="hd-label">{{ __('clinical.interpretation') }}</label>
                        <select name="interpretation" class="hd-input">
                            <option value="normal">{{ __('clinical.interpretation_normal') }}</option>
                            <option value="high">{{ __('clinical.interpretation_high') }}</option>
                            <option value="low">{{ __('clinical.interpretation_low') }}</option>
                            <option value="abnormal">{{ __('clinical.interpretation_abnormal') }}</option>
                        </select>
                    </div>

                    <div class="mt-4">
                        <label class="hd-label">{{ __('clinical.date') }}</label>
                        <input class="hd-input" type="date" name="tested_at" value="{{ $isActive ? old('tested_at', date('Y-m-d')) : date('Y-m-d') }}" required>
                        <x-input-error :messages="$errors->get('tested_at')" class="mt-2" />
                    </div>

                    <div class="flex items-center justify-end gap-3 mt-8">
                        <button type="button" @click="open = false" class="rounded-xl border border-slate-300 text-navy-900 text-sm font-semibold px-5 py-2.5 hover:bg-slate-50 transition-colors">{{ __('admin.cancel') }}</button>
                        <button type="submit" class="hd-btn-primary text-sm">{{ __('clinical.save_lab') }}</button>
                    </div>
                </form>
            </div>
        </div>
    </template>
</div>
