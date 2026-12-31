<?php

namespace App\Http\Requests;

use App\Support\Specialties;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveDoctorProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'doctor';
    }

    public function rules(): array
    {
        return [
            'specialty' => ['required', 'string', Rule::in(Specialties::keys())],
            'phone' => ['nullable', 'string'],
            'bio' => ['nullable', 'string'],
        ];
    }
}
