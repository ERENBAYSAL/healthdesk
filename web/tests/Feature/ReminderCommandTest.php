<?php

namespace Tests\Feature;

use App\Mail\AppointmentReminderMail;
use App\Models\Appointment;
use App\Models\AuditLog;
use App\Models\Doctor;
use App\Models\Patient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\Concerns\CreatesClinicData;
use Tests\TestCase;

class ReminderCommandTest extends TestCase
{
    use CreatesClinicData, RefreshDatabase;

    // PHPUnit her test icin yeni bir test nesnesi olusturur; bu alanlar testler arasinda tasinmaz
    // (static degiskenler tasinirdi ve bellek veritabani sifirlandigi icin eski numaralar kalirdi).
    private ?Doctor $doctor = null;

    private ?Patient $patient = null;

    private function appointment(string $status, int $hours, int $minutes = 0, bool $sent = false): Appointment
    {
        $this->doctor ??= $this->makeDoctor($this->makeUser('doctor'));
        $this->patient ??= $this->makePatient($this->makeUser('patient'));

        return Appointment::create([
            'patient_id' => $this->patient->id,
            'doctor_id' => $this->doctor->id,
            'scheduled_at' => now()->addHours($hours)->addMinutes($minutes),
            'status' => $status,
            'reminder_sent' => $sent,
        ]);
    }

    public function test_it_queues_one_reminder_only_for_confirmed_appointments_inside_the_window(): void
    {
        Mail::fake();
        $this->freezeTime();

        $inWindow = $this->appointment('confirmed', 24);
        $tooFar = $this->appointment('confirmed', 30);
        $tooSoon = $this->appointment('confirmed', 20);
        $cancelled = $this->appointment('cancelled', 24, 15);
        $alreadySent = $this->appointment('confirmed', 24, 30, true);
        $auditBefore = AuditLog::count();

        $this->artisan('appointments:send-reminders')->assertSuccessful();

        Mail::assertQueued(AppointmentReminderMail::class, 1);
        Mail::assertQueued(AppointmentReminderMail::class, fn ($mail) => $mail->appointment->id === $inWindow->id);

        $this->assertTrue((bool) $inWindow->fresh()->reminder_sent);
        foreach ([$tooFar, $tooSoon, $cancelled] as $untouched) {
            $this->assertFalse((bool) $untouched->fresh()->reminder_sent, "#{$untouched->id} isaretlenmemeli");
        }
        $this->assertTrue((bool) $alreadySent->fresh()->reminder_sent);

        $this->assertSame($auditBefore, AuditLog::count(), 'Hatirlatma isareti denetim kaydina yazilmamali');
    }

    public function test_a_second_run_does_not_send_the_reminder_again(): void
    {
        Mail::fake();
        $this->freezeTime();
        $this->appointment('confirmed', 24);

        $this->artisan('appointments:send-reminders')->assertSuccessful();
        $this->artisan('appointments:send-reminders')->assertSuccessful();

        Mail::assertQueued(AppointmentReminderMail::class, 1);
    }
}
