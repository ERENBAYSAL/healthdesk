<?php

namespace App\Http\Controllers;

use App\Models\Encounter;
use App\Models\Invoice;
use App\Models\LabResult;
use App\Models\Prescription;
use App\Support\FhirExport;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class MedicalRecordsController extends Controller
{
    public function index(Request $request): View
    {
        $patient = $request->user()->patient;

        $request->session()->put('medical_records_last_seen', now());

        if (! $patient) {
            return view('medical-records', [
                'prescriptions' => collect(),
                'labResults' => collect(),
                'invoices' => collect(),
                'encounters' => collect(),
            ]);
        }

        $prescriptions = Prescription::with(['items', 'appointment.doctor.user'])
            ->whereHas('appointment', fn ($q) => $q->where('patient_id', $patient->id))
            ->orderByDesc('created_at')
            ->get();

        $labResults = LabResult::where('patient_id', $patient->id)
            ->orderByDesc('tested_at')
            ->get();

        $invoices = Invoice::with('appointment.doctor.user')
            ->whereHas('appointment', fn ($q) => $q->where('patient_id', $patient->id))
            ->orderByDesc('created_at')
            ->get();

        $encounters = Encounter::with('appointment', 'doctor.user')
            ->where('patient_id', $patient->id)
            ->orderByDesc('created_at')
            ->get();

        return view('medical-records', compact('prescriptions', 'labResults', 'invoices', 'encounters'));
    }

    /** Hasta kendi kayitlarini baska bir hastaneye verebilecegi FHIR R4 dosyasi olarak indirir. */
    public function fhir(Request $request): Response
    {
        $patient = $request->user()->patient;
        abort_if($patient === null, 404);

        return response(json_encode(FhirExport::for($patient), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT), 200, [
            'Content-Type' => 'application/fhir+json; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="healthdesk-fhir-' . now()->format('Ymd') . '.json"',
            'Cache-Control' => 'no-store, private',
        ]);
    }
}
