<?php

namespace App\Policies;

use App\Models\Prescription;
use App\Models\User;

class PrescriptionPolicy
{
    /** PDF indirme: yalnizca recetenin kendi hastasi. */
    public function view(User $user, Prescription $prescription): bool
    {
        $patient = $user->role === 'patient' ? $user->patient : null;

        return $patient !== null && $prescription->appointment?->patient_id === $patient->id;
    }
}
