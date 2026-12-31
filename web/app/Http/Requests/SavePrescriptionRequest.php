<?php

namespace App\Http\Requests;

use App\Models\Appointment;
use Illuminate\Foundation\Http\FormRequest;

class SavePrescriptionRequest extends FormRequest
{
    use ConfirmsAllergies;

    public function authorize(): bool
    {
        $appointment = $this->route('appointment');

        return $appointment instanceof Appointment
            && (bool) $this->user()?->can('manageRecords', $appointment);
    }

    public function rules(): array
    {
        return [
            'notes' => ['nullable', 'string'],
            'medicine_name' => ['required', 'array', 'min:1'],
            'medicine_name.*' => ['required', 'string'],
            'dosage' => ['required', 'array', 'size:' . count((array) $this->input('medicine_name', []))],
            'dosage.*' => ['required', 'string'],
        ];
    }
}
