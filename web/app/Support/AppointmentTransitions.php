<?php

namespace App\Support;

use App\Models\Appointment;

class AppointmentTransitions
{
    /**
     * Doktorun uygulayabilecegi durum gecisleri.
     * Tamamlandi, iptal ve gelmedi son durumdur; yonetici duzeltmeleri ayri bir yoldan yapilir.
     */
    public static function allows(Appointment $appointment, string $to): bool
    {
        $started = $appointment->scheduled_at->lte(now());

        return match ($appointment->status) {
            'pending' => in_array($to, ['confirmed', 'cancelled'], true),
            'confirmed' => match ($to) {
                'cancelled' => true,
                'completed', 'no_show' => $started,
                default => false,
            },
            default => false,
        };
    }

    /** "Gelecek misiniz?" sorusu randevudan bir gun once acilir, randevu saatinde kapanir. */
    public static function attendanceOpen(Appointment $appointment): bool
    {
        return $appointment->status === 'confirmed'
            && $appointment->scheduled_at->isFuture()
            && $appointment->scheduled_at->lte(today()->addDay()->endOfDay());
    }

    /** Hasta yalnizca baslamamis ve henuz sonuclanmamis randevusunu iptal edebilir. */
    public static function patientCanCancel(Appointment $appointment): bool
    {
        return in_array($appointment->status, ['pending', 'confirmed'], true)
            && $appointment->scheduled_at->isFuture();
    }
}
