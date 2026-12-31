<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class PatientVisitsController extends Controller
{
    public function index(Request $request): View
    {
        $patient = $request->user()->patient;

        $visits = $patient
            ? $patient->appointments()
                ->where('status', 'completed')
                ->with(['doctor.user', 'prescription.items', 'invoice'])
                ->orderByDesc('scheduled_at')
                ->get()
            : collect();

        $totalVisits = $visits->count();

        $topDoctor = $visits->groupBy('doctor_id')->sortByDesc(fn ($g) => $g->count())->first()?->first()?->doctor;

        $medications = $visits
            ->flatMap(fn ($v) => $v->prescription ? $v->prescription->items->pluck('medicine_name') : collect())
            ->unique()
            ->values();

        $recentLabs = $patient ? $patient->labResults()->orderByDesc('tested_at')->take(3)->get() : collect();

        return view('patient.past-visits', compact('visits', 'totalVisits', 'topDoctor', 'medications', 'recentLabs'));
    }
}
