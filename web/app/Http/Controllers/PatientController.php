<?php

namespace App\Http\Controllers;

use App\Models\Patient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class PatientController extends Controller
{
    /** Hastanin kendi profilinde duzenleyebildigi alanlar; has_sgk gibi yonetim alanlari hic alinmaz. */
    private const FIELDS = [
        'tc_no', 'birth_date', 'phone', 'address', 'gender', 'blood_type', 'chronic_conditions', 'past_surgeries',
        'family_history', 'current_medications', 'height_cm', 'weight_kg', 'emergency_contact_name',
        'emergency_contact_phone', 'reminder_preference',
    ];

    public function storeProfile(Request $request)
    {
        $user = $request->user();

        if ($user->role !== 'patient') {
            return response()->json(['message' => __('api.patients_only')], 403);
        }

        $existing = $user->patient;

        $validator = Validator::make($request->all(), [
            'tc_no' => ['required', 'digits:11', Rule::unique('patients', 'tc_no')->ignore($existing?->id)],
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
            'organ_donor' => 'nullable|boolean',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $data = $request->only(self::FIELDS);

        if ($request->has('organ_donor')) {
            $data['organ_donor'] = $request->boolean('organ_donor');
        }

        // Bos hatirlatma tercihi null olarak yazilmaz; mevcut deger korunur.
        if (array_key_exists('reminder_preference', $data) && $data['reminder_preference'] === null) {
            unset($data['reminder_preference']);
        }

        $patient = Patient::updateOrCreate(['user_id' => $existing->user_id ?? $user->id], $data);

        return response()->json($patient, 201);
    }

    public function myProfile(Request $request)
    {
        $patient = $request->user()->patient ?? abort(404);

        return response()->json($patient->toArray() + ['name' => $patient->user->name, 'is_minor' => $patient->isMinor()]);
    }
}
