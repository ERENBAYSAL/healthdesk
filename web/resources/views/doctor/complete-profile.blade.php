<x-app-layout>
    <x-slot name="header">
        <h2 class="hd-page-title">{{ ($editing ?? false) ? __('doctor.edit_profile_title') : __('doctor.complete_profile_title') }}</h2>
    </x-slot>

    <div class="mx-auto max-w-3xl">
        <div class="hd-card">
            <div class="p-8">
                <form method="POST" action="{{ ($editing ?? false) ? route('doctor.profile.update') : route('doctor.profile.store') }}">
                    @csrf
                    @if($editing ?? false) @method('PATCH') @endif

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
                        <x-phone-input name="phone" id="phone" :value="old('phone', $doctor->phone ?? '')" />
                        <x-input-error :messages="$errors->get('phone')" class="mt-2" />
                    </div>

                    <div class="mt-5">
                        <label for="bio" class="hd-label">{{ __('doctor.bio') }}</label>
                        <textarea id="bio" name="bio" rows="4" class="hd-input" placeholder="{{ __('doctor.bio_placeholder') }}">{{ old('bio', $doctor->bio ?? '') }}</textarea>
                        <x-input-error :messages="$errors->get('bio')" class="mt-2" />
                    </div>

                    <div class="flex items-center justify-end mt-8">
                        <button class="hd-btn-primary">{{ ($editing ?? false) ? __('admin.save_changes') : __('doctor.save') }}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
