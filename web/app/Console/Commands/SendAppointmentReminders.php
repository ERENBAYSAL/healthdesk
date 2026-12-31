<?php

namespace App\Console\Commands;

use App\Http\Middleware\SetLocale;
use App\Mail\AppointmentReminderMail;
use App\Models\Appointment;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class SendAppointmentReminders extends Command
{
    protected $signature = 'appointments:send-reminders';

    protected $description = 'Yaklaşan randevular için hastalara hatırlatma e-postası gönderir (24 saat öncesinden)';

    public function handle(): int
    {
        // Zamanlanmis komut bir web istegi degildir; e-postalar sitenin varsayilan dilinde olusturulur.
        app()->setLocale(SetLocale::DEFAULT_LOCALE);

        $windowStart = now()->addHours(23);
        $windowEnd = now()->addHours(25);

        $appointments = Appointment::where('status', 'confirmed')
            ->where('reminder_sent', false)
            ->whereBetween('scheduled_at', [$windowStart, $windowEnd])
            ->with('patient.user', 'doctor.user')
            ->get();

        foreach ($appointments as $appointment) {
            try {
                if ($email = $appointment->patient?->contactUser()?->email) {
                    Mail::to($email)->send(new AppointmentReminderMail($appointment));
                }
                $appointment->update(['reminder_sent' => true]);
                $this->info("Hatirlatma gonderildi: randevu #{$appointment->id}");
            } catch (\Throwable $e) {
                Log::error('Randevu hatirlatma e-postasi gonderilemedi: ' . $e->getMessage());
            }
        }

        $this->info("Toplam {$appointments->count()} hatirlatma islendi.");

        return self::SUCCESS;
    }
}
