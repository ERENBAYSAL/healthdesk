<?php

namespace App\Http\Controllers\Care;

use App\Models\Measurement;
use App\Support\LabTrend;
use App\Support\MeasurementSeries;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TrackingController extends Controller
{
    public function index(Request $request): View
    {
        $patient = $this->patient($request);

        return view('care.tracking', [
            'patient' => $patient,
            'series' => MeasurementSeries::for($patient),
            'trends' => LabTrend::from($patient->labResults()->get()),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $patient = $this->patient($request);
        $measurement = MeasurementSeries::record($patient, $request->all());

        return redirect()->route('tracking', ['tab' => $measurement->type])->with('status', __('care.measurement_saved'))
            ->with('care_warning', $measurement->warning());
    }

    public function destroy(Request $request, Measurement $measurement): RedirectResponse
    {
        abort_unless($measurement->patient_id === $this->patient($request)->id, 403);
        $measurement->delete();

        return redirect()->route('tracking', ['tab' => $measurement->type])->with('status', __('care.measurement_deleted'));
    }
}
