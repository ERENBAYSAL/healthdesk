<?php

namespace App\Http\Controllers\Care\Api;

use App\Models\Measurement;
use App\Support\LabTrend;
use App\Support\MeasurementSeries;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TrackingController extends Controller
{
    private const ROWS = 200;

    public function index(Request $request): JsonResponse
    {
        $patient = $this->patient($request);

        return response()->json([
            'measurements' => Measurement::where('patient_id', $patient->id)->orderByDesc('measured_at')->orderByDesc('id')
                ->limit(self::ROWS)->get()->map(fn (Measurement $row) => $this->row($row)),
            'pressure_reference' => $patient->isMinor() ? null : '< 140/90 mmHg',
            'lab_trends' => LabTrend::from($patient->labResults()->get())->map(fn (array $trend) => [
                'name' => $trend['name'],
                'unit' => $trend['unit'],
                'range' => $trend['range'],
                'low' => $trend['low'],
                'high' => $trend['high'],
                'points' => $trend['points']->map(fn (array $point) => ['at' => (string) $point['at'], 'value' => $point['value']]),
            ]),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $measurement = MeasurementSeries::record($this->patient($request), $request->all());
        $warning = $measurement->warning();

        return response()->json($this->row($measurement) + ['warning' => $warning ? __($warning) : null], 201);
    }

    public function destroy(Request $request, Measurement $measurement): JsonResponse
    {
        abort_unless($measurement->patient_id === $this->patient($request)->id, 403, __('api.forbidden'));
        $measurement->delete();

        return response()->json(['deleted' => true]);
    }

    /** @return array<string, mixed> */
    private function row(Measurement $row): array
    {
        return [
            'id' => $row->id,
            'type' => $row->type,
            'value' => $row->value,
            'value2' => $row->value2,
            'context' => $row->context,
            'label' => $row->label(),
            'measured_at' => $row->measured_at->toIso8601String(),
        ];
    }
}
