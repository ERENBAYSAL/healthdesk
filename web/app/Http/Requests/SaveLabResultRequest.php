<?php

namespace App\Http\Requests;

use App\Models\Appointment;
use Illuminate\Foundation\Http\FormRequest;

class SaveLabResultRequest extends FormRequest
{
    public function authorize(): bool
    {
        $appointment = $this->route('appointment');

        return $appointment instanceof Appointment
            && (bool) $this->user()?->can('manageRecords', $appointment);
    }

    public function rules(): array
    {
        return [
            'test_name' => ['required', 'string'],
            'result' => ['required', 'string'],
            'tested_at' => ['required', 'date'],
            'interpretation' => ['nullable', 'in:normal,high,low,abnormal'],
        ];
    }
}
