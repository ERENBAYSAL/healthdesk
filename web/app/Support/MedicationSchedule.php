<?php

namespace App\Support;

use App\Models\MedicationDose;
use App\Models\MedicationPlan;
use App\Models\Patient;
use App\Models\PrescriptionItem;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class MedicationSchedule
{
    /** @return Collection<int, array{plan: MedicationPlan, due: Carbon, taken: bool, late: bool}> saate gore sirali */
    public static function forDay(Patient $patient, ?Carbon $day = null): Collection
    {
        $day = ($day ?? today())->copy()->startOfDay();
        $plans = MedicationPlan::where('patient_id', $patient->id)->activeOn($day)
            ->with(['doses' => fn ($q) => $q->whereBetween('due_at', [$day, $day->copy()->endOfDay()])])->get();

        return $plans->flatMap(fn (MedicationPlan $plan) => array_map(function (string $time) use ($plan, $day) {
            $due = $day->copy()->setTimeFromTimeString($time);
            $taken = $plan->doses->first(fn (MedicationDose $dose) => $dose->due_at->equalTo($due))?->taken_at !== null;

            return ['plan' => $plan, 'due' => $due, 'taken' => $taken, 'late' => ! $taken && $due->lt(now()->subHour()) && $due->gte($plan->created_at)];
        }, $plan->times))->sortBy('due')->values();
    }

    /** @return Collection<int, array{day: Carbon, taken: int, total: int}> son yedi gun, bugun dahil */
    public static function week(Patient $patient): Collection
    {
        return collect(range(6, 0))->map(function (int $ago) use ($patient) {
            $doses = self::forDay($patient, today()->subDays($ago));

            return ['day' => today()->subDays($ago), 'taken' => $doses->where('taken', true)->count(), 'total' => $doses->count()];
        });
    }

    /** @return Collection<int, PrescriptionItem> son uc ayin recetelerinden henuz saat verilmemis ilaclar */
    public static function suggestions(Patient $patient): Collection
    {
        $used = MedicationPlan::where('patient_id', $patient->id)->pluck('prescription_item_id')->filter();

        return PrescriptionItem::with('prescription.appointment.doctor.user')
            ->whereHas('prescription', fn ($q) => $q->where('created_at', '>=', now()->subMonths(3))
                ->whereHas('appointment', fn ($a) => $a->where('patient_id', $patient->id)))
            ->whereNotIn('id', $used)->latest('id')->get();
    }

    /**
     * Doz yazisindan saat onerisi. Yalnizca form on doldurulur; saatleri hasta onaylar.
     *
     * @return list<string>
     */
    public static function guessTimes(string $dosage): array
    {
        $text = TextSearch::fold($dosage);
        $times = [];

        foreach (['09:00' => ['sabah', 'morning'], '13:00' => ['ogle', 'noon'], '20:00' => ['aksam', 'evening'], '22:00' => ['gece', 'yatmadan', 'yatarken', 'night', 'bedtime']] as $time => $words) {
            foreach ($words as $word) {
                if (str_contains($text, $word)) {
                    $times[] = $time;
                    break;
                }
            }
        }

        if ($times !== []) {
            return $times;
        }

        $numbers = ['bir' => 1, 'iki' => 2, 'uc' => 3, 'dort' => 4];
        $count = 1;

        if (preg_match('/gunde\s+(\d|bir|iki|uc|dort)\b/', $text, $match)) {
            $count = $numbers[$match[1]] ?? (int) $match[1];
        } elseif (preg_match('/(\d{1,2})\s*saatte/', $text, $match) && (int) $match[1] > 0) {
            $count = intdiv(24, (int) $match[1]);
        }

        return match (true) {
            $count === 2 => ['09:00', '21:00'],
            $count === 3 => ['08:00', '14:00', '20:00'],
            $count >= 4 => ['08:00', '12:00', '16:00', '20:00'],
            default => ['09:00'],
        };
    }

    /**
     * Ilac formunu dogrular; web ve mobil uygulama ortak kullanir.
     *
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public static function validated(Patient $patient, array $input, ?MedicationPlan $plan = null): array
    {
        $data = Validator::make($input, [
            'name' => 'required|string|max:120',
            'dosage' => 'nullable|string|max:255',
            'times' => 'required|array|min:1|max:6',
            'times.*' => 'required|date_format:H:i|distinct',
            'starts_on' => 'required|date|after:' . today()->subYear()->toDateString() . '|before:' . today()->addYear()->toDateString(),
            'ends_on' => 'nullable|date|after_or_equal:starts_on',
            'prescription_item_id' => ['nullable', 'integer', Rule::unique('medication_plans')->ignore($plan)],
        ], [], ['name' => __('care.medicine_name'), 'times' => __('care.times'), 'times.*' => __('care.times'), 'starts_on' => __('care.starts_on'), 'ends_on' => __('care.ends_on')])->validate();

        // Baska hastanin recetesine baglanamaz.
        if (! empty($data['prescription_item_id'])) {
            abort_unless(PrescriptionItem::whereKey($data['prescription_item_id'])
                ->whereHas('prescription.appointment', fn ($q) => $q->where('patient_id', $patient->id))->exists(), 403);
        }

        sort($data['times']);

        return $data;
    }

    /** Bugunku bir dozu alindi / alinmadi olarak isaretler. @param array<string, mixed> $input */
    public static function mark(MedicationPlan $plan, array $input): void
    {
        $data = Validator::make($input, ['time' => ['required', Rule::in($plan->times)], 'taken' => ['required', 'boolean']])->validate();

        MedicationDose::updateOrCreate(
            ['medication_plan_id' => $plan->id, 'due_at' => today()->setTimeFromTimeString($data['time'])],
            ['taken_at' => filter_var($data['taken'], FILTER_VALIDATE_BOOLEAN) ? now() : null],
        );
    }
}
