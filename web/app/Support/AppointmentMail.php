<?php

namespace App\Support;

use App\Mail\AppointmentStatusMail;
use App\Models\Appointment;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class AppointmentMail
{
    /**
     * Hastaya randevu durum e-postasi gonderir (kuyruga alinabilir).
     * Hata olursa ana islem bozulmaz, hata gunluge yazilir.
     */
    public static function sendStatus(Appointment $appointment, string $status): void
    {
        try {
            $appointment->loadMissing('patient.user', 'doctor.user');

            $email = $appointment->patient?->contactUser()?->email;

            if ($email) {
                Mail::to($email)->send(new AppointmentStatusMail($appointment, $status));
            }
        } catch (\Throwable $e) {
            Log::error('Randevu e-postasi gonderilemedi: ' . $e->getMessage());
        }
    }
}
