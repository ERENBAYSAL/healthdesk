<?php

namespace Tests\Feature;

use App\Mail\AppointmentReminderMail;
use App\Models\Appointment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\Concerns\CreatesClinicData;
use Tests\TestCase;

class ReminderLocaleTest extends TestCase
{
    use CreatesClinicData, RefreshDatabase;

    public function test_reminders_are_built_in_the_default_site_language_even_when_the_command_starts_in_english(): void
    {
        Mail::fake();

        $patientUser = $this->makeUser('patient');
        $patient = $this->makePatient($patientUser);
        $doctor = $this->makeDoctor($this->makeUser('doctor'));

        Appointment::create([
            'patient_id' => $patient->id,
            'doctor_id' => $doctor->id,
            'scheduled_at' => now()->addHours(24),
            'status' => 'confirmed',
        ]);

        // Zamanlanmis komut, oturumsuz ve .env'deki varsayilan dille (en) baslar.
        app()->setLocale('en');

        $this->artisan('appointments:send-reminders')->assertSuccessful();

        Mail::assertQueued(
            AppointmentReminderMail::class,
            fn (AppointmentReminderMail $mail) => $mail->locale === 'tr' && $mail->hasTo($patientUser->email)
        );
    }

    public function test_a_visitor_without_a_session_gets_the_default_site_language(): void
    {
        $this->get('/')->assertOk()->assertSee('<html lang="tr"', false);
    }
}
