<x-app-layout>
    <x-slot name="header">
        <h2 class="hd-page-title">{{ __('clinical.lab_title') }} <span class="text-gray-400 font-sans text-lg">— {{ $appointment->patient->user->name }}</span></h2>
    </x-slot>

    <div class="mx-auto max-w-3xl">
        <div class="hd-card p-8">
            <p class="text-sm text-gray-500 mb-6">{{ __('clinical.lab_hint') }}</p>

            <form method="POST" action="{{ route('lab-results.store', $appointment) }}">
                @csrf

                <div>
                    <label for="test_name" class="hd-label">{{ __('clinical.test_name') }}</label>
                    <select id="test_name" name="test_name" class="hd-input" required>
                        <option value="">{{ __('clinical.choose') }}</option>
                        @foreach($testOptions as $option)
                            <option value="{{ $option }}" {{ old('test_name') == $option ? 'selected' : '' }}>{{ $option }}</option>
                        @endforeach
                    </select>
                    <x-input-error :messages="$errors->get('test_name')" class="mt-2" />
                </div>

                <div class="mt-4">
                    <label for="result" class="hd-label">{{ __('clinical.measured_value') }}</label>
                    <input id="result" class="hd-input" type="text" name="result" value="{{ old('result') }}" required placeholder="{{ __('clinical.measured_placeholder') }}">
                    <x-input-error :messages="$errors->get('result')" class="mt-2" />
                </div>

                <div class="mt-4">
                    <label for="interpretation" class="hd-label">{{ __('clinical.interpretation') }}</label>
                    <select id="interpretation" name="interpretation" class="hd-input">
                        <option value="normal">{{ __('clinical.interpretation_normal') }}</option>
                        <option value="high">{{ __('clinical.interpretation_high') }}</option>
                        <option value="low">{{ __('clinical.interpretation_low') }}</option>
                        <option value="abnormal">{{ __('clinical.interpretation_abnormal') }}</option>
                    </select>
                </div>

                <div class="mt-4">
                    <label for="tested_at" class="hd-label">{{ __('clinical.date') }}</label>
                    <input id="tested_at" class="hd-input" type="date" name="tested_at" value="{{ old('tested_at', date('Y-m-d')) }}" required>
                    <x-input-error :messages="$errors->get('tested_at')" class="mt-2" />
                </div>

                <div class="flex items-center justify-end mt-6">
                    <button class="hd-btn-primary">{{ __('clinical.save_lab') }}</button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
