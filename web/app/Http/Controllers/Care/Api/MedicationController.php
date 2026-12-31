<?php

namespace App\Http\Controllers\Care\Api;

use App\Models\MedicationPlan;
use App\Models\Patient;
use App\Models\PrescriptionItem;
use App\Support\MedicationSchedule;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MedicationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        return response()->json($this->state($this->patient($request)));
    }

    public function store(Request $request): JsonResponse
    {
        $patient = $this->patient($request);
        MedicationPlan::create(MedicationSchedule::validated($patient, $request->all()) + ['patient_id' => $patient->id]);

        return response()->json($this->state($patient), 201);
    }

    public function update(Request $request, MedicationPlan $plan): JsonResponse
    {
        $patient = $this->owner($request, $plan);
        $data = MedicationSchedule::validated($patient, $request->all(), $plan);
        unset($data['prescription_item_id']);
        $plan->update($data);

        return response()->json($this->state($patient));
    }

    public function finish(Request $request, MedicationPlan $plan): JsonResponse
    {
        $patient = $this->owner($request, $plan);
        $plan->update(['ends_on' => today()->subDay()]);

        return response()->json($this->state($patient));
    }

    public function take(Request $request, MedicationPlan $plan): JsonResponse
    {
        $patient = $this->owner($request, $plan);
        MedicationSchedule::mark($plan, $request->all());

        return response()->json($this->state($patient));
    }

    private function owner(Request $request, MedicationPlan $plan): Patient
    {
        $patient = $this->patient($request);
        abort_unless($plan->patient_id === $patient->id, 403, __('api.forbidden'));

        return $patient;
    }

    /** Her islemden sonra ekranin tamami doner; uygulama ayrica sormaz. @return array<string, mixed> */
    private function state(Patient $patient): array
    {
        return [
            'today' => MedicationSchedule::forDay($patient)->map(fn (array $dose) => [
                'plan_id' => $dose['plan']->id,
                'name' => $dose['plan']->name,
                'dosage' => $dose['plan']->dosage,
                'time' => $dose['due']->format('H:i'),
                'taken' => $dose['taken'],
                'late' => $dose['late'],
            ]),
            'week' => MedicationSchedule::week($patient)->map(fn (array $row) => ['date' => $row['day']->toDateString(), 'taken' => $row['taken'], 'total' => $row['total']]),
            'plans' => MedicationPlan::where('patient_id', $patient->id)
                ->where(fn ($query) => $query->whereNull('ends_on')->orWhereDate('ends_on', '>=', today()))->get()
                ->sortBy('name')->values()->map(fn (MedicationPlan $plan) => [
                    'id' => $plan->id,
                    'name' => $plan->name,
                    'dosage' => $plan->dosage,
                    'times' => $plan->times,
                    'starts_on' => $plan->starts_on->toDateString(),
                    'ends_on' => $plan->ends_on?->toDateString(),
                ]),
            'suggestions' => MedicationSchedule::suggestions($patient)->map(fn (PrescriptionItem $item) => [
                'prescription_item_id' => $item->id,
                'name' => $item->medicine_name,
                'dosage' => $item->dosage,
                'doctor_name' => $item->prescription->appointment->doctor?->user?->name,
                'times' => MedicationSchedule::guessTimes((string) $item->dosage),
            ]),
        ];
    }
}
