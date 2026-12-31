<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Doctor;
use App\Services\WaitlistNotifier;
use App\Support\AppointmentMail;
use App\Support\AppointmentTransitions;
use App\Support\BookingRules;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class AppointmentController extends Controller
{
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'doctor_id' => ['required', Rule::exists('doctors', 'id')->whereNull('deleted_at')],
            'scheduled_at' => 'required|date|after:now',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $patient = $request->user()->patient;

        if (! $patient) {
            return response()->json(['message' => __('api.complete_profile_first')], 422);
        }

        $scheduledAt = Carbon::parse($request->scheduled_at)->setTimezone(config('app.timezone'));

        if ($violation = BookingRules::violation($patient, (int) $request->doctor_id, $scheduledAt)) {
            return response()->json(['message' => __($violation['key'], $violation['replace'])], 422);
        }

        try {
            $appointment = Appointment::create([
                'patient_id' => $patient->id,
                'doctor_id' => $request->doctor_id,
                'scheduled_at' => $scheduledAt,
                'status' => 'confirmed',
            ]);
        } catch (QueryException $e) {
            if (! str_starts_with((string) $e->getCode(), '23')) {
                throw $e;
            }

            // Benzersiz indeks: ayni doktor ve saatte baska aktif randevu var.
            return response()->json(['message' => __('api.slot_taken')], 409);
        }

        AppointmentMail::sendStatus($appointment, 'confirmed');

        return response()->json($appointment, 201);
    }

    public function myAppointments(Request $request)
    {
        $user = $request->user();

        if ($user->role === 'patient') {
            $patient = $user->patient ?? abort(404);
            $appointments = Appointment::with('doctor.user:id,name')
                ->where('patient_id', $patient->id)
                ->orderBy('scheduled_at')
                ->get();
        } elseif ($user->role === 'doctor') {
            $doctor = Doctor::where('user_id', $user->id)->firstOrFail();
            $appointments = Appointment::with('patient.user:id,name')
                ->where('doctor_id', $doctor->id)
                ->orderBy('scheduled_at')
                ->get();
        } else {
            $appointments = Appointment::with(['doctor.user', 'patient.user'])
                ->orderBy('scheduled_at')
                ->get();
        }

        if ($user->role === 'patient') {
            $appointments->each(function (Appointment $appointment) {
                $appointment->setAttribute('can_cancel', AppointmentTransitions::patientCanCancel($appointment));
                $appointment->setAttribute('attendance_open', AppointmentTransitions::attendanceOpen($appointment));
                $appointment->doctor?->setAttribute('photo_url', $appointment->doctor->photo_url);
            });
        }

        return response()->json($appointments);
    }

    public function updateStatus(Request $request, Appointment $appointment)
    {
        $validator = Validator::make($request->all(), [
            'status' => 'required|in:confirmed,completed,cancelled,no_show',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $user = $request->user();
        $allowed = false;

        if ($user->role === 'admin') {
            $allowed = true;
        } elseif ($user->role === 'doctor') {
            $allowed = $user->doctor && $appointment->doctor_id === $user->doctor->id;
        } elseif ($user->role === 'patient') {
            // Hasta yalnizca kendi bekleyen ya da onayli randevusunu iptal edebilir.
            $allowed = $user->patient
                && $appointment->patient_id === $user->patient->id
                && $request->status === 'cancelled'
                && in_array($appointment->status, ['pending', 'confirmed'], true);
        }

        if (! $allowed) {
            return response()->json(['message' => __('api.forbidden')], 403);
        }

        if ($user->role === 'doctor' && ! AppointmentTransitions::allows($appointment, $request->status)) {
            return response()->json(['message' => __('flash.invalid_status_change')], 422);
        }

        if ($user->role === 'patient' && ! AppointmentTransitions::patientCanCancel($appointment)) {
            return response()->json(['message' => __('flash.appointment_cannot_cancel')], 422);
        }

        $wasCancelled = $request->status === 'cancelled' && $appointment->status !== 'cancelled';
        $freedSlot = $appointment->scheduled_at->copy();

        $appointment->update(['status' => $request->status]);

        // Hasta kendi iptalinde e-posta almaz (web ile ayni); baskasi degistirirse durum e-postasi gider.
        if ($user->role !== 'patient') {
            AppointmentMail::sendStatus($appointment, $request->status);
        }

        // Iptal edilen gelecekteki saat bekleme listesindeki siradaki hastaya teklif edilir.
        if ($wasCancelled && $freedSlot->isFuture()) {
            WaitlistNotifier::notifyNext($appointment->doctor_id, $freedSlot);
        }

        return response()->json($appointment);
    }
}
