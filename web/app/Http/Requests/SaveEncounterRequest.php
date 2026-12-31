<?php

namespace App\Http\Requests;

use App\Models\Appointment;
use Illuminate\Foundation\Http\FormRequest;

class SaveEncounterRequest extends FormRequest
{
    use ConfirmsAllergies;

    /** Recete bolumu acilip bos birakilan satirlar gonderilmemis sayilir. */
    protected function prepareForValidation(): void
    {
        $names = (array) $this->input('medicine_name', []);
        $dosages = (array) $this->input('dosage', []);
        $keep = array_filter(array_keys($names), fn ($i) => filled($names[$i]) || filled($dosages[$i] ?? null));

        $this->merge([
            'medicine_name' => array_values(array_map(fn ($i) => $names[$i], $keep)),
            'dosage' => array_values(array_map(fn ($i) => $dosages[$i] ?? null, $keep)),
        ]);
    }

    /** Yalnizca randevunun kendi doktoru; dogrulama hatasi sahiplik hatasindan once gosterilmez. */
    public function authorize(): bool
    {
        $appointment = $this->route('appointment');

        return $appointment instanceof Appointment
            && (bool) $this->user()?->can('manageRecords', $appointment);
    }

    public function rules(): array
    {
        return [
            'chief_complaint' => ['required', 'string', 'max:2000'],
            'findings' => ['nullable', 'string', 'max:5000'],
            'diagnosis' => ['required', 'string', 'max:1000'],
            'plan' => ['nullable', 'string', 'max:5000'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'medicine_name' => ['nullable', 'array', 'max:20'],
            'medicine_name.*' => ['required', 'string', 'max:255'],
            'dosage.*' => ['required', 'string', 'max:255'],
            'follow_up_at' => ['nullable', 'date', 'after:now'],
        ];
    }

    public function attributes(): array
    {
        return [
            'chief_complaint' => __('clinical.encounter_complaint'),
            'findings' => __('clinical.encounter_findings'),
            'diagnosis' => __('clinical.encounter_diagnosis'),
            'plan' => __('clinical.encounter_plan'),
            'medicine_name.*' => __('clinical.medicine_name'),
            'dosage.*' => __('clinical.dosage'),
            'follow_up_at' => __('visit.follow_up'),
        ];
    }
}
