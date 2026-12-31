<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DoctorAppointmentsController extends Controller
{
    private const STATUSES = ['pending', 'confirmed', 'completed', 'cancelled', 'no_show'];

    public function index(Request $request): View|RedirectResponse
    {
        $doctor = $request->user()->doctor;

        if (! $doctor) {
            return redirect()->route('dashboard');
        }

        $status = in_array($request->query('status'), self::STATUSES, true) ? $request->query('status') : null;
        $search = is_string($request->query('search')) ? trim($request->query('search')) : '';

        $appointments = $doctor->appointments()
            ->with(['patient.user', 'prescription'])
            ->when($status, fn ($query, $value) => $query->where('status', $value))
            ->when($search !== '', fn ($query) => $query->whereHas('patient.user', fn ($q) => $q->where('name', 'like', "%{$search}%")))
            ->orderByDesc('scheduled_at')
            ->orderByDesc('id')
            ->paginate(15)->withQueryString();

        return view('doctor.appointments', [
            'appointments' => $appointments,
            'labTestOptions' => array_keys(LabResultWebController::referenceRanges()),
        ]);
    }
}
