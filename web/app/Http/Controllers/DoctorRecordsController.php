<?php

namespace App\Http\Controllers;

use App\Models\LabResult;
use App\Models\Prescription;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DoctorRecordsController extends Controller
{
    public function index(Request $request): View
    {
        $doctor = $request->user()->doctor;

        $prescriptions = $doctor
            ? Prescription::whereHas('appointment', fn ($q) => $q->where('doctor_id', $doctor->id))
                ->with('appointment.patient.user', 'items')
                ->when($request->search, function ($query, $search) {
                    $query->whereHas('appointment.patient.user', fn ($q) => $q->where('name', 'like', "%{$search}%"));
                })
                ->latest()
                ->get()
            : collect();

        $labResults = $doctor
            ? LabResult::where('doctor_id', $doctor->id)
                ->with('patient.user')
                ->when($request->search, function ($query, $search) {
                    $query->whereHas('patient.user', fn ($q) => $q->where('name', 'like', "%{$search}%"));
                })
                ->orderByDesc('tested_at')
                ->get()
            : collect();

        return view('doctor.records', compact('prescriptions', 'labResults'));
    }
}
