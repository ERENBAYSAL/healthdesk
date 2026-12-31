<?php

namespace App\Policies;

use App\Models\Appointment;
use App\Models\User;

class AppointmentPolicy
{
    /** Recete, tetkik, fatura ve muayene notu: yalnizca randevunun kendi doktoru. */
    public function manageRecords(User $user, Appointment $appointment): bool
    {
        $doctor = $user->role === 'doctor' ? $user->doctor : null;

        return $doctor !== null && $appointment->doctor_id === $doctor->id;
    }
}
