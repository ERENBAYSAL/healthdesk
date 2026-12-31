<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\WaitlistEntry;
use App\Services\WaitlistNotifier;
use App\Support\AppointmentMail;
use App\Support\BookingRules;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class WaitlistController extends Controller
{
    public function join(Request $request, Doctor $doctor): RedirectResponse
    {
        $patient = $request->user()->patient;

        if (! $patient) {
            return redirect()->route('patient.profile.create')
                ->with('status', __('flash.complete_profile_first'));
        }

        $existing = WaitlistEntry::where('patient_id', $patient->id)
            ->where('doctor_id', $doctor->id)
            ->where('status', 'waiting')
            ->exists();

        if (! $existing) {
            WaitlistEntry::create([
                'patient_id' => $patient->id,
                'doctor_id' => $doctor->id,
                'status' => 'waiting',
            ]);
        }

        return back()->with('status', __('flash.waitlist_joined'));
    }

    public function leave(Request $request, WaitlistEntry $entry): RedirectResponse
    {
        $patient = $request->user()->patient;

        if (! $patient || $entry->patient_id !== $patient->id) {
            abort(403);
        }

        $entry->update(['status' => 'cancelled']);

        return back()->with('status', __('flash.waitlist_left'));
    }

    public function dismiss(Request $request, WaitlistEntry $entry): RedirectResponse
    {
        $patient = $request->user()->patient;

        if (! $patient || $entry->patient_id !== $patient->id) {
            abort(403);
        }

        $entry->update(['status' => 'cancelled']);

        return redirect()->route('dashboard')->with('status', __('flash.waitlist_dismissed'));
    }

    public function bookNow(Request $request, WaitlistEntry $entry): RedirectResponse
    {
        $patient = $request->user()->patient;

        if (! $patient || $entry->patient_id !== $patient->id) {
            abort(403);
        }

        if ($entry->status !== 'notified' || ! $entry->freed_slot_at) {
            return redirect()->route('dashboard');
        }

        $slot = Carbon::parse($entry->freed_slot_at);

        // Bildirim gunler once gelmis olabilir; slot bu arada gecmis olabilir.
        if ($slot->isPast()) {
            $entry->update(['status' => 'cancelled']);

            return redirect()->route('appointments.book', ['doctor_id' => $entry->doctor_id])
                ->with('status', __('flash.waitlist_slot_taken'));
        }

        if (WaitlistNotifier::offerExpired($entry)) {
            $entry->update(['status' => 'cancelled']);
            WaitlistNotifier::notifyNext((int) $entry->doctor_id, $slot);

            return redirect()->route('dashboard')
                ->withErrors(['scheduled_at' => __('flash.waitlist_offer_expired')]);
        }

        if ($violation = BookingRules::violation($patient, (int) $entry->doctor_id, $slot)) {
            return redirect()->route('dashboard')
                ->withErrors(['scheduled_at' => __($violation['key'], $violation['replace'])]);
        }

        try {
            $appointment = DB::transaction(function () use ($entry, $patient, $slot) {
                $conflict = Appointment::where('doctor_id', $entry->doctor_id)
                    ->where('scheduled_at', $slot)
                    ->whereIn('status', ['pending', 'confirmed'])
                    ->lockForUpdate()
                    ->exists();

                if ($conflict) {
                    return null;
                }

                $created = Appointment::create([
                    'patient_id' => $patient->id,
                    'doctor_id' => $entry->doctor_id,
                    'scheduled_at' => $slot,
                    'status' => 'confirmed',
                ]);

                $entry->update(['status' => 'booked']);

                return $created;
            });
        } catch (QueryException $e) {
            // Yalnizca butunluk ihlali (ayni doktor ve saat) "slot dolu" sayilir; diger hatalar gizlenmez.
            if (! str_starts_with((string) $e->getCode(), '23')) {
                throw $e;
            }

            $appointment = null;
        }

        if (! $appointment) {
            $entry->update(['status' => 'cancelled']);

            return redirect()->route('appointments.book', ['doctor_id' => $entry->doctor_id])
                ->with('status', __('flash.waitlist_slot_taken'));
        }

        $this->sendConfirmationMail($appointment);

        return redirect()->route('dashboard')->with('status', __('flash.appointment_created'));
    }

    private function sendConfirmationMail(Appointment $appointment): void
    {
        AppointmentMail::sendStatus($appointment, 'confirmed');
    }
}
