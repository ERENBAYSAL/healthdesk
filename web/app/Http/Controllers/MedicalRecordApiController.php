<?php

namespace App\Http\Controllers;

use App\Models\Doctor;
use App\Models\Encounter;
use App\Models\Invoice;
use App\Models\LabResult;
use App\Models\Prescription;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class MedicalRecordApiController extends Controller
{
    private const LIMIT = 100;

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($user->role !== 'patient') {
            return response()->json(['message' => __('api.patients_only')], 403);
        }

        $patient = $user->patient;

        if (! $patient) {
            return response()->json(['message' => __('api.patient_profile_missing')], 422);
        }

        return response()->json([
            'encounters' => $this->encounters($patient->id),
            'prescriptions' => $this->prescriptions($patient->id),
            'lab_results' => $this->labResults($patient->id),
            'invoices' => $this->invoices($patient->id),
        ]);
    }

    private function specialty(?Doctor $doctor): ?string
    {
        return $doctor?->specialty ? __('specialties.' . $doctor->specialty) : null;
    }

    private function encounters(int $patientId): array
    {
        return Encounter::with(['appointment:id,scheduled_at', 'doctor.user:id,name'])
            ->where('patient_id', $patientId)
            ->orderByDesc('created_at')
            ->limit(self::LIMIT)
            ->get()
            ->map(fn (Encounter $note) => [
                'id' => $note->id,
                'appointment_id' => $note->appointment_id,
                'date' => ($note->appointment->scheduled_at ?? $note->created_at)->toIso8601String(),
                'doctor_name' => $note->doctor?->user?->name,
                'specialty_label' => $this->specialty($note->doctor),
                'chief_complaint' => $note->chief_complaint,
                'findings' => $note->findings,
                'diagnosis' => $note->diagnosis,
                'plan' => $note->plan,
            ])->values()->all();
    }

    private function prescriptions(int $patientId): array
    {
        return Prescription::with(['items', 'appointment.doctor.user:id,name'])
            ->whereHas('appointment', fn ($query) => $query->where('patient_id', $patientId))
            ->orderByDesc('created_at')
            ->limit(self::LIMIT)
            ->get()
            ->map(fn (Prescription $prescription) => [
                'id' => $prescription->id,
                'appointment_id' => $prescription->appointment_id,
                'date' => $prescription->created_at->toIso8601String(),
                'doctor_name' => $prescription->appointment?->doctor?->user?->name,
                'specialty_label' => $this->specialty($prescription->appointment?->doctor),
                'notes' => $prescription->notes,
                'items' => $prescription->items->map(fn ($item) => [
                    'medicine_name' => $item->medicine_name,
                    'dosage' => $item->dosage,
                ])->values()->all(),
                'pdf_url' => url('/api/prescriptions/' . $prescription->id . '/pdf'),
            ])->values()->all();
    }

    private function labResults(int $patientId): array
    {
        $results = LabResult::where('patient_id', $patientId)
            ->orderByDesc('tested_at')
            ->limit(self::LIMIT)
            ->get();

        $doctors = Doctor::withTrashed()->with('user:id,name')
            ->whereIn('id', $results->pluck('doctor_id')->filter()->unique()->all())
            ->get()->keyBy('id');

        return $results->map(fn (LabResult $lab) => [
            'id' => $lab->id,
            'test_name' => $lab->test_name,
            'result' => $lab->result,
            'tested_at' => Carbon::parse($lab->tested_at)->toDateString(),
            'doctor_name' => $doctors->get($lab->doctor_id)?->user?->name,
            'has_file' => ! empty($lab->file_path),
            'file_url' => ! empty($lab->file_path) ? url('/api/lab-results/' . $lab->id . '/file') : null,
        ])->values()->all();
    }

    private function invoices(int $patientId): array
    {
        return Invoice::with('appointment.doctor.user:id,name')
            ->whereHas('appointment', fn ($query) => $query->where('patient_id', $patientId))
            ->orderByDesc('created_at')
            ->limit(self::LIMIT)
            ->get()
            ->map(fn (Invoice $invoice) => [
                'id' => $invoice->id,
                'appointment_id' => $invoice->appointment_id,
                'date' => $invoice->created_at->toIso8601String(),
                'doctor_name' => $invoice->appointment?->doctor?->user?->name,
                'specialty_label' => $this->specialty($invoice->appointment?->doctor),
                'amount' => (float) $invoice->amount,
                'sgk_covered_amount' => (float) $invoice->sgk_covered_amount,
                'patient_payable_amount' => (float) $invoice->patient_payable_amount,
                'status' => $invoice->status,
                'paid_at' => $invoice->paid_at?->toIso8601String(),
                'can_pay' => $invoice->status !== 'paid',
                'pdf_url' => url('/api/invoices/' . $invoice->id . '/pdf'),
            ])->values()->all();
    }
}
