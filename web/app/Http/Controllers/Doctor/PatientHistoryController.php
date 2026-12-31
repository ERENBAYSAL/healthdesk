<?php

namespace App\Http\Controllers\Doctor;

use App\Http\Controllers\Controller;
use App\Models\Encounter;
use App\Models\Patient;
use App\Support\LabTrend;
use App\Support\MeasurementSeries;
use App\Support\RecordAccess;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PatientHistoryController extends Controller
{
    public function show(Request $request, Patient $patient): View
    {
        $doctor = $request->user()->doctor;

        $hasRelation = $doctor && $doctor->appointments()
            ->where('patient_id', $patient->id)
            ->whereIn('status', ['confirmed', 'completed'])
            ->exists();

        if (! $hasRelation) {
            abort(403, 'Bu hastayla ortak randevunuz bulunmuyor.');
        }

        $appointments = $patient->appointments()
            ->where('doctor_id', $doctor->id)
            ->with(['prescription.items'])
            ->orderByDesc('scheduled_at')
            ->get();

        // Hasta bu doktora tam gecmisini kapattiysa yalnizca doktorun kendi kayitlari ve acil bilgiler gosterilir.
        $fullAccess = RecordAccess::allows($patient, $doctor->id);

        $labResults = $patient->labResults()
            ->when(! $fullAccess, fn ($q) => $q->where('doctor_id', $doctor->id))
            ->orderByDesc('tested_at')->get();

        $totalAppointments = $appointments->count();

        $medications = $appointments
            ->flatMap(fn ($a) => $a->prescription ? $a->prescription->items->pluck('medicine_name') : collect())
            ->unique()
            ->values();

        $recentLabs = $labResults->take(5);

        $triageResults = $fullAccess ? $patient->triageResults()->orderByDesc('created_at')->take(10)->get() : collect();
        $trends = LabTrend::from($labResults);
        $series = $fullAccess ? MeasurementSeries::for($patient) : [];

        $encounters = Encounter::where('patient_id', $patient->id)
            ->where('doctor_id', $doctor->id)
            ->with('appointment')
            ->orderByDesc('created_at')
            ->get();

        return view('doctor.patient-history', compact(
            'patient', 'appointments', 'labResults',
            'totalAppointments', 'medications', 'recentLabs', 'triageResults', 'encounters',
            'fullAccess', 'trends', 'series'
        ));
    }
}
