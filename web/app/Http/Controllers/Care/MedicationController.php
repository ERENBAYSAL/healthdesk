<?php

namespace App\Http\Controllers\Care;

use App\Models\MedicationPlan;
use App\Support\MedicationSchedule;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MedicationController extends Controller
{
    public function index(Request $request): View
    {
        $patient = $this->patient($request);

        return view('care.medications', [
            'today' => MedicationSchedule::forDay($patient),
            'week' => MedicationSchedule::week($patient),
            'plans' => MedicationPlan::where('patient_id', $patient->id)
                ->where(fn ($q) => $q->whereNull('ends_on')->orWhereDate('ends_on', '>=', today()))->orderBy('name')->get(),
            'suggestions' => MedicationSchedule::suggestions($patient),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $patient = $this->patient($request);
        $data = MedicationSchedule::validated($patient, $request->all(), $request->route('plan'));

        MedicationPlan::create($data + ['patient_id' => $patient->id]);

        return redirect()->route('medications')->with('status', __('care.medicine_saved'));
    }

    public function update(Request $request, MedicationPlan $plan): RedirectResponse
    {
        $patient = $this->patient($request);
        abort_unless($plan->patient_id === $patient->id, 403);
        $data = MedicationSchedule::validated($patient, $request->all(), $request->route('plan'));
        unset($data['prescription_item_id']);

        $plan->update($data);

        return redirect()->route('medications')->with('status', __('care.medicine_saved'));
    }

    /** Ilaci bitirir; gecmis gunlerin kaydi kalir. */
    public function finish(Request $request, MedicationPlan $plan): RedirectResponse
    {
        abort_unless($plan->patient_id === $this->patient($request)->id, 403);
        $plan->update(['ends_on' => today()->subDay()]);

        return redirect()->route('medications')->with('status', __('care.medicine_finished'));
    }

    /** Bugunku bir dozu alindi / alinmadi olarak isaretler. */
    public function take(Request $request, MedicationPlan $plan): RedirectResponse
    {
        abort_unless($plan->patient_id === $this->patient($request)->id, 403);
        MedicationSchedule::mark($plan, $request->all());

        return back();
    }
}
