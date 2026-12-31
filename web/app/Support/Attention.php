<?php

namespace App\Support;

use App\Models\Doctor;
use App\Models\Measurement;
use App\Models\Patient;
use App\Models\RecordPermission;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/** Doktorun, evde olctugu son deger sinir disinda kalan hastalari. Bilgi amaclidir, teshis degildir. */
class Attention
{
    private const DAYS = 30;

    /** @return Collection<int, covariant array{patient: ?Patient, measurement: Measurement, direction: ?string, urgent: bool}> acil olanlar once */
    public static function for(Doctor $doctor): Collection
    {
        $ids = $doctor->appointments()->whereIn('status', ['confirmed', 'completed'])->distinct()->pluck('patient_id');
        $rules = RecordPermission::where('doctor_id', $doctor->id)->whereIn('patient_id', $ids)->pluck('allowed', 'patient_id');
        $patients = Patient::with('user')->whereIn('id', $ids)->get()
            ->filter(fn (Patient $patient) => (bool) ($rules[$patient->id] ?? $patient->share_by_default))->keyBy('id');

        return Measurement::whereIn('patient_id', $patients->keys())->whereIn('type', ['pressure', 'glucose'])
            ->where('measured_at', '>=', now()->subDays(self::DAYS))->orderByDesc('measured_at')->orderByDesc('id')->get()
            ->unique(fn (Measurement $m) => $m->patient_id . $m->type)
            ->map(fn (Measurement $m) => [
                'patient' => $patients[$m->patient_id],
                'measurement' => $m,
                'direction' => self::direction($m, $patients[$m->patient_id]),
                'urgent' => $m->warning() !== null,
            ])
            ->filter(fn (array $row) => $row['direction'] !== null)
            ->sortByDesc('urgent')->values();
    }

    /** Tansiyon sinirlari eriskin icindir; seker sinirlari aclik ve tokluga gore ayrilir. */
    private static function direction(Measurement $m, Patient $patient): ?string
    {
        if ($m->type === 'pressure') {
            $adult = Carbon::parse($patient->birth_date)->age >= 18;

            return $adult && ($m->value >= 140 || $m->value2 >= 90) || $m->warning() ? 'high' : null;
        }

        return match (true) {
            $m->value < 70 => 'low',
            $m->value > ($m->context === 'after_meal' ? 180 : 130) => 'high',
            default => null,
        };
    }
}
