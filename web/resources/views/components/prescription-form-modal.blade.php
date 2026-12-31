@props(['appointment', 'suffix' => ''])

@php
    $formKey = 'prescription_' . $appointment->id . $suffix;
    $isActive = old('form_key') === $formKey;
@endphp

<div x-data="medicineRows(@js([
        'open' => $isActive,
        'rows' => $isActive && old('medicine_name') ? collect(old('medicine_name'))->map(fn ($name, $i) => ['name' => $name, 'dosage' => old('dosage')[$i] ?? ''])->values() : [['name' => '', 'dosage' => '']],
        'allergies' => \App\Support\AllergyCheck::terms($appointment->patient),
        'templates' => \App\Models\DoctorTemplate::options($appointment->doctor_id, 'prescription'),
        'warning' => __('visit.allergy_warning'),
     ]))"
     class="inline-block">
    <button type="button" @click="open = true" class="hd-btn-sm hd-btn-sm--neutral">{{ __('dashboard.write_prescription') }}</button>

    <template x-teleport="body">
        <div x-show="open" style="display:none;" class="fixed inset-0 z-[100] flex items-center justify-center p-4">
            <div class="absolute inset-0 bg-black/50" @click="open = false"></div>
            <div class="relative bg-white rounded-3xl shadow-lift w-full p-8 overflow-y-auto"
                 style="max-width: 520px; max-height: 90vh;"
                 x-show="open"
                 x-transition:enter="transition ease-out duration-150"
                 x-transition:enter-start="opacity-0 scale-95"
                 x-transition:enter-end="opacity-100 scale-100">

                <button type="button" @click="open = false" class="absolute top-4 right-4 text-gray-300 hover:text-gray-500 transition-colors">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>

                <h3 class="font-display text-xl text-navy-900 mb-1">{{ __('clinical.prescription_title') }}</h3>
                <p class="text-sm text-gray-400 mb-6">{{ $appointment->patient->user->name }}</p>

                <form method="POST" action="{{ route('prescriptions.store', $appointment) }}">
                    @csrf
                    <input type="hidden" name="form_key" value="{{ $formKey }}">

                    <div>
                        <label class="hd-label">{{ __('clinical.notes') }}</label>
                        <textarea name="notes" rows="2" class="hd-input">{{ $isActive ? old('notes') : '' }}</textarea>
                    </div>

                    <x-medicine-rows class="mt-5" />

                    <div class="flex items-center justify-end gap-3 mt-8">
                        <button type="button" @click="open = false" class="rounded-xl border border-slate-300 text-navy-900 text-sm font-semibold px-5 py-2.5 hover:bg-slate-50 transition-colors">{{ __('admin.cancel') }}</button>
                        <button type="submit" class="hd-btn-primary text-sm">{{ __('clinical.save_prescription') }}</button>
                    </div>
                </form>
            </div>
        </div>
    </template>
</div>
