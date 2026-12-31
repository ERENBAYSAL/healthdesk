@props(['required' => true])

{{-- medicineRows Alpine bileseninin icinde kullanilir: sablon secimi, satirlar ve alerji uyarisi. --}}
<div {{ $attributes }}>
    <template x-if="templates.length">
        <select class="hd-input mb-3" aria-label="{{ __('visit.use_template') }}" @change="useTemplate($event.target.value); $event.target.value = ''">
            <option value="">{{ __('visit.use_template') }}</option>
            <template x-for="template in templates" :key="template.id"><option :value="template.id" x-text="template.name"></option></template>
        </select>
    </template>

    <div class="space-y-3">
        <template x-for="(med, idx) in medicines" :key="idx">
            <div class="grid grid-cols-2 gap-3">
                <input class="hd-input" type="text" name="medicine_name[]" x-model="med.name" placeholder="{{ __('clinical.medicine_name') }}" aria-label="{{ __('clinical.medicine_name') }}" :required="{{ $required ? 'true' : '!!med.dosage' }}">
                <div class="flex gap-2">
                    <input class="hd-input min-w-0 flex-1" type="text" name="dosage[]" x-model="med.dosage" placeholder="{{ __('clinical.dosage_placeholder') }}" aria-label="{{ __('clinical.dosage') }}" :required="{{ $required ? 'true' : '!!med.name' }}">
                    <button type="button" x-show="medicines.length > 1" @click="medicines.splice(idx, 1)" class="shrink-0 px-1 text-slate-400 hover:text-red-600" aria-label="{{ __('visit.remove') }}">{{ \App\Support\Icons::svg('close', 'w-4 h-4', '2') }}</button>
                </div>
            </div>
        </template>
    </div>

    <button type="button" @click="add()" class="mt-3 text-sm font-semibold text-teal-700 hover:text-teal-900">{{ __('clinical.add_medicine') }}</button>

    <div x-show="warnings.length" x-cloak class="mt-4 rounded-2xl border border-red-200 bg-red-50 p-4 text-sm text-red-900" role="alert">
        <template x-for="text in warnings" :key="text"><p class="font-semibold" x-text="text"></p></template>
        <label class="mt-3 flex items-start gap-3"><input type="checkbox" name="allergy_ack" value="1" class="mt-0.5 rounded border-red-300 text-red-600 focus:ring-red-500" :required="warnings.length > 0" :disabled="!warnings.length"><span>{{ __('visit.allergy_ack') }}</span></label>
    </div>
    <x-input-error :messages="$errors->get('allergy_ack')" class="mt-2" />
</div>
