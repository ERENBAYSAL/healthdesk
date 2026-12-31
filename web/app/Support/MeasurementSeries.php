<?php

namespace App\Support;

use App\Models\Measurement;
use App\Models\Patient;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class MeasurementSeries
{
    private const CHART_POINTS = 30;

    /** @return array<string, array{rows: Collection, lines: array<string, Collection>, unit: string, reference: ?string}> */
    public static function for(Patient $patient): array
    {
        $all = Measurement::where('patient_id', $patient->id)->orderByDesc('measured_at')->orderByDesc('id')->get()->groupBy('type');
        $series = [];

        foreach (Measurement::TYPES as $type) {
            $rows = $all->get($type, collect());
            $points = $rows->take(self::CHART_POINTS)->reverse()->values();
            $line = fn (string $column) => $points->map(fn (Measurement $m) => ['at' => $m->measured_at, 'value' => $m->{$column}, 'label' => $m->label()]);

            $series[$type] = [
                'rows' => $rows,
                'lines' => $type === 'pressure'
                    ? ['care.systolic' => $line('value'), 'care.diastolic' => $line('value2')]
                    : ['care.type_' . $type => $line('value')],
                'unit' => Measurement::UNITS[$type],
                // Eriskin siniri yazi olarak verilir; cocuklarda yasa gore degistigi icin gosterilmez.
                'reference' => $type === 'pressure' && ! $patient->isMinor() ? '< 140/90 mmHg' : null,
            ];
        }

        return $series;
    }

    /** Olcumu dogrular ve kaydeder; web ve mobil uygulama ortak kullanir. @param array<string, mixed> $input */
    public static function record(Patient $patient, array $input): Measurement
    {
        $type = $input['type'] ?? null;
        [$min, $max] = match ($type) {
            'pressure' => [60, 260],
            'glucose' => [20, 600],
            default => [1, 400],
        };

        $data = Validator::make($input, [
            'type' => ['required', Rule::in(Measurement::TYPES)],
            'value' => ['required', 'numeric', "between:{$min},{$max}"],
            'value2' => [Rule::requiredIf($type === 'pressure'), 'nullable', 'numeric', 'between:30,160', Rule::when($type === 'pressure', 'lt:value')],
            'context' => ['nullable', Rule::in(['fasting', 'after_meal'])],
            'measured_at' => ['required', 'date', 'before_or_equal:' . now()->addMinutes(2)->toDateTimeString(), 'after:' . now()->subYears(5)->toDateTimeString()],
        ], [], ['value' => __('care.value'), 'value2' => __('care.diastolic'), 'measured_at' => __('care.measured_at')])->validate();

        $measurement = Measurement::create([
            'patient_id' => $patient->id,
            'type' => $type,
            'value' => $data['value'],
            'value2' => $type === 'pressure' ? $data['value2'] : null,
            'context' => $type === 'glucose' ? ($data['context'] ?? null) : null,
            'measured_at' => Carbon::parse($data['measured_at'])->setTimezone(config('app.timezone')),
        ]);

        // Profildeki kilo en son olcumle ayni kalir.
        if ($type === 'weight' && ! Measurement::where('patient_id', $patient->id)->where('type', 'weight')->where('measured_at', '>', $measurement->measured_at)->exists()) {
            $patient->update(['weight_kg' => (int) round($measurement->value)]);
        }

        return $measurement;
    }
}
