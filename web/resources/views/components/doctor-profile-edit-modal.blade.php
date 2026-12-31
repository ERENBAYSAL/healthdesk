@props(['doctor'])

@php
    $formKey = 'doctor_profile';
    $hasErrors = $errors->any() && old('form_key') === $formKey;
@endphp

<div x-data="{ open: {{ $hasErrors ? 'true' : 'false' }} }">
    <button type="button" @click="open = true" class="hd-btn-secondary">{{ __('patient.edit_button') }}</button>

    <template x-teleport="body">
        <div x-show="open" style="display:none;" class="fixed inset-0 z-[100] flex items-center justify-center p-4">
            <div class="absolute inset-0 bg-black/50" @click="open = false"></div>
            <div class="relative bg-white rounded-3xl shadow-lift w-full p-8 overflow-y-auto"
                 style="max-width: 560px; max-height: 90vh;"
                 x-show="open"
                 x-transition:enter="transition ease-out duration-150"
                 x-transition:enter-start="opacity-0 scale-95"
                 x-transition:enter-end="opacity-100 scale-100">

                <div class="flex items-center justify-between mb-6">
                    <h3 class="font-display text-xl text-navy-900">{{ __('doctor.edit_profile_title') }}</h3>
                    <button type="button" @click="open = false" style="width:32px;height:32px;border-radius:50%;" class="flex items-center justify-center text-gray-400 hover:text-gray-600 hover:bg-gray-100 transition-colors shrink-0">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <form method="POST" action="{{ route('doctor.profile.update') }}">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="form_key" value="{{ $formKey }}">

                    <div>
                        <label for="specialty" class="hd-label">{{ __('doctor.specialty') }}</label>
                        @php $currentSpecialty = (old('specialty', $doctor->specialty ?? '')); @endphp
<select id="specialty" class="hd-input" name="specialty" required>
                            <option value="" disabled @selected(!in_array($currentSpecialty, \App\Support\Specialties::keys(), true))>&mdash;</option>
                            @foreach(\App\Support\Specialties::keys() as $specialtyKey)
                                <option value="{{ $specialtyKey }}" @selected($currentSpecialty === $specialtyKey)>{{ __('specialties.' . $specialtyKey) }}</option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('specialty')" class="mt-2" />
                    </div>

                    <div class="mt-5">
                        <label for="phone" class="hd-label">{{ __('doctor.phone') }}</label>
                        <x-phone-input name="phone" id="phone" :value="old('phone', $doctor->phone)" />
                        <x-input-error :messages="$errors->get('phone')" class="mt-2" />
                    </div>

                    <div class="mt-5">
                        <label for="bio" class="hd-label">{{ __('doctor.bio') }}</label>
                        <textarea id="bio" name="bio" rows="4" class="hd-input" placeholder="{{ __('doctor.bio_placeholder') }}">{{ old('bio', $doctor->bio) }}</textarea>
                        <x-input-error :messages="$errors->get('bio')" class="mt-2" />
                    </div>

                    <div class="flex items-center justify-end gap-3 mt-8">
                        <button type="button" @click="open = false" class="rounded-xl border border-slate-300 text-navy-900 text-sm font-semibold px-5 py-2.5 hover:bg-slate-50 transition-colors">{{ __('admin.cancel') }}</button>
                        <button type="submit" class="hd-btn-primary text-sm">{{ __('admin.save_changes') }}</button>
                    </div>
                </form>
            </div>
        </div>
    </template>
</div>
