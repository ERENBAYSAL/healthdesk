@props(['patient'])

@php
    $formKey = 'patient_profile';
    $hasErrors = $errors->any() && old('form_key') === $formKey;
@endphp

<div x-data="{ open: {{ $hasErrors ? 'true' : 'false' }} }">
    <button type="button" @click="open = true" class="hd-btn-secondary">{{ __('patient.edit_button') }}</button>

    <template x-teleport="body">
        <div x-show="open" style="display:none;" class="fixed inset-0 z-[100] flex items-center justify-center p-4">
            <div class="absolute inset-0 bg-black/50" @click="open = false"></div>
            <div class="relative bg-white rounded-3xl shadow-lift w-full p-8 overflow-y-auto"
                 style="max-width: 640px; max-height: 90vh;"
                 x-show="open"
                 x-transition:enter="transition ease-out duration-150"
                 x-transition:enter-start="opacity-0 scale-95"
                 x-transition:enter-end="opacity-100 scale-100">

                <div class="flex items-center justify-between mb-6">
                    <h3 class="font-display text-xl text-navy-900">{{ __('patient.edit_title') }}</h3>
                    <button type="button" @click="open = false" style="width:32px;height:32px;border-radius:50%;" class="flex items-center justify-center text-gray-400 hover:text-gray-600 hover:bg-gray-100 transition-colors shrink-0">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <form method="POST" action="{{ route('patient.profile.update') }}">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="form_key" value="{{ $formKey }}">

                    <div class="mb-6">
                        <p class="hd-eyebrow mb-3">{{ __('patient.identity_section') }}</p>
                        <div class="space-y-4">
                            <div>
                                <label for="tc_no" class="hd-label">{{ __('patient.tc_no') }}</label>
                                <input id="tc_no" class="hd-input" type="text" name="tc_no" value="{{ old('tc_no', $patient->tc_no) }}" required maxlength="11">
                                <x-input-error :messages="$errors->get('tc_no')" class="mt-2" />
                            </div>

                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <label for="birth_date" class="hd-label">{{ __('patient.birth_date') }}</label>
                                    <input id="birth_date" class="hd-input" type="date" name="birth_date" value="{{ old('birth_date', $patient->birth_date) }}" required>
                                </div>
                                <div>
                                    <label for="gender" class="hd-label">{{ __('patient.gender') }}</label>
                                    <select id="gender" name="gender" class="hd-input">
                                        <option value="">{{ __('patient.gender_unspecified') }}</option>
                                        <option value="female" {{ old('gender', $patient->gender) == 'female' ? 'selected' : '' }}>{{ __('patient.gender_female') }}</option>
                                        <option value="male" {{ old('gender', $patient->gender) == 'male' ? 'selected' : '' }}>{{ __('patient.gender_male') }}</option>
                                        <option value="other" {{ old('gender', $patient->gender) == 'other' ? 'selected' : '' }}>{{ __('patient.gender_other') }}</option>
                                    </select>
                                </div>
                            </div>

                            <div>
                                <label for="phone" class="hd-label">{{ __('patient.phone') }}</label>
                                <x-phone-input name="phone" id="phone" :value="old('phone', $patient->phone)" required />
                            </div>

                            <div>
                                <label for="address" class="hd-label">{{ __('patient.address') }}</label>
                                <input id="address" class="hd-input" type="text" name="address" value="{{ old('address', $patient->address) }}">
                            </div>
                        </div>
                    </div>

                    <div class="mb-6 pt-6 border-t border-gray-100">
                        <p class="hd-eyebrow mb-3">{{ __('patient.medical_section') }}</p>
                        <div class="space-y-4">
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <label for="blood_type" class="hd-label">{{ __('patient.blood_type') }}</label>
                                    <select id="blood_type" name="blood_type" class="hd-input">
                                        <option value="">{{ __('patient.blood_type_unknown') }}</option>
                                        @foreach(['A+','A-','B+','B-','AB+','AB-','0+','0-'] as $bt)
                                            <option value="{{ $bt }}" {{ old('blood_type', $patient->blood_type) == $bt ? 'selected' : '' }}>{{ $bt }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label for="height_cm" class="hd-label">{{ __('patient.height') }}</label>
                                    <input id="height_cm" class="hd-input" type="number" name="height_cm" value="{{ old('height_cm', $patient->height_cm) }}">
                                </div>
                            </div>

                            <div>
                                <label for="weight_kg" class="hd-label">{{ __('patient.weight') }}</label>
                                <input id="weight_kg" class="hd-input" type="number" name="weight_kg" value="{{ old('weight_kg', $patient->weight_kg) }}">
                            </div>

                            <div>
                                <label for="chronic_conditions" class="hd-label">{{ __('patient.chronic_conditions') }}</label>
                                <textarea id="chronic_conditions" name="chronic_conditions" rows="2" class="hd-input">{{ old('chronic_conditions', $patient->chronic_conditions) }}</textarea>
                            </div>

                            <div>
                                <label for="current_medications" class="hd-label">{{ __('patient.current_medications') }}</label>
                                <textarea id="current_medications" name="current_medications" rows="2" class="hd-input">{{ old('current_medications', $patient->current_medications) }}</textarea>
                            </div>

                            <div>
                                <label for="past_surgeries" class="hd-label">{{ __('patient.past_surgeries') }}</label>
                                <textarea id="past_surgeries" name="past_surgeries" rows="2" class="hd-input">{{ old('past_surgeries', $patient->past_surgeries) }}</textarea>
                            </div>

                            <div>
                                <label for="family_history" class="hd-label">{{ __('patient.family_history') }}</label>
                                <textarea id="family_history" name="family_history" rows="2" class="hd-input">{{ old('family_history', $patient->family_history) }}</textarea>
                            </div>
                        </div>
                    </div>

                    <div class="mb-6 pt-6 border-t border-gray-100">
                        <p class="hd-eyebrow mb-3">{{ __('patient.admin_section') }}</p>
                        <div class="space-y-4">
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <label for="emergency_contact_name" class="hd-label">{{ __('patient.emergency_contact_name') }}</label>
                                    <input id="emergency_contact_name" class="hd-input" type="text" name="emergency_contact_name" value="{{ old('emergency_contact_name', $patient->emergency_contact_name) }}">
                                </div>
                                <div>
                                    <label for="emergency_contact_phone" class="hd-label">{{ __('patient.emergency_contact_phone') }}</label>
                                    <x-phone-input name="emergency_contact_phone" id="emergency_contact_phone" :value="old('emergency_contact_phone', $patient->emergency_contact_phone)" />
                                </div>
                            </div>

                            <div>
                                <label for="reminder_preference" class="hd-label">{{ __('patient.reminder_preference') }}</label>
                                <select id="reminder_preference" name="reminder_preference" class="hd-input">
                                    <option value="none" {{ old('reminder_preference', $patient->reminder_preference ?? 'none') == 'none' ? 'selected' : '' }}>{{ __('patient.reminder_none') }}</option>
                                    <option value="sms" {{ old('reminder_preference', $patient->reminder_preference) == 'sms' ? 'selected' : '' }}>{{ __('patient.reminder_sms') }}</option>
                                    <option value="email" {{ old('reminder_preference', $patient->reminder_preference) == 'email' ? 'selected' : '' }}>{{ __('patient.reminder_email') }}</option>
                                </select>
                            </div>

                            <label class="inline-flex items-center gap-2">
                                <input type="checkbox" name="organ_donor" value="1" class="border-gray-300 text-navy-700 focus:ring-navy-700" {{ old('organ_donor', $patient->organ_donor) ? 'checked' : '' }}>
                                <span class="text-sm text-gray-700">{{ __('patient.organ_donor') }}</span>
                            </label>
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-3">
                        <button type="button" @click="open = false" class="rounded-xl border border-slate-300 text-navy-900 text-sm font-semibold px-5 py-2.5 hover:bg-slate-50 transition-colors">{{ __('admin.cancel') }}</button>
                        <button type="submit" class="hd-btn-primary text-sm">{{ __('patient.update') }}</button>
                    </div>
                </form>
            </div>
        </div>
    </template>
</div>
