<?php

namespace Tests\Feature\Api;

use App\Mail\AppointmentStatusMail;
use App\Mail\WaitlistSlotMail;
use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\Patient;
use App\Models\User;
use App\Models\WaitlistEntry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreatesClinicData;
use Tests\TestCase;

class AppointmentWaitlistParityTest extends TestCase
{
    use CreatesClinicData, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        app()->setLocale('tr');
    }

    /** @return array{0: User, 1: Patient, 2: User, 3: Doctor, 4: Appointment} */
    private function booked(string $status = 'confirmed'): array
    {
        $patientUser = $this->makeUser('patient');
        $patient = $this->makePatient($patientUser);
        $doctorUser = $this->makeUser('doctor');
        $doctor = $this->makeDoctor($doctorUser);

        return [$patientUser, $patient, $doctorUser, $doctor, $this->makeAppointment($patient, $doctor, $status)];
    }

    private function waiting(Doctor $doctor): WaitlistEntry
    {
        $waitingPatient = $this->makePatient($this->makeUser('patient'));

        return WaitlistEntry::create(['patient_id' => $waitingPatient->id, 'doctor_id' => $doctor->id, 'status' => 'waiting']);
    }

    private function mailsTo(string $class, string $email, ?string $status = null): int
    {
        return Mail::sent($class)->merge(Mail::queued($class))
            ->filter(fn ($mail) => $mail->hasTo($email) && ($status === null || ($mail->status ?? null) === $status))
            ->count();
    }

    public function test_a_patient_cancelling_through_the_api_offers_the_slot_to_the_waitlist(): void
    {
        [$patientUser, , , $doctor, $appointment] = $this->booked();
        $entry = $this->waiting($doctor);
        $waitingEmail = $entry->patient->user->email;

        Sanctum::actingAs($patientUser);
        $this->patchJson("/api/appointments/{$appointment->id}", ['status' => 'cancelled'])->assertOk();

        $entry->refresh();
        $this->assertSame('notified', $entry->status);
        $this->assertTrue($entry->freed_slot_at->equalTo($appointment->scheduled_at));
        $this->assertSame(1, $this->mailsTo(WaitlistSlotMail::class, $waitingEmail));
        $this->assertSame(0, $this->mailsTo(AppointmentStatusMail::class, $patientUser->email));
    }

    public function test_a_doctor_cancelling_offers_the_slot_and_emails_the_patient(): void
    {
        [$patientUser, , $doctorUser, $doctor, $appointment] = $this->booked();
        $entry = $this->waiting($doctor);

        Sanctum::actingAs($doctorUser);
        $this->patchJson("/api/appointments/{$appointment->id}", ['status' => 'cancelled'])->assertOk();

        $this->assertSame('notified', $entry->fresh()->status);
        $this->assertSame(1, $this->mailsTo(AppointmentStatusMail::class, $patientUser->email, 'cancelled'));
    }

    public function test_a_doctor_completing_an_appointment_emails_the_patient_but_leaves_the_waitlist_alone(): void
    {
        [$patientUser, , $doctorUser, $doctor, $appointment] = $this->booked();
        $entry = $this->waiting($doctor);
        $this->travelTo($appointment->scheduled_at->copy()->addMinutes(5));

        Sanctum::actingAs($doctorUser);
        $this->patchJson("/api/appointments/{$appointment->id}", ['status' => 'completed'])->assertOk();

        $this->assertSame('waiting', $entry->fresh()->status);
        $this->assertSame(1, $this->mailsTo(AppointmentStatusMail::class, $patientUser->email, 'completed'));
    }

    public function test_a_slot_that_already_passed_is_not_offered(): void
    {
        [, , , $doctor, $appointment] = $this->booked();
        $entry = $this->waiting($doctor);
        $this->travelTo($appointment->scheduled_at->copy()->addHour());

        Sanctum::actingAs($this->makeUser('admin'));
        $this->patchJson("/api/appointments/{$appointment->id}", ['status' => 'cancelled'])->assertOk();

        $this->assertSame('cancelled', $appointment->fresh()->status);
        $this->assertSame('waiting', $entry->fresh()->status);
    }

    public function test_cancelling_an_already_cancelled_appointment_offers_nothing(): void
    {
        [, , , $doctor, $appointment] = $this->booked('cancelled');
        $entry = $this->waiting($doctor);

        Sanctum::actingAs($this->makeUser('admin'));
        $this->patchJson("/api/appointments/{$appointment->id}", ['status' => 'cancelled'])->assertOk();

        $this->assertSame('waiting', $entry->fresh()->status);
    }

    public function test_booking_through_the_api_sends_the_confirmation_email(): void
    {
        $patientUser = $this->makeUser('patient');
        $this->makePatient($patientUser);
        $doctor = $this->makeDoctor($this->makeUser('doctor'));
        $slot = now()->next(Carbon::MONDAY)->startOfDay()->setTime(10, 0);

        Sanctum::actingAs($patientUser);
        $this->postJson('/api/appointments', ['doctor_id' => $doctor->id, 'scheduled_at' => $slot->toIso8601String()])
            ->assertStatus(201);

        $this->assertSame(1, $this->mailsTo(AppointmentStatusMail::class, $patientUser->email, 'confirmed'));
    }
}
