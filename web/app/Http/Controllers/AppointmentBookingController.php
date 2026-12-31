<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreAppointmentRequest;
use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\TimeOff;
use App\Services\WaitlistNotifier;
use App\Support\AppointmentMail;
use App\Support\AppointmentTransitions;
use App\Support\BookingRules;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AppointmentBookingController extends Controller
{
    public function create(): View
    {
        $doctors = Doctor::with(['user'])
            ->with(['appointments' => function ($q) {
                $q->whereIn('status', ['pending', 'confirmed'])
                    ->where('scheduled_at', '>=', now())
                    ->where('scheduled_at', '<=', now()->addDays(15)->endOfDay())
                    ->select('id', 'doctor_id', 'scheduled_at');
            }])
            ->get();

        $specialties = $doctors->groupBy('specialty')
            ->map(fn ($group, $key) => ['key' => $key, 'count' => $group->count()])
            ->sortBy('key')
            ->values();

        $timeOff = TimeOff::offDatesBetween(today(), today()->addDays(15));

        return view('appointments.book', ['doctors' => $doctors, 'specialties' => $specialties, 'timeOff' => $timeOff]);
    }

    public function bookedSlots(Request $request): JsonResponse
    {
        $request->validate([
            'doctor_id' => 'required|exists:doctors,id',
            'date' => 'required|date',
        ]);

        $times = Appointment::where('doctor_id', $request->doctor_id)
            ->whereIn('status', ['pending', 'confirmed'])
            ->whereDate('scheduled_at', $request->date)
            ->get()
            ->map(fn ($a) => $a->scheduled_at->format('Y-m-d H:i'))
            ->values();

        return response()->json(['booked' => $times]);
    }

    public function store(StoreAppointmentRequest $request): RedirectResponse
    {
        $patient = $request->user()->patient;

        if (! $patient) {
            return redirect()->route('patient.profile.create')
                ->with('status', __('flash.complete_profile_first'));
        }

        $scheduledAt = Carbon::parse($request->scheduled_at);

        if ($violation = BookingRules::violation($patient, (int) $request->doctor_id, $scheduledAt)) {
            return back()->withErrors(['scheduled_at' => __($violation['key'], $violation['replace'])])->withInput();
        }

        try {
            $appointment = DB::transaction(function () use ($request, $patient, $scheduledAt) {
                $conflict = Appointment::where('doctor_id', $request->doctor_id)
                    ->where('scheduled_at', $scheduledAt)
                    ->whereIn('status', ['pending', 'confirmed'])
                    ->lockForUpdate()
                    ->exists();

                if ($conflict) {
                    return null;
                }

                return Appointment::create([
                    'patient_id' => $patient->id,
                    'doctor_id' => $request->doctor_id,
                    'scheduled_at' => $scheduledAt,
                    'status' => 'confirmed',
                ]);
            });
        } catch (QueryException $e) {
            // Yalnizca butunluk ihlali (unique_active_appointment_slot) "saat dolu" sayilir; diger hatalar gizlenmez.
            if (! str_starts_with((string) $e->getCode(), '23')) {
                throw $e;
            }

            $appointment = null;
        }

        if (! $appointment) {
            return back()->withErrors(['scheduled_at' => __('flash.slot_taken')])->withInput();
        }

        $this->sendAppointmentStatusMail($appointment, 'confirmed');

        return redirect()->route('dashboard')->with('status', __('flash.appointment_created'));
    }

    public function updateStatus(Request $request, Appointment $appointment): RedirectResponse
    {
        $doctor = $request->user()->doctor;

        if (! $doctor || $appointment->doctor_id !== $doctor->id) {
            abort(403);
        }

        $request->validate([
            'status' => 'required|in:confirmed,completed,cancelled,no_show',
        ]);

        if (! AppointmentTransitions::allows($appointment, $request->status)) {
            return back()->withErrors(['status' => __('flash.invalid_status_change')]);
        }

        $wasCancelled = $request->status === 'cancelled' && $appointment->status !== 'cancelled';
        $freedSlot = $appointment->scheduled_at;

        $appointment->update(['status' => $request->status]);

        $this->sendAppointmentStatusMail($appointment, $request->status);

        if ($wasCancelled && $freedSlot->isFuture()) {
            $this->notifyNextInWaitlist($appointment->doctor_id, $freedSlot);
        }

        return redirect()->route('dashboard')->with('status', __('flash.appointment_status_updated'));
    }

    public function cancel(Request $request, Appointment $appointment): RedirectResponse
    {
        $patient = $request->user()->patient;

        if (! $patient || $appointment->patient_id !== $patient->id) {
            abort(403);
        }

        if (! AppointmentTransitions::patientCanCancel($appointment)) {
            return back()->withErrors(['status' => __('flash.appointment_cannot_cancel')]);
        }

        $freedSlot = $appointment->scheduled_at;

        $appointment->update(['status' => 'cancelled']);

        $this->notifyNextInWaitlist($appointment->doctor_id, $freedSlot);

        return redirect()->route('dashboard')->with('status', __('flash.appointment_cancelled'));
    }

    private function sendAppointmentStatusMail(Appointment $appointment, string $status): void
    {
        AppointmentMail::sendStatus($appointment, $status);
    }

    private function notifyNextInWaitlist(int $doctorId, $freedSlotAt): void
    {
        WaitlistNotifier::notifyNext($doctorId, $freedSlotAt);
    }
}
