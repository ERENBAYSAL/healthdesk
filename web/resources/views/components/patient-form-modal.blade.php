@props(['patient' => null, 'triggerLabel', 'triggerClass' => 'hd-btn-sm hd-btn-sm--neutral'])

@php
    $isEdit = $patient !== null;
    $formKey = $isEdit ? 'edit_patient_' . $patient->id : 'create_patient';
    $action = $isEdit ? route('admin.patients.update', $patient) : route('admin.patients.store');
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

                <h3 class="font-display text-xl text-navy-900 mb-6">{{ $isEdit ? __('admin.edit_patient') : __('admin.add_new_patient') }}</h3>

                <form method="POST" action="{{ $action }}">
                    @csrf
                    @if($isEdit) @method('PATCH') @endif
                    <input type="hidden" name="form_key" value="{{ $formKey }}">

                    <div>
                        <label class="hd-label">{{ __('admin.full_name') }}</label>
                        <input class="hd-input" type="text" name="name" value="{{ $isActive ? old('name') : ($patient->user->name ?? '') }}" required>
                        <x-input-error :messages="$errors->get('name')" class="mt-2" />
                    </div>

                    <div class="mt-5">
                        <label class="hd-label">{{ __('admin.email') }}</label>
                        <input class="hd-input" type="email" name="email" value="{{ $isActive ? old('email') : ($patient->user->email ?? '') }}" required>
                        <x-input-error :messages="$errors->get('email')" class="mt-2" />
                    </div>

                    <div class="mt-5">
                        <label class="hd-label">{{ __('patient.tc_no') }}</label>
                        <input class="hd-input" type="text" name="tc_no" value="{{ $isActive ? old('tc_no') : ($patient->tc_no ?? '') }}" required maxlength="11">
                        <x-input-error :messages="$errors->get('tc_no')" class="mt-2" />
                    </div>

                    <div class="mt-5">
                        <label class="hd-label">{{ __('patient.birth_date') }}</label>
                        <input class="hd-input" type="date" name="birth_date" value="{{ $isActive ? old('birth_date') : ($patient->birth_date ?? '') }}" required>
                        <x-input-error :messages="$errors->get('birth_date')" class="mt-2" />
                    </div>

                    <div class="mt-5">
                        <label class="hd-label">{{ __('patient.phone') }}</label>
                        <x-phone-input name="phone" :id="'phone_' . $formKey" :value="$isActive ? old('phone') : ($patient->phone ?? '')" required />
                        <x-input-error :messages="$errors->get('phone')" class="mt-2" />
                    </div>

                    @if(!$isEdit)
                        <div class="mt-5">
                            <label class="hd-label">{{ __('admin.temporary_password') }}</label>
                            <input class="hd-input" type="password" name="password" required>
                            <x-input-error :messages="$errors->get('password')" class="mt-2" />
                        </div>
                    @else
                        <div class="mt-5 pt-5 border-t border-gray-100">
                            <label class="inline-flex items-center gap-2">
                                <input type="checkbox" name="has_sgk" value="1" class="border-gray-300 text-navy-700 focus:ring-navy-700" {{ ($isActive ? old('has_sgk') : $patient->has_sgk) ? 'checked' : '' }}>
                                <span class="text-sm text-gray-700">{{ __('admin.has_sgk') }}</span>
                            </label>
                            <p class="text-xs text-gray-400 mt-1.5">{{ __('admin.has_sgk_hint') }}</p>
                        </div>

                        <div class="mt-5 pt-5 border-t border-gray-100">
                            <label class="hd-label">{{ __('admin.new_password') }}</label>
                            <input class="hd-input" type="password" name="new_password">
                            <p class="text-xs text-gray-400 mt-1.5">{{ __('admin.new_password_hint') }}</p>
                            <x-input-error :messages="$errors->get('new_password')" class="mt-2" />
                        </div>
                    @endif

                    <div class="flex items-center justify-end gap-3 mt-8">
                        <button type="button" @click="open = false" class="rounded-xl border border-slate-300 text-navy-900 text-sm font-semibold px-5 py-2.5 hover:bg-slate-50 transition-colors">{{ __('admin.cancel') }}</button>
                        <button type="submit" class="hd-btn-primary text-sm">{{ $isEdit ? __('admin.save_changes') : __('admin.save_patient') }}</button>
                    </div>
                </form>
            </div>
        </div>
    </template>
</div>
