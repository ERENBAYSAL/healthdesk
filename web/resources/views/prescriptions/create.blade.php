<x-app-layout>
    <x-slot name="header">
        <h2 class="hd-page-title">{{ __('clinical.prescription_title') }} <span class="text-gray-400 font-sans text-lg">— {{ $appointment->patient->user->name }}</span></h2>
    </x-slot>

    <div class="mx-auto max-w-3xl">
        <div class="hd-card">
            <div class="p-8">
                <form method="POST" action="{{ route('prescriptions.store', $appointment) }}" x-data="medicineRows(@js([
                    'rows' => old('medicine_name') ? collect(old('medicine_name'))->map(fn ($name, $i) => ['name' => $name, 'dosage' => old('dosage')[$i] ?? ''])->values() : [['name' => '', 'dosage' => '']],
                    'allergies' => \App\Support\AllergyCheck::terms($appointment->patient),
                    'templates' => \App\Models\DoctorTemplate::options($appointment->doctor_id, 'prescription'),
                    'warning' => __('visit.allergy_warning'),
                ]))">
                    @csrf

                    <div>
                        <label for="notes" class="hd-label">{{ __('clinical.notes') }}</label>
                        <textarea id="notes" name="notes" rows="3" class="hd-input">{{ old('notes') }}</textarea>
                    </div>

                    <x-medicine-rows class="mt-6" />

                    <div class="flex items-center justify-end mt-8">
                        <button class="hd-btn-primary">{{ __('clinical.save_prescription') }}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
