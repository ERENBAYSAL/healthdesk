@props(['doctor' => null, 'triggerLabel', 'triggerClass' => 'hd-btn-sm hd-btn-sm--neutral'])

@php
    $isEdit = $doctor !== null;
    $formKey = $isEdit ? 'edit_doctor_' . $doctor->id : 'create_doctor';
    $action = $isEdit ? route('admin.doctors.update', $doctor) : route('admin.doctors.store');
    $isActive = old('form_key') === $formKey;
@endphp

<div x-data="{ open: {{ $isActive ? 'true' : 'false' }} }" class="inline-block">
    <button type="button" @click="open = true" class="{{ $triggerClass }}">{{ $triggerLabel }}</button>

    <template x-teleport="body">
        <div x-show="open" style="display:none;" class="fixed inset-0 z-[100] flex items-center justify-center p-4">
            <div class="absolute inset-0 bg-black/50" @click="open = false"></div>
            <div class="relative bg-white rounded-3xl shadow-lift w-full p-8 overflow-y-auto"
                 style="max-width: 480px; max-height: 90vh;"
                 x-show="open"
                 x-transition:enter="transition ease-out duration-150"
                 x-transition:enter-start="opacity-0 scale-95"
                 x-transition:enter-end="opacity-100 scale-100">

                <button type="button" @click="open = false" class="absolute top-4 right-4 text-gray-300 hover:text-gray-500 transition-colors">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>

                <h3 class="font-display text-xl text-navy-900 mb-6">{{ $isEdit ? __('admin.edit_doctor') : __('admin.add_new_doctor') }}</h3>

                <form method="POST" action="{{ $action }}">
                    @csrf
                    @if($isEdit) @method('PATCH') @endif
                    <input type="hidden" name="form_key" value="{{ $formKey }}">

                    <div>
                        <label class="hd-label">{{ __('admin.full_name') }}</label>
                        <input class="hd-input" type="text" name="name" value="{{ $isActive ? old('name') : ($doctor->user->name ?? '') }}" required>
                        <x-input-error :messages="$errors->get('name')" class="mt-2" />
                    </div>

                    <div class="mt-5">
                        <label class="hd-label">{{ __('admin.email') }}</label>
                        <input class="hd-input" type="email" name="email" value="{{ $isActive ? old('email') : ($doctor->user->email ?? '') }}" required>
                        <x-input-error :messages="$errors->get('email')" class="mt-2" />
                    </div>

                    <div class="mt-5">
                        <label class="hd-label">{{ __('doctor.specialty') }}</label>
                        @php $currentSpecialty = $isActive ? old('specialty') : ($doctor->specialty ?? ''); @endphp
                        <select class="hd-input" name="specialty" required>
                            <option value="" disabled @selected(!in_array($currentSpecialty, \App\Support\Specialties::keys(), true))>&mdash;</option>
                            @foreach(\App\Support\Specialties::keys() as $specialtyKey)
                                <option value="{{ $specialtyKey }}" @selected($currentSpecialty === $specialtyKey)>{{ __('specialties.' . $specialtyKey) }}</option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('specialty')" class="mt-2" />
                    </div>

                    <div class="mt-5">
                        <label class="hd-label">{{ __('admin.consultation_fee') }}</label>
                        <input class="hd-input" type="number" name="consultation_fee" min="0" max="100000" step="0.01" value="{{ $isActive ? old('consultation_fee') : ($doctor->consultation_fee ?? 500) }}" required>
                        <p class="text-xs text-gray-400 mt-1.5">{{ __('admin.consultation_fee_hint') }}</p>
                        <x-input-error :messages="$errors->get('consultation_fee')" class="mt-2" />
                    </div>

                    @if(!$isEdit)
                        <div class="mt-5">
                            <label class="hd-label">{{ __('admin.temporary_password') }}</label>
                            <input class="hd-input" type="password" name="password" required>
                            <x-input-error :messages="$errors->get('password')" class="mt-2" />
                        </div>
                    @else
                        <div class="mt-5 pt-5 border-t border-gray-100">
                            <label class="hd-label">{{ __('admin.new_password') }}</label>
                            <input class="hd-input" type="password" name="new_password">
                            <p class="text-xs text-gray-400 mt-1.5">{{ __('admin.new_password_hint') }}</p>
                            <x-input-error :messages="$errors->get('new_password')" class="mt-2" />
                        </div>
                    @endif

                    <div class="flex items-center justify-end gap-3 mt-8">
                        <button type="button" @click="open = false" class="rounded-xl border border-slate-300 text-navy-900 text-sm font-semibold px-5 py-2.5 hover:bg-slate-50 transition-colors">{{ __('admin.cancel') }}</button>
                        <button type="submit" class="hd-btn-primary text-sm">{{ $isEdit ? __('admin.save_changes') : __('admin.save_doctor') }}</button>
                    </div>
                </form>
            </div>
        </div>
    </template>
</div>
