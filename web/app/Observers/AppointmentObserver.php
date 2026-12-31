<?php

namespace App\Observers;

use App\Models\Appointment;
use App\Models\User;
use App\Support\Billing;
use App\Support\Notify;

class AppointmentObserver
{
    public function created(Appointment $appointment): void
    {
        if (! in_array($appointment->status, ['pending', 'confirmed'], true) || $appointment->scheduled_at->isPast()) {
            return;
        }

        [$patientUser, $doctorUser, $patientName, , $date] = $this->context($appointment);
        $actor = auth()->user();

        if ($doctorUser && $actor?->id !== $doctorUser->id) {
            Notify::user($doctorUser, 'appointment_new', ['name' => $patientName, 'date' => $date], route('dashboard', [], false));
        }
    }

    /** Randevu baska saate tasinirsa hastanin eski "gelecegim" yaniti gecersizdir. */
    public function updating(Appointment $appointment): void
    {
        if ($appointment->isDirty('scheduled_at')) {
            $appointment->attendance_confirmed_at = null;
            $appointment->attendance_asked_at = null;
        }
    }

    public function updated(Appointment $appointment): void
    {
        $statusChanged = $appointment->wasChanged('status');
        $timeChanged = $appointment->wasChanged('scheduled_at');

        if (! $statusChanged && ! $timeChanged) {
            return;
        }

        [$patientUser, $doctorUser, $patientName, $doctorName, $date] = $this->context($appointment);
        $actor = auth()->user();
        $toPatient = $patientUser && $actor?->id !== $patientUser->id;
        $toDoctor = $doctorUser && $actor?->id !== $doctorUser->id;
        $dashboard = route('dashboard', [], false);

        if ($statusChanged) {
            if ($appointment->status === 'cancelled') {
                if ($toPatient) {
                    Notify::patient($appointment->patient, 'appointment_cancelled', ['name' => $doctorName, 'date' => $date]);
                }
                if ($toDoctor) {
                    Notify::user($doctorUser, 'appointment_cancelled', ['name' => $patientName, 'date' => $date], $dashboard);
                }
            } elseif ($appointment->status === 'completed' && $toPatient) {
                Notify::patient($appointment->patient, 'appointment_completed', ['name' => $doctorName, 'date' => $date]);
            } elseif ($appointment->status === 'no_show' && $toPatient) {
                Notify::patient($appointment->patient, 'appointment_no_show', ['name' => $doctorName, 'date' => $date]);
            }
        }

        // Randevu tamamlaninca doktorun muayene ucretiyle fatura otomatik olusur.
        if ($statusChanged && $appointment->status === 'completed') {
            Billing::createInvoiceFor($appointment);
        }

        if ($timeChanged && in_array($appointment->status, ['pending', 'confirmed'], true)) {
            if ($toPatient) {
                Notify::patient($appointment->patient, 'appointment_rescheduled', ['name' => $doctorName, 'date' => $date]);
            }
            if ($toDoctor) {
                Notify::user($doctorUser, 'appointment_rescheduled', ['name' => $patientName, 'date' => $date], $dashboard);
            }
        }
    }

    /** @return array{0: ?User, 1: ?User, 2: string, 3: string, 4: string} */
    private function context(Appointment $appointment): array
    {
        $appointment->loadMissing('patient.user', 'doctor.user');

        return [
            $appointment->patient?->contactUser(),
            $appointment->doctor?->user,
            $appointment->patient?->user->name ?? '—',
            $appointment->doctor?->user->name ?? '—',
            $appointment->scheduled_at->format('d.m.Y H:i'),
        ];
    }
}
