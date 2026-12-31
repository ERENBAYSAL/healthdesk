<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Prescription;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class PrescriptionController extends Controller
{
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'appointment_id' => 'required|exists:appointments,id',
            'notes' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.medicine_name' => 'required|string',
            'items.*.dosage' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $appointment = Appointment::findOrFail($request->appointment_id);

        $user = $request->user();
        $doctor = $user->role === 'doctor' ? $user->doctor : null;

        if (! $doctor || $appointment->doctor_id !== $doctor->id) {
            return response()->json(['message' => __('api.forbidden')], 403);
        }

        if (! $appointment->acceptsClinicalRecords()) {
            return response()->json(['message' => __('flash.records_not_allowed')], 422);
        }

        // Recete ve ilaclari birlikte kaydedilir; biri basarisiz olursa hicbiri kalmaz.
        $prescription = DB::transaction(function () use ($request, $appointment) {
            $prescription = Prescription::create([
                'appointment_id' => $appointment->id,
                'notes' => $request->notes,
            ]);

            foreach ($request->items as $item) {
                $prescription->items()->create([
                    'medicine_name' => $item['medicine_name'],
                    'dosage' => $item['dosage'],
                ]);
            }

            return $prescription;
        });

        return response()->json($prescription->load('items'), 201);
    }

    public function show(Request $request, Appointment $appointment)
    {
        $user = $request->user();

        $allowed = $user->role === 'admin'
            || ($user->role === 'patient' && $user->patient && $appointment->patient_id === $user->patient->id)
            || ($user->role === 'doctor' && $user->doctor && $appointment->doctor_id === $user->doctor->id);

        if (! $allowed) {
            return response()->json(['message' => __('api.forbidden')], 403);
        }

        $prescription = Prescription::with('items')
            ->where('appointment_id', $appointment->id)
            ->firstOrFail();

        return response()->json($prescription);
    }

    public function myPrescriptions(Request $request)
    {
        $user = $request->user();
        $patient = $user->patient;

        if (! $patient) {
            return response()->json(['message' => __('api.patient_profile_missing')], 422);
        }

        $prescriptions = Prescription::with(['items', 'appointment.doctor.user:id,name'])
            ->whereHas('appointment', function ($query) use ($patient) {
                $query->where('patient_id', $patient->id);
            })
            ->orderByDesc('created_at')
            ->get();

        return response()->json($prescriptions);
    }
}
