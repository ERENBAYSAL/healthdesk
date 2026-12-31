<?php

namespace App\Http\Controllers;

use App\Support\HealthCalculator;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class HealthToolsController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        abort_unless(in_array($user->role, ['patient', 'doctor'], true), 403);

        $values = ['sex' => 'female', 'activity' => 'light'];
        $patient = $user->role === 'patient' ? $user->patient : null;

        if ($patient) {
            $values = array_merge($values, array_filter([
                'sex' => in_array($patient->gender, ['female', 'male'], true) ? $patient->gender : null,
                'age' => $patient->birth_date ? Carbon::parse($patient->birth_date)->age : null,
                'height' => $patient->height_cm !== null ? (float) $patient->height_cm : null,
                'weight' => $patient->weight_kg !== null ? (float) $patient->weight_kg : null,
            ], fn ($value) => $value !== null));
        }

        $results = null;
        $validator = null;

        if ($request->has('sex')) {
            $values = array_merge($values, $request->only(['sex', 'age', 'height', 'weight', 'activity']));

            $validator = Validator::make($request->query(), [
                'sex' => ['required', 'in:female,male'],
                'age' => ['required', 'integer', 'min:1', 'max:110'],
                'height' => ['required', 'numeric', 'min:50', 'max:250'],
                'weight' => ['required', 'numeric', 'min:3', 'max:400'],
                'activity' => ['required', 'in:' . implode(',', array_keys(HealthCalculator::ACTIVITY))],
            ], [], [
                'sex' => __('health.sex'),
                'age' => __('health.age'),
                'height' => __('health.height'),
                'weight' => __('health.weight'),
                'activity' => __('health.activity'),
            ]);

            if (! $validator->fails()) {
                $results = $this->calculate($validator->validated());
            }
        }

        // Profil doluysa sonuc hazir gelir; doktor ornek degerlerle baslar.
        if (! $request->has('sex')) {
            if ($user->role === 'doctor') {
                $values += ['age' => 35, 'height' => 170, 'weight' => 70];
            }

            $results = isset($values['age'], $values['height'], $values['weight']) ? $this->calculate($values) : null;
        }

        $view = view('health-tools', ['values' => $values, 'results' => $results]);

        return $validator && $validator->fails() ? $view->withErrors($validator) : $view;
    }

    /** @param array<string, mixed> $data @return array<string, mixed> */
    private function calculate(array $data): array
    {
        $age = (int) $data['age'];

        if ($age < 18) {
            return ['minor' => true];
        }

        $kg = (float) $data['weight'];
        $cm = (float) $data['height'];
        $bmi = HealthCalculator::bmi($kg, $cm);
        $bmr = HealthCalculator::bmr($data['sex'], $kg, $cm, $age);

        return [
            'minor' => false,
            'bmi' => $bmi,
            'category' => HealthCalculator::bmiCategory($bmi),
            'range' => HealthCalculator::healthyRange($cm),
            'bmr' => $bmr,
            'calories' => HealthCalculator::dailyCalories($bmr, $data['activity']),
            'ideal' => HealthCalculator::idealWeight($data['sex'], $cm),
            'pulse' => HealthCalculator::moderatePulse($age),
            'water' => HealthCalculator::dailyWater($data['sex']),
        ];
    }
}
