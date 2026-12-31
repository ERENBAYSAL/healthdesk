<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\Encounter;
use App\Models\Invoice;
use App\Models\LabResult;
use App\Models\Patient;
use App\Models\Prescription;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class PatientTimeline
{
    /** @return Collection<int, array<string, mixed>> yeniden eskiye sirali */
    public static function for(Patient $patient): Collection
    {
        $events = collect();

        foreach (Appointment::with('doctor.user')->where('patient_id', $patient->id)->get() as $appointment) {
            $events->push(self::event('appointment', $appointment->scheduled_at, 'd.m.Y H:i', [
                'title' => self::doctorName($appointment->doctor),
                'subtitle' => $appointment->doctor?->specialty ? __('specialties.' . $appointment->doctor->specialty) : null,
                'badge' => ['class' => 'hd-badge--' . $appointment->status, 'label' => __('status.' . $appointment->status)],
            ]));
        }

        foreach (Encounter::with('doctor.user')->where('patient_id', $patient->id)->get() as $note) {
            $events->push(self::event('encounter', $note->created_at, 'd.m.Y H:i', [
                'title' => $note->diagnosis,
                'subtitle' => self::doctorName($note->doctor),
            ]));
        }

        $prescriptions = Prescription::with(['items', 'appointment.doctor.user'])
            ->whereHas('appointment', fn ($q) => $q->where('patient_id', $patient->id))
            ->get();

        foreach ($prescriptions as $prescription) {
            $events->push(self::event('prescription', $prescription->created_at, 'd.m.Y H:i', [
                'title' => $prescription->items->pluck('medicine_name')->implode(', ') ?: '—',
                'subtitle' => self::doctorName($prescription->appointment?->doctor),
                'link' => ['url' => route('prescriptions.pdf', $prescription), 'label' => __('records.download_pdf')],
            ]));
        }

        $labs = LabResult::where('patient_id', $patient->id)->get();
        $doctors = Doctor::withTrashed()->with('user')
            ->whereIn('id', $labs->pluck('doctor_id')->filter()->unique()->all())
            ->get()->keyBy('id');

        foreach ($labs as $lab) {
            $events->push(self::event('lab', Carbon::parse($lab->tested_at), 'd.m.Y', [
                'title' => $lab->test_name,
                'subtitle' => self::doctorName($doctors->get($lab->doctor_id)),
                'value' => $lab->result,
                'link' => $lab->file_path ? ['url' => route('lab-results.file', $lab), 'label' => __('records.view_report')] : null,
            ]));
        }

        $invoices = Invoice::with('appointment.doctor.user')
            ->whereHas('appointment', fn ($q) => $q->where('patient_id', $patient->id))
            ->get();

        foreach ($invoices as $invoice) {
            $paid = $invoice->status === 'paid';
            $events->push(self::event('invoice', $invoice->created_at, 'd.m.Y H:i', [
                'title' => number_format($invoice->amount, 2) . ' ₺',
                'subtitle' => self::doctorName($invoice->appointment?->doctor),
                'badge' => ['class' => $paid ? 'hd-badge--completed' : 'hd-badge--pending', 'label' => $paid ? __('records.paid') : __('records.unpaid')],
                'link' => ['url' => route('invoices.pdf', $invoice), 'label' => __('records.download_pdf')],
            ]));
        }

        return $events->sortByDesc(fn (array $event) => $event['at']->getTimestamp())->values();
    }

    /** @param array<string, mixed> $data */
    private static function event(string $type, $at, string $format, array $data): array
    {
        return $data + [
            'type' => $type,
            'at' => $at,
            'date_format' => $format,
            'subtitle' => null,
            'badge' => null,
            'value' => null,
            'link' => null,
        ];
    }

    private static function doctorName(?Doctor $doctor): string
    {
        return $doctor?->user->name ?? '—';
    }
}
