<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\User;
use App\Models\WaitlistEntry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\Concerns\CreatesClinicData;
use Tests\TestCase;

class AppointmentRulesTest extends TestCase
{
    use CreatesClinicData, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
    }

    /** @return array{0: User, 1: User, 2: Appointment} */
    private function scenario(string $status = 'confirmed'): array
    {
        $docUser = $this->makeUser('doctor');
        $doctor = $this->makeDoctor($docUser);
        $patientUser = $this->makeUser('patient');
        $appointment = $this->makeAppointment($this->makePatient($patientUser), $doctor, $status);

        return [$docUser, $patientUser, $appointment];
    }

    private function setStatus($docUser, Appointment $appointment, string $status)
    {
        return $this->actingAs($docUser)->patch(route('appointments.updateStatus', $appointment), ['status' => $status]);
    }

    public function test_doctor_cannot_complete_or_mark_no_show_before_the_appointment_starts(): void
    {
        [$docUser, , $appointment] = $this->scenario();

        foreach (['completed', 'no_show'] as $status) {
            $this->setStatus($docUser, $appointment, $status)->assertSessionHasErrors('status');
            $this->assertSame('confirmed', $appointment->fresh()->status);
        }
    }

    public function test_doctor_can_complete_or_mark_no_show_after_the_start_time(): void
    {
        foreach (['completed', 'no_show'] as $status) {
            [$docUser, , $appointment] = $this->scenario();
            $this->travelTo($appointment->scheduled_at->copy()->addMinutes(5));

            $this->setStatus($docUser, $appointment, $status)->assertRedirect(route('dashboard'));
            $this->assertSame($status, $appointment->fresh()->status);

            $this->travelBack();
        }
    }

    public function test_finished_appointments_cannot_be_reopened_or_changed(): void
    {
        foreach (['completed', 'cancelled', 'no_show'] as $final) {
            [$docUser, , $appointment] = $this->scenario($final);
            $this->travelTo($appointment->scheduled_at->copy()->addHour());

            foreach (['confirmed', 'completed', 'cancelled', 'no_show'] as $to) {
                $this->setStatus($docUser, $appointment, $to)->assertSessionHasErrors('status');
            }
            $this->assertSame($final, $appointment->fresh()->status);

            $this->travelBack();
        }
    }

    public function test_pending_can_only_be_confirmed_or_cancelled(): void
    {
        [$docUser, , $appointment] = $this->scenario('pending');

        $this->setStatus($docUser, $appointment, 'completed')->assertSessionHasErrors('status');
        $this->assertSame('pending', $appointment->fresh()->status);

        $this->setStatus($docUser, $appointment, 'confirmed')->assertRedirect(route('dashboard'));
        $this->assertSame('confirmed', $appointment->fresh()->status);
    }

    public function test_patient_can_cancel_an_upcoming_appointment_but_not_a_started_one(): void
    {
        [, $patientUser, $upcoming] = $this->scenario();
        $this->actingAs($patientUser)->patch(route('appointments.cancel', $upcoming))->assertRedirect(route('dashboard'));
        $this->assertSame('cancelled', $upcoming->fresh()->status);

        [, $otherPatientUser, $started] = $this->scenario();
        $this->travelTo($started->scheduled_at->copy()->addMinutes(1));

        $this->actingAs($otherPatientUser)->patch(route('appointments.cancel', $started))->assertSessionHasErrors('status');
        $this->assertSame('confirmed', $started->fresh()->status);
    }

    public function test_cancelling_a_future_slot_notifies_the_waitlist_but_a_past_slot_does_not(): void
    {
        [$docUser, , $future] = $this->scenario();
        $waiting = $this->makePatient($this->makeUser('patient'));
        $entry = WaitlistEntry::create(['patient_id' => $waiting->id, 'doctor_id' => $future->doctor_id, 'status' => 'waiting']);

        $this->setStatus($docUser, $future, 'cancelled')->assertRedirect(route('dashboard'));
        $this->assertSame('notified', $entry->fresh()->status);

        WaitlistEntry::whereKey($entry->id)->update(['status' => 'waiting', 'notified_at' => null, 'freed_slot_at' => null]);
        $this->assertSame('waiting', $entry->fresh()->status);
        $past = $this->makeAppointment($this->makePatient($this->makeUser('patient')), $future->doctor, 'confirmed');
        $this->travelTo($past->scheduled_at->copy()->addHour());

        $this->setStatus($docUser, $past, 'cancelled')->assertRedirect(route('dashboard'));
        $this->assertSame('cancelled', $past->fresh()->status);
        $this->assertSame('waiting', $entry->fresh()->status);
    }
}
