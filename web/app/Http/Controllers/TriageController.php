<?php

namespace App\Http\Controllers;

use App\Models\Doctor;
use App\Support\Triage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TriageController extends Controller
{
    private array $categories;

    public function __construct()
    {
        $this->categories = Triage::categories();
    }

    public function create(): View
    {
        session()->forget(['triage.category', 'triage.answers']);

        return view('triage.step1', ['categories' => $this->categories]);
    }

    public function setCategory(Request $request): RedirectResponse
    {
        $request->validate(['category' => 'required|in:' . implode(',', array_keys($this->categories))]);

        session(['triage.category' => $request->category]);

        return redirect()->route('triage.step2');
    }

    public function step2(): View|RedirectResponse
    {
        $key = session('triage.category');

        if (! $key || ! isset($this->categories[$key])) {
            return redirect()->route('triage.create');
        }

        return view('triage.step2', ['key' => $key, 'category' => $this->categories[$key]]);
    }

    public function setAnswers(Request $request): RedirectResponse
    {
        $key = session('triage.category');

        if (! $key || ! isset($this->categories[$key])) {
            return redirect()->route('triage.create');
        }

        $request->validate([
            'answers' => 'required|array|min:1',
        ]);

        session(['triage.answers' => $request->answers]);

        return redirect()->route('triage.step3');
    }

    public function step3(): View|RedirectResponse
    {
        $key = session('triage.category');

        if (! $key || ! session('triage.answers')) {
            return redirect()->route('triage.create');
        }

        return view('triage.step3', ['category' => $this->categories[$key]]);
    }

    public function analyze(Request $request): View|RedirectResponse
    {
        $key = session('triage.category');
        $answers = session('triage.answers');

        if (! $key || ! $answers) {
            return redirect()->route('triage.create');
        }

        $request->validate([
            'duration' => 'required|in:new,few_days,week_plus',
            'severity' => 'required|in:mild,moderate,severe',
        ]);

        $category = $this->categories[$key];
        $result = Triage::analyze($key, $answers, (string) $request->duration, (string) $request->severity);
        ['specialty' => $specialty, 'urgency' => $urgencyLevel, 'recommendation' => $recommendation] = $result;

        $doctors = Doctor::with('user')->where('specialty', $specialty)->get();

        $answeredYes = collect($answers)->filter(fn ($v) => $v === 'yes')->keys()
            ->map(fn ($k) => $category['questions'][$k] ?? $k);

        $patient = $request->user()->patient;
        $healthNote = null;

        if ($patient) {
            Triage::save($patient, $key, $answers, (string) $request->duration, (string) $request->severity, $result);

            if ($patient->chronic_conditions || $patient->current_medications) {
                $healthNote = [
                    'chronic_conditions' => $patient->chronic_conditions,
                    'current_medications' => $patient->current_medications,
                ];
            }
        }

        session()->forget(['triage.category', 'triage.answers']);

        return view('triage.result', [
            'specialty' => $specialty,
            'doctors' => $doctors,
            'categoryLabel' => $category['label'],
            'answeredYes' => $answeredYes,
            'urgencyLevel' => $urgencyLevel,
            'recommendation' => $recommendation,
            'healthNote' => $healthNote,
        ]);
    }
}
