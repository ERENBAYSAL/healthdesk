<?php

namespace App\Http\Controllers\Doctor;

use App\Http\Controllers\Controller;
use App\Models\Doctor;
use App\Models\DoctorTemplate;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TemplateController extends Controller
{
    private const MAX = 100;

    public function index(Request $request): View
    {
        return view('doctor.templates', [
            'templates' => DoctorTemplate::where('doctor_id', $this->doctor($request)->id)->orderBy('type')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $doctor = $this->doctor($request);
        abort_if(DoctorTemplate::where('doctor_id', $doctor->id)->count() >= self::MAX, 422);
        $template = DoctorTemplate::create($this->validated($request) + ['doctor_id' => $doctor->id]);

        // Muayene ekrani sayfadan cikmadan kaydeder.
        return $request->expectsJson()
            ? response()->json($template->only(['id', 'name', 'content']), 201)
            : redirect()->route('doctor.templates')->with('status', __('visit.template_saved'));
    }

    public function update(Request $request, DoctorTemplate $template): RedirectResponse
    {
        abort_unless($template->doctor_id === $this->doctor($request)->id, 403);
        $template->update(collect($this->validated($request))->except('type')->all());

        return redirect()->route('doctor.templates')->with('status', __('visit.template_saved'));
    }

    public function destroy(Request $request, DoctorTemplate $template): RedirectResponse
    {
        abort_unless($template->doctor_id === $this->doctor($request)->id, 403);
        $template->delete();

        return redirect()->route('doctor.templates')->with('status', __('visit.template_deleted'));
    }

    /** @return array{type: string, name: string, content: array<string, mixed>} */
    private function validated(Request $request): array
    {
        $note = $request->input('type') === 'note';
        $data = $request->validate([
            'type' => ['required', Rule::in(DoctorTemplate::TYPES)],
            'name' => ['required', 'string', 'max:80'],
            'chief_complaint' => ['nullable', 'string', 'max:2000'],
            'findings' => ['nullable', 'string', 'max:5000'],
            'diagnosis' => [Rule::requiredIf($note), 'nullable', 'string', 'max:1000'],
            'plan' => ['nullable', 'string', 'max:5000'],
            'medicine_name' => [Rule::requiredIf(! $note), 'array', 'max:20'],
            'medicine_name.*' => ['required', 'string', 'max:255'],
            'dosage' => [Rule::requiredIf(! $note), 'array', 'size:' . count((array) $request->input('medicine_name', []))],
            'dosage.*' => ['required', 'string', 'max:255'],
        ], [], ['name' => __('visit.template_name'), 'diagnosis' => __('clinical.encounter_diagnosis'), 'medicine_name.*' => __('clinical.medicine_name'), 'dosage.*' => __('clinical.dosage')]);

        return [
            'type' => $data['type'],
            'name' => $data['name'],
            'content' => $note
                ? collect(DoctorTemplate::NOTE_FIELDS)->mapWithKeys(fn (string $field) => [$field => $data[$field] ?? ''])->all()
                : ['medicines' => array_map(fn ($name, $dosage) => ['name' => $name, 'dosage' => $dosage], array_values($data['medicine_name']), array_values($data['dosage']))],
        ];
    }

    private function doctor(Request $request): Doctor
    {
        return $request->user()->doctor ?? abort(403);
    }
}
