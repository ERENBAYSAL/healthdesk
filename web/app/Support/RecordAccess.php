<?php

namespace App\Support;

use App\Models\Doctor;
use App\Models\Patient;
use App\Models\RecordPermission;
use Illuminate\Support\Collection;

/** Hastanin tam gecmisini hangi doktorun gorebilecegi. Doktorun kendi kayitlari ve acil bilgiler her zaman aciktir. */
class RecordAccess
{
    public static function allows(Patient $patient, int $doctorId): bool
    {
        $own = RecordPermission::where('patient_id', $patient->id)->where('doctor_id', $doctorId)->value('allowed');

        return $own === null ? (bool) $patient->share_by_default : (bool) $own;
    }

    /** @return Collection<int, covariant array{doctor: Doctor, allowed: bool}> hastanin randevu aldigi doktorlar */
    public static function doctors(Patient $patient): Collection
    {
        $ids = $patient->appointments()->whereIn('status', ['confirmed', 'completed'])->distinct()->pluck('doctor_id');
        $rules = RecordPermission::where('patient_id', $patient->id)->pluck('allowed', 'doctor_id');

        return Doctor::with('user')->whereIn('id', $ids)->get()
            ->sortBy('user.name')
            ->map(fn (Doctor $doctor) => ['doctor' => $doctor, 'allowed' => (bool) ($rules[$doctor->id] ?? $patient->share_by_default)])
            ->values();
    }

    public static function setDefault(Patient $patient, bool $allowed): void
    {
        // Yeni secim yalnizca bundan sonraki doktorlar icindir; mevcut doktorlarin durumu degismez.
        foreach (self::doctors($patient) as $row) {
            RecordPermission::firstOrCreate(['patient_id' => $patient->id, 'doctor_id' => $row['doctor']->id], ['allowed' => $row['allowed']]);
        }

        $patient->forceFill(['share_by_default' => $allowed])->save();
    }

    /** Hastanin randevu almadigi doktor icin izin yazilmaz. */
    public static function set(Patient $patient, int $doctorId, bool $allowed): bool
    {
        if (! self::doctors($patient)->contains(fn (array $row) => $row['doctor']->id === $doctorId)) {
            return false;
        }

        RecordPermission::updateOrCreate(['patient_id' => $patient->id, 'doctor_id' => $doctorId], ['allowed' => $allowed]);

        return true;
    }
}
