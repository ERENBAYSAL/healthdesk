<?php

namespace Tests\Feature;

use App\Mail\AppointmentStatusMail;
use App\Support\AppointmentMail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Tests\Concerns\CreatesClinicData;
use Tests\TestCase;

class AppointmentMailTest extends TestCase
{
    use CreatesClinicData, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        app()->setLocale('tr');
    }

    public function test_a_web_booking_queues_one_confirmed_status_mail_to_the_patient(): void
    {
        Mail::fake();
        $doctor = $this->makeDoctor($this->makeUser('doctor'));
        $patientUser = $this->makeUser('patient');
        $this->makePatient($patientUser);
        $slot = now()->next(Carbon::MONDAY)->startOfDay()->setTime(10, 0);

        $this->actingAs($patientUser)->post(route('appointments.store'), [
            'doctor_id' => $doctor->id,
            'scheduled_at' => $slot->format('Y-m-d\TH:i'),
        ])->assertRedirect(route('dashboard'));

        Mail::assertQueued(AppointmentStatusMail::class, 1);
        Mail::assertQueued(AppointmentStatusMail::class, fn ($mail) => $mail->status === 'confirmed' && $mail->hasTo($patientUser->email));
    }

    public function test_a_doctor_cancellation_queues_a_cancelled_status_mail_to_the_patient(): void
    {
        Mail::fake();
        $docUser = $this->makeUser('doctor');
        $doctor = $this->makeDoctor($docUser);
        $patientUser = $this->makeUser('patient');
        $appointment = $this->makeAppointment($this->makePatient($patientUser), $doctor, 'confirmed');

        $this->actingAs($docUser)->patch(route('appointments.updateStatus', $appointment), ['status' => 'cancelled'])
            ->assertRedirect(route('dashboard'));

        Mail::assertQueued(AppointmentStatusMail::class, fn ($mail) => $mail->status === 'cancelled' && $mail->hasTo($patientUser->email));
    }

    public function test_nothing_is_queued_when_the_patient_has_no_email_address(): void
    {
        Mail::fake();
        $patientUser = $this->makeUser('patient');
        $appointment = $this->makeAppointment($this->makePatient($patientUser), $this->makeDoctor($this->makeUser('doctor')), 'confirmed');
        $patientUser->forceFill(['email' => ''])->save();

        AppointmentMail::sendStatus($appointment->fresh(), 'confirmed');

        Mail::assertNothingOutgoing();
    }

    public function test_a_mail_failure_is_swallowed_and_logged(): void
    {
        Log::spy();
        $appointment = $this->makeAppointment($this->makePatient($this->makeUser('patient')), $this->makeDoctor($this->makeUser('doctor')), 'confirmed');
        Mail::shouldReceive('to')->once()->andThrow(new \RuntimeException('smtp down'));

        AppointmentMail::sendStatus($appointment, 'confirmed');

        Log::shouldHaveReceived('error');
        $this->addToAssertionCount(1);
    }
}
