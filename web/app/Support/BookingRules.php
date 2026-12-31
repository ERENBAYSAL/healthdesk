<?php

namespace App\Support;

use App\Models\Appointment;
use App\Models\Patient;
use App\Models\TimeOff;
use Carbon\CarbonInterface;

class BookingRules
{
    /**
     * Randevu alma kurallarini sirayla denetler (web, API ve bekleme listesi ortak kullanir).
     * Ihlal varsa ceviri anahtarini ve parametrelerini dondurur, yoksa null.
     *
     * @return array{key: string, replace: array<string, mixed>}|null
     */
    public static function violation(Patient $patient, int $doctorId, CarbonInterface $at): ?array
    {
        $recentNoShow = Appointment::where('patient_id', $patient->id)
            ->where('status', 'no_show')
            ->where('updated_at', '>=', now()->subDays(7))
            ->orderByDesc('updated_at')
            ->first();

        if ($recentNoShow) {
            return [
                'key' => 'flash.booking_blocked_no_show',
                'replace' => ['date' => $recentNoShow->updated_at->copy()->addDays(7)->format('d.m.Y')],
            ];
        }

        if ($violation = self::slotViolation($doctorId, $at)) {
            return $violation;
        }

        $busy = Appointment::where('patient_id', $patient->id)
            ->whereIn('status', ['pending', 'confirmed'])
            ->where('scheduled_at', $at)
            ->exists();

        if ($busy) {
            return ['key' => 'flash.patient_double_booked', 'replace' => []];
        }

        return null;
    }

    /**
     * En ileri tarih, saat, acik gun, izin ve randevu araligi kurallari (hastadan bagimsiz olanlar).
     *
     * @return array{key: string, replace: array<string, mixed>}|null
     */
    public static function slotViolation(int $doctorId, CarbonInterface $at): ?array
    {
        if ($at->gt(today()->addDays(SlotFinder::HORIZON_DAYS)->endOfDay())) {
            return ['key' => 'flash.booking_too_far', 'replace' => ['days' => SlotFinder::HORIZON_DAYS]];
        }

        $time = $at->format('H:i');
        if (! in_array($at->dayOfWeekIso, config('clinic.open_days'), true)
            || $time < config('clinic.start_time')
            || $time >= config('clinic.end_time')) {
            return ['key' => 'flash.booking_outside_hours', 'replace' => []];
        }

        if ($off = TimeOff::covering($doctorId, $at)) {
            return [
                'key' => $off->doctor_id === null ? 'flash.clinic_closed_day' : 'flash.doctor_on_leave',
                'replace' => [],
            ];
        }

        $slot = max(1, (int) config('clinic.slot_minutes'));
        [$startHour, $startMinute] = array_map('intval', explode(':', config('clinic.start_time')));
        $offset = $at->hour * 60 + $at->minute - ($startHour * 60 + $startMinute);

        if ($at->second !== 0 || $offset % $slot !== 0) {
            return ['key' => 'flash.booking_invalid_slot', 'replace' => ['minutes' => $slot]];
        }

        return null;
    }
}
