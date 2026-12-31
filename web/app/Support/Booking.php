<?php

namespace App\Support;

use App\Models\Appointment;
use App\Models\Patient;
use Carbon\CarbonInterface;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

class Booking
{
    /** Bos saate onayli randevu yazar; saat o arada dolduysa null dondurur. Kurallar once BookingRules ile denetlenir. */
    public static function create(Patient $patient, int $doctorId, CarbonInterface $at): ?Appointment
    {
        try {
            return DB::transaction(function () use ($patient, $doctorId, $at) {
                $taken = Appointment::where('doctor_id', $doctorId)->where('scheduled_at', $at)
                    ->whereIn('status', ['pending', 'confirmed'])->lockForUpdate()->exists();

                return $taken ? null : Appointment::create(['patient_id' => $patient->id, 'doctor_id' => $doctorId, 'scheduled_at' => $at, 'status' => 'confirmed']);
            });
        } catch (QueryException $e) {
            // Yalnizca butunluk ihlali "saat dolu" sayilir; diger hatalar gizlenmez.
            if (! str_starts_with((string) $e->getCode(), '23')) {
                throw $e;
            }

            return null;
        }
    }
}
