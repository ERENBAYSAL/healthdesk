<?php

namespace App\Http\Controllers\Care\Api;

use App\Support\Triage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TriageController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        abort_unless($request->user()->role === 'patient', 403, __('api.patients_only'));

        return response()->json(collect(Triage::categories())->map(fn (array $category, string $key) => [
            'key' => $key,
            'label' => $category['label'],
            'questions' => collect($category['questions'])->map(fn (string $text, string $question) => ['key' => $question, 'text' => $text])->values(),
        ])->values());
    }

    public function store(Request $request): JsonResponse
    {
        abort_unless($request->user()->role === 'patient', 403, __('api.patients_only'));

        $data = $request->validate([
            'category' => ['required', Rule::in(array_keys(Triage::MAP))],
            'answers' => 'required|array|min:1',
            'answers.*' => 'in:yes,no',
            'duration' => ['required', Rule::in(Triage::DURATIONS)],
            'severity' => ['required', Rule::in(Triage::SEVERITIES)],
        ]);
        $answers = array_intersect_key($data['answers'], Triage::MAP[$data['category']]['weights']);
        $result = Triage::analyze($data['category'], $answers, $data['duration'], $data['severity']);

        if ($patient = $request->user()->patient) {
            Triage::save($patient, $data['category'], $answers, $data['duration'], $data['severity'], $result);
        }

        return response()->json($result + [
            'specialty_label' => __('specialties.' . $result['specialty']),
            'level_label' => __('care.level_' . $result['urgency']),
            'steps' => array_values((array) __('triage.action_steps_' . $result['urgency'])),
        ], 201);
    }
}
