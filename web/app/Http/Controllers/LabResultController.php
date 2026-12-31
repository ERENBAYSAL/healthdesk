<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\LabResult;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class LabResultController extends Controller
{
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'appointment_id' => 'required|exists:appointments,id',
            'test_name' => 'required|string|max:255',
            'result' => 'required|string',
            'tested_at' => 'required|date',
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

        // Hasta ve doktor randevudan turetilir; dosya alanlari istemciden alinmaz.
        $labResult = LabResult::create([
            'patient_id' => $appointment->patient_id,
            'doctor_id' => $doctor->id,
            'appointment_id' => $appointment->id,
            'test_name' => $request->test_name,
            'result' => $request->result,
            'tested_at' => $request->tested_at,
        ]);

        return response()->json($labResult, 201);
    }

    public function myResults(Request $request)
    {
        $patient = $request->user()->patient ?? abort(404);

        $results = LabResult::where('patient_id', $patient->id)
            ->orderByDesc('tested_at')
            ->get()
            // Sunucudaki dosya yollari istemciye verilmez; dosya, yetki kontrolu yapan uc nokta uzerinden indirilir.
            ->makeHidden(['file_path', 'image_path']);

        return response()->json($results);
    }
}
