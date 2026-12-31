<?php

namespace App\Http\Controllers;

use App\Http\Requests\SavePrescriptionRequest;
use App\Models\Appointment;
use App\Models\Prescription;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PrescriptionWebController extends Controller
{
    public function create(Request $request, Appointment $appointment): View
    {
        $doctor = $request->user()->doctor;

        if (! $doctor || $appointment->doctor_id !== $doctor->id) {
            abort(403);
        }

        return view('prescriptions.create', ['appointment' => $appointment->load('patient.user')]);
    }

    public function store(SavePrescriptionRequest $request, Appointment $appointment): RedirectResponse
    {
        $doctor = $request->user()->doctor;

        if (! $doctor || $appointment->doctor_id !== $doctor->id) {
            abort(403);
        }

        if ($appointment->prescription()->exists()) {
            return redirect()->route('dashboard')->with('status', __('flash.prescription_exists'));
        }

        // Recete ve ilaclari birlikte kaydedilir; biri basarisiz olursa hicbiri kalmaz.
        DB::transaction(function () use ($request, $appointment) {
            $prescription = Prescription::create([
                'appointment_id' => $appointment->id,
                'notes' => $request->notes,
            ]);

            foreach ($request->medicine_name as $index => $name) {
                $prescription->items()->create([
                    'medicine_name' => $name,
                    'dosage' => $request->dosage[$index],
                ]);
            }
        });

        return redirect()->route('dashboard')->with('status', __('flash.prescription_created'));
    }
}
