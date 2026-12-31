<?php

namespace App\Http\Controllers;

use App\Models\Patient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PatientProfileController extends Controller
{
    public function create(): View
    {
        return view('patient.complete-profile', ['patient' => null]);
    }

    public function store(Request $request): RedirectResponse
    {
        if ($request->user()->patient) {
            return redirect()->route('patient.profile.edit');
        }

        $validated = $this->validateRequest($request, true);

        Patient::create(array_merge($validated, [
            'user_id' => $request->user()->id,
            'organ_donor' => $request->has('organ_donor'),
        ]));

        return redirect()->route('dashboard')->with('status', __('flash.profile_completed'));
    }

    public function edit(Request $request): View|RedirectResponse
    {
        $patient = $request->user()->patient;

        if (! $patient) {
            return redirect()->route('patient.profile.create');
        }

        return view('patient.complete-profile', ['patient' => $patient, 'editing' => true]);
    }

    public function show(Request $request): View|RedirectResponse
    {
        $patient = $request->user()->patient;

        if (! $patient) {
            return redirect()->route('patient.profile.create');
        }

        return view('patient.profile-show', compact('patient'));
    }

    public function update(Request $request): RedirectResponse
    {
        $patient = $request->user()->patient;

        if (! $patient) {
            return redirect()->route('patient.profile.create');
        }

        $validated = $this->validateRequest($request, false, $patient->id);

        $patient->update(array_merge($validated, [
            'organ_donor' => $request->has('organ_donor'),
        ]));

        return redirect()->route('patient.profile.show')->with('status', __('flash.profile_updated'));
    }

    private function validateRequest(Request $request, bool $isCreate, ?int $patientId = null): array
    {
        $tcRule = 'required|digits:11|unique:patients,tc_no' . (! $isCreate ? ",{$patientId}" : '');

        return $request->validate([
            'tc_no' => $tcRule,
            'birth_date' => 'required|date|before:tomorrow',
            'phone' => 'required|string',
            'address' => 'nullable|string',
            'gender' => 'nullable|in:female,male,other',
            'blood_type' => 'nullable|string',
            'chronic_conditions' => 'nullable|string',
            'past_surgeries' => 'nullable|string',
            'family_history' => 'nullable|string',
            'current_medications' => 'nullable|string',
            'height_cm' => 'nullable|integer|min:0|max:300',
            'weight_kg' => 'nullable|integer|min:0|max:400',
            'emergency_contact_name' => 'nullable|string',
            'emergency_contact_phone' => 'nullable|string',
            'reminder_preference' => 'nullable|in:sms,email,none',
        ]);
    }
}
