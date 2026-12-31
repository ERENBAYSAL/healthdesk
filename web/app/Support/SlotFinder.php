<?php

namespace App\Support;

use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\Patient;
use Illuminate\Support\Carbon;

class SlotFinder
{
    public const HORIZON_DAYS = 30;

    /** Bu kurallardan biri gunun ilk saatinde ihlal ediliyorsa o gun hic saat sunulmaz. */
    private const DAY_BLOCKERS = [
        'flash.booking_blocked_no_show',
        'flash.booking_too_far',
        'flash.booking_outside_hours',
        'flash.clinic_closed_day',
        'flash.doctor_on_leave',
    ];

    /**
     * Bir doktorun bir gundeki bos saatleri; hasta API'si ve personel ekrani ortak kullanir.
     *
     * @return array{slots: list<array{time: string, starts_at: string}>, message: ?string}
     */
    public static function forDate(Patient $patient, Doctor $doctor, Carbon $date): array
    {
        $date = $date->copy()->startOfDay();
        $slotMinutes = max(1, (int) config('clinic.slot_minutes'));
        [$startHour, $startMinute] = array_map('intval', explode(':', (string) config('clinic.start_time')));
        [$endHour, $endMinute] = array_map('intval', explode(':', (string) config('clinic.end_time')));

        $cursor = $date->copy()->setTime($startHour, $startMinute);
        $end = $date->copy()->setTime($endHour, $endMinute);

        $violation = BookingRules::violation($patient, $doctor->id, $cursor->copy());

        if ($violation && in_array($violation['key'], self::DAY_BLOCKERS, true)) {
            return ['slots' => [], 'message' => __($violation['key'], $violation['replace'])];
        }

        // Doktorun dolu saatleri ve hastanin o gunku kendi (baska doktorla) randevulari.
        $taken = Appointment::whereIn('status', ['pending', 'confirmed'])
            ->whereBetween('scheduled_at', [$date->copy()->startOfDay(), $date->copy()->endOfDay()])
            ->where(fn ($query) => $query->where('doctor_id', $doctor->id)->orWhere('patient_id', $patient->id))
            ->get(['scheduled_at'])
            ->map(fn (Appointment $appointment) => $appointment->scheduled_at->format('H:i'))
            ->all();

        $slots = [];

        while ($cursor->lt($end)) {
            $time = $cursor->format('H:i');

            if ($cursor->isFuture() && ! in_array($time, $taken, true)) {
                $slots[] = ['time' => $time, 'starts_at' => $cursor->toIso8601String()];
            }

            $cursor->addMinutes($slotMinutes);
        }

        return ['slots' => $slots, 'message' => null];
    }
}
