<x-app-layout>
    <x-slot name="header">
        <h2 class="hd-page-title">{{ ($editing ?? false) ? __('patient.edit_title') : __('patient.create_title') }}</h2>
    </x-slot>

    <div class="mx-auto max-w-3xl">

        <form method="POST" action="{{ ($editing ?? false) ? route('patient.profile.update') : route('patient.profile.store') }}">
            @csrf
            @if($editing ?? false) @method('PATCH') @endif

            <div class="hd-card mb-6">
                <div class="hd-card-header"><h3 class="hd-card-title">{{ __('patient.identity_section') }}</h3></div>
                <div class="p-6 space-y-5">
                    <div>
                        <label for="tc_no" class="hd-label">{{ __('patient.tc_no') }}</label>
                        <input id="tc_no" class="hd-input" type="text" name="tc_no" value="{{ old('tc_no', $patient->tc_no ?? '') }}" required maxlength="11">
                        <x-input-error :messages="$errors->get('tc_no')" class="mt-2" />
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label for="birth_date" class="hd-label">{{ __('patient.birth_date') }}</label>
                            <input id="birth_date" class="hd-input" type="date" name="birth_date" value="{{ old('birth_date', $patient->birth_date ?? '') }}" required>
                        </div>
                        <div>
                            <label for="gender" class="hd-label">{{ __('patient.gender') }}</label>
                            <select id="gender" name="gender" class="hd-input">
                                <option value="">{{ __('patient.gender_unspecified') }}</option>
                                <option value="female" {{ old('gender', $patient->gender ?? '') == 'female' ? 'selected' : '' }}>{{ __('patient.gender_female') }}</option>
                                <option value="male" {{ old('gender', $patient->gender ?? '') == 'male' ? 'selected' : '' }}>{{ __('patient.gender_male') }}</option>
                                <option value="other" {{ old('gender', $patient->gender ?? '') == 'other' ? 'selected' : '' }}>{{ __('patient.gender_other') }}</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label for="phone" class="hd-label">{{ __('patient.phone') }}</label>
                        <x-phone-input name="phone" id="phone" :value="old('phone', $patient->phone ?? '')" required />
                    </div>

                    <div>
                        <label for="address" class="hd-label">{{ __('patient.address') }}</label>
                        <input id="address" class="hd-input" type="text" name="address" value="{{ old('address', $patient->address ?? '') }}">
                    </div>
                </div>
            </div>

            <div class="hd-card mb-6">
                <div class="hd-card-header"><h3 class="hd-card-title">{{ __('patient.medical_section') }}</h3></div>
                <div class="p-6 space-y-5">
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label for="blood_type" class="hd-label">{{ __('patient.blood_type') }}</label>
                            <select id="blood_type" name="blood_type" class="hd-input">
                                <option value="">{{ __('patient.blood_type_unknown') }}</option>
                                @foreach(['A+','A-','B+','B-','AB+','AB-','0+','0-'] as $bt)
                                    <option value="{{ $bt }}" {{ old('blood_type', $patient->blood_type ?? '') == $bt ? 'selected' : '' }}>{{ $bt }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="height_cm" class="hd-label">{{ __('patient.height') }}</label>
                            <input id="height_cm" class="hd-input" type="number" name="height_cm" value="{{ old('height_cm', $patient->height_cm ?? '') }}">
                        </div>
                    </div>

                    <div>
                        <label for="weight_kg" class="hd-label">{{ __('patient.weight') }}</label>
                        <input id="weight_kg" class="hd-input" type="number" name="weight_kg" value="{{ old('weight_kg', $patient->weight_kg ?? '') }}">
                    </div>

                    <div>
                        <label for="chronic_conditions" class="hd-label">{{ __('patient.chronic_conditions') }}</label>
                        <textarea id="chronic_conditions" name="chronic_conditions" rows="2" class="hd-input">{{ old('chronic_conditions', $patient->chronic_conditions ?? '') }}</textarea>
                    </div>

                    <div>
                        <label for="current_medications" class="hd-label">{{ __('patient.current_medications') }}</label>
                        <textarea id="current_medications" name="current_medications" rows="2" class="hd-input">{{ old('current_medications', $patient->current_medications ?? '') }}</textarea>
                    </div>

                    <div>
                        <label for="past_surgeries" class="hd-label">{{ __('patient.past_surgeries') }}</label>
                        <textarea id="past_surgeries" name="past_surgeries" rows="2" class="hd-input">{{ old('past_surgeries', $patient->past_surgeries ?? '') }}</textarea>
                    </div>

                    <div>
                        <label for="family_history" class="hd-label">{{ __('patient.family_history') }}</label>
                        <textarea id="family_history" name="family_history" rows="2" class="hd-input">{{ old('family_history', $patient->family_history ?? '') }}</textarea>
                    </div>
                </div>
            </div>

            <div class="hd-card mb-6">
                <div class="hd-card-header"><h3 class="hd-card-title">{{ __('patient.admin_section') }}</h3></div>
                <div class="p-6 space-y-5">
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label for="emergency_contact_name" class="hd-label">{{ __('patient.emergency_contact_name') }}</label>
                            <input id="emergency_contact_name" class="hd-input" type="text" name="emergency_contact_name" value="{{ old('emergency_contact_name', $patient->emergency_contact_name ?? '') }}">
                        </div>
                        <div>
                            <label for="emergency_contact_phone" class="hd-label">{{ __('patient.emergency_contact_phone') }}</label>
                            <x-phone-input name="emergency_contact_phone" id="emergency_contact_phone" :value="old('emergency_contact_phone', $patient->emergency_contact_phone ?? '')" />
                        </div>
                    </div>

                    <div>
                        <label for="reminder_preference" class="hd-label">{{ __('patient.reminder_preference') }}</label>
                        <select id="reminder_preference" name="reminder_preference" class="hd-input">
                            <option value="none" {{ old('reminder_preference', $patient->reminder_preference ?? 'none') == 'none' ? 'selected' : '' }}>{{ __('patient.reminder_none') }}</option>
                            <option value="sms" {{ old('reminder_preference', $patient->reminder_preference ?? '') == 'sms' ? 'selected' : '' }}>{{ __('patient.reminder_sms') }}</option>
                            <option value="email" {{ old('reminder_preference', $patient->reminder_preference ?? '') == 'email' ? 'selected' : '' }}>{{ __('patient.reminder_email') }}</option>
                        </select>
                    </div>

                    <label class="inline-flex items-center gap-2">
                        <input type="checkbox" name="organ_donor" value="1" class="border-gray-300 text-navy-700 focus:ring-navy-700" {{ old('organ_donor', $patient->organ_donor ?? false) ? 'checked' : '' }}>
                        <span class="text-sm text-gray-700">{{ __('patient.organ_donor') }}</span>
                    </label>
                </div>
            </div>

            <div class="flex items-center justify-end">
                <button class="hd-btn-primary">{{ ($editing ?? false) ? __('patient.update') : __('patient.save') }}</button>
            </div>
        </form>
    </div>
</x-app-layout>
