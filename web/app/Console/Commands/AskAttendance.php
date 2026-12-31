<?php

namespace App\Console\Commands;

use App\Models\Appointment;
use App\Support\Notify;
use Illuminate\Console\Command;

class AskAttendance extends Command
{
    protected $signature = 'appointments:ask-attendance';

    protected $description = 'Yarınki randevular için hastaya "Gelecek misiniz?" bildirimi gönderir';

    public function handle(): int
    {
        $appointments = Appointment::where('status', 'confirmed')
            ->whereNull('attendance_confirmed_at')->whereNull('attendance_asked_at')
            ->whereBetween('scheduled_at', [today()->addDay(), today()->addDay()->endOfDay()])
            ->with('patient.user', 'patient.guardian.user', 'doctor.user')->get();

        foreach ($appointments as $appointment) {
            Notify::patient($appointment->patient, 'attendance_ask', [
                'name' => $appointment->doctor?->user->name ?? '—',
                'date' => $appointment->scheduled_at->format('d.m.Y H:i'),
            ]);
            $appointment->forceFill(['attendance_asked_at' => now()])->save();
        }

        $this->info("Sorulan randevu: {$appointments->count()}");

        return self::SUCCESS;
    }
}
