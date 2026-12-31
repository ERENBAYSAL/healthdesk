<?php

namespace App\Observers;

use App\Models\Appointment;
use App\Models\TriageResult;
use App\Models\User;
use App\Support\Notify;
use App\Support\RecordAccess;

class TriageResultObserver
{
    /** Ayni hastanin bir onceki kritik sonucu bu kadar dakikadan yeniyse yeni uyari gitmez. */
    private const REPEAT_WINDOW_MINUTES = 30;

    public function created(TriageResult $result): void
    {
        if ($result->urgency_level !== 'critical') {
            return;
        }

        $repeat = TriageResult::where('patient_id', $result->patient_id)
            ->where('urgency_level', 'critical')
            ->where('id', '<', $result->id)
            ->where('created_at', '>=', now()->subMinutes(self::REPEAT_WINDOW_MINUTES))
            ->exists();

        if ($repeat) {
            return;
        }

        $result->loadMissing('patient.user');

        $params = [
            'name' => $result->patient?->user->name ?? '—',
            // Kategori adi kayit anindaki dilde saklaniyor; bildirimde anahtar tutulur, ceviri gosterimde yapilir.
            'category_key' => (string) $result->category_key,
        ];

        foreach (User::where('role', 'admin')->get() as $admin) {
            Notify::user($admin, 'triage_critical', $params, route('admin.dashboard', [], false));
        }

        // Yalnizca hastayla onayli ve gelecekte randevusu olan doktorlar: hasta gecmisi erisim kuraliyla ayni.
        $doctorUsers = Appointment::with('doctor.user')
            ->where('patient_id', $result->patient_id)
            ->where('status', 'confirmed')
            ->where('scheduled_at', '>', now())
            ->get()
            ->filter(fn (Appointment $appointment) => RecordAccess::allows($result->patient, $appointment->doctor_id))
            ->pluck('doctor.user')
            ->filter()
            ->unique('id');

        foreach ($doctorUsers as $doctorUser) {
            Notify::user($doctorUser, 'triage_critical', $params, route('doctor.patient-history', $result->patient_id, false));
        }
    }
}
