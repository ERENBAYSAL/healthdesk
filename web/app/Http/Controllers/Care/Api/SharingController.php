<?php

namespace App\Http\Controllers\Care\Api;

use App\Models\Doctor;
use App\Models\Patient;
use App\Support\RecordAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SharingController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        return response()->json($this->state($this->patient($request)));
    }

    public function updateDefault(Request $request): JsonResponse
    {
        $request->validate(['allowed' => 'required|boolean']);
        $patient = $this->patient($request);
        RecordAccess::setDefault($patient, $request->boolean('allowed'));

        return response()->json($this->state($patient));
    }

    public function update(Request $request, Doctor $doctor): JsonResponse
    {
        $request->validate(['allowed' => 'required|boolean']);
        $patient = $this->patient($request);
        abort_unless(RecordAccess::set($patient, $doctor->id, $request->boolean('allowed')), 404);

        return response()->json($this->state($patient));
    }

    /** @return array<string, mixed> */
    private function state(Patient $patient): array
    {
        return [
            'share_by_default' => $patient->share_by_default,
            'doctors' => RecordAccess::doctors($patient)->map(fn (array $row) => [
                'id' => $row['doctor']->id,
                'name' => $row['doctor']->user->name,
                'specialty_label' => __('specialties.' . $row['doctor']->specialty),
                'photo_url' => $row['doctor']->photo_url,
                'allowed' => $row['allowed'],
            ]),
        ];
    }
}
