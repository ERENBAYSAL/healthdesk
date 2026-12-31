<?php

namespace App\Services;

use App\Mail\WaitlistSlotMail;
use App\Models\Appointment;
use App\Models\TimeOff;
use App\Models\WaitlistEntry;
use App\Support\Notify;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class WaitlistNotifier
{
    public static function offerHours(): int
    {
        return max(1, (int) config('clinic.waitlist_offer_hours', 6));
    }

    /** Teklifin gecerli oldugu son an: bildirimden sonra X saat ya da randevu saati, hangisi once ise. */
    public static function offerDeadline(WaitlistEntry $entry): ?Carbon
    {
        if (! $entry->notified_at || ! $entry->freed_slot_at) {
            return null;
        }

        $byWindow = Carbon::parse($entry->notified_at)->addHours(self::offerHours());
        $slot = Carbon::parse($entry->freed_slot_at);

        return $byWindow->lt($slot) ? $byWindow : $slot;
    }

    public static function offerExpired(WaitlistEntry $entry): bool
    {
        $deadline = self::offerDeadline($entry);

        return $deadline !== null && $deadline->lte(now());
    }

    /** Siradaki bekleyen hastaya teklif gonderir; gonderdiyse kaydi dondurur. */
    public static function notifyNext(int $doctorId, $freedSlotAt): ?WaitlistEntry
    {
        $slot = Carbon::parse($freedSlotAt);

        if ($slot->isPast() || TimeOff::covering($doctorId, $slot)) {
            return null;
        }

        $taken = Appointment::where('doctor_id', $doctorId)
            ->where('scheduled_at', $slot)
            ->whereIn('status', ['pending', 'confirmed'])
            ->exists();

        if ($taken) {
            return null;
        }

        $next = WaitlistEntry::where('doctor_id', $doctorId)
            ->where('status', 'waiting')
            ->orderBy('created_at')
            ->orderBy('id')
            ->first();

        if (! $next) {
            return null;
        }

        $next->update(['status' => 'notified', 'notified_at' => now(), 'freed_slot_at' => $slot]);

        try {
            $next->loadMissing('patient.user', 'doctor.user');

            if ($email = $next->patient?->contactUser()?->email) {
                Mail::to($email)->locale(app()->getLocale())->send(new WaitlistSlotMail($next));
            }
        } catch (\Throwable $e) {
            Log::error('Waitlist e-postasi gonderilemedi: ' . $e->getMessage());
        }

        $next->loadMissing('patient.user', 'doctor.user');

        Notify::patient(
            $next->patient,
            'waitlist_offer',
            ['name' => $next->doctor?->user->name ?? '—', 'date' => $slot->format('d.m.Y H:i')],
        );

        return $next;
    }
}
