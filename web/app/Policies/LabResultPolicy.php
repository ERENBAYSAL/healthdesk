<?php

namespace App\Policies;

use App\Models\LabResult;
use App\Models\User;

class LabResultPolicy
{
    /** Rapor dosyasi: kendi hastasi, kaydi giren doktor ve yonetici. */
    public function view(User $user, LabResult $labResult): bool
    {
        return match ($user->role) {
            'admin' => true,
            'patient' => $user->patient !== null && $labResult->patient_id === $user->patient->id,
            'doctor' => $user->doctor !== null && $labResult->doctor_id === $user->doctor->id,
            default => false,
        };
    }
}
