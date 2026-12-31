<?php

namespace Tests\Feature;

use App\Mail\AppointmentStatusMail;
use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\Patient;
use App\Models\WaitlistEntry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Tests\Concerns\CreatesClinicData;
use Tests\TestCase;

class WaitlistBookingTest extends TestCase
{
    use CreatesClinicData, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        app()->setLocale('tr');
    }

    private function slot(): Carbon
    {
        return now()->next(Carbon::MONDAY)->startOfDay()->setTime(10, 0);
    }

    private function notifiedEntry(Patient $patient, Doctor $doctor, Carbon $slot): WaitlistEntry
    {
        return WaitlistEntry::create([
            'patient_id' => $patient->id,
            'doctor_id' => $doctor->id,
            'status' => 'notified',
            'notified_at' => now(),
            'freed_slot_at' => $slot,
        ]);
    }

    private function appointmentAt(Patient $patient, Doctor $doctor, Carbon $when, string $status = 'confirmed'): Appointment
    {
        return Appointment::create([
            'patient_id' => $patient->id,
            'doctor_id' => $doctor->id,
            'scheduled_at' => $when,
            'status' => $status,
        ]);
    }

    public function test_booking_a_freed_slot_creates_a_confirmed_appointment_and_sends_the_mail(): void
    {
        $doctor = $this->makeDoctor($this->makeUser('doctor'));
        $patientUser = $this->makeUser('patient');
        $patient = $this->makePatient($patientUser);
        $slot = $this->slot();
        $entry = $this->notifiedEntry($patient, $doctor, $slot);

        $this->actingAs($patientUser)->post(route('waitlist.bookNow', $entry))->assertRedirect(route('dashboard'));

        $appointment = Appointment::firstOrFail();
        $this->assertSame('confirmed', $appointment->status);
        $this->assertTrue($appointment->scheduled_at->equalTo($slot));
        $this->assertSame('booked', $entry->fresh()->status);
        Mail::assertQueued(AppointmentStatusMail::class, 1);
    }

    public function test_a_slot_that_has_already_passed_cannot_be_booked(): void
    {
        $doctor = $this->makeDoctor($this->makeUser('doctor'));
        $patientUser = $this->makeUser('patient');
        $patient = $this->makePatient($patientUser);
        $entry = $this->notifiedEntry($patient, $doctor, now()->subHour());

        $this->actingAs($patientUser)->post(route('waitlist.bookNow', $entry))
            ->assertRedirect(route('appointments.book', ['doctor_id' => $doctor->id]));

        $this->assertSame(0, Appointment::count());
        $this->assertSame('cancelled', $entry->fresh()->status);
    }

    public function test_an_overlapping_appointment_blocks_the_booking_and_the_message_is_visible(): void
    {
        $doctorA = $this->makeDoctor($this->makeUser('doctor'));
        $doctorB = $this->makeDoctor($this->makeUser('doctor'), 'Dahiliye');
        $patientUser = $this->makeUser('patient');
        $patient = $this->makePatient($patientUser);
        $slot = $this->slot();
        $this->appointmentAt($patient, $doctorB, $slot);
        $entry = $this->notifiedEntry($patient, $doctorA, $slot);

        $this->actingAs($patientUser)->followingRedirects()->post(route('waitlist.bookNow', $entry))
            ->assertOk()
            ->assertSee(trans('flash.patient_double_booked', [], 'tr'));
        $this->assertSame(1, Appointment::count());
        $this->assertSame('notified', $entry->fresh()->status);
    }

    public function test_only_the_owner_of_the_entry_can_book_it(): void
    {
        $doctor = $this->makeDoctor($this->makeUser('doctor'));
        $owner = $this->makePatient($this->makeUser('patient'));
        $strangerUser = $this->makeUser('patient');
        $this->makePatient($strangerUser);
        $entry = $this->notifiedEntry($owner, $doctor, $this->slot());

        $this->actingAs($strangerUser)->post(route('waitlist.bookNow', $entry))->assertForbidden();

        $this->assertSame(0, Appointment::count());
        $this->assertSame('notified', $entry->fresh()->status);
    }

    public function test_a_slot_taken_in_the_meantime_cancels_the_entry_instead_of_double_booking(): void
    {
        $doctor = $this->makeDoctor($this->makeUser('doctor'));
        $patientUser = $this->makeUser('patient');
        $patient = $this->makePatient($patientUser);
        $other = $this->makePatient($this->makeUser('patient'));
        $slot = $this->slot();
        $this->appointmentAt($other, $doctor, $slot);
        $entry = $this->notifiedEntry($patient, $doctor, $slot);

        $this->actingAs($patientUser)->post(route('waitlist.bookNow', $entry))
            ->assertRedirect(route('appointments.book', ['doctor_id' => $doctor->id]));

        $this->assertSame(1, Appointment::count());
        $this->assertSame('cancelled', $entry->fresh()->status);
    }

    public function test_the_no_show_block_also_applies_to_waitlist_bookings(): void
    {
        $doctor = $this->makeDoctor($this->makeUser('doctor'));
        $patientUser = $this->makeUser('patient');
        $patient = $this->makePatient($patientUser);
        $this->appointmentAt($patient, $doctor, now()->subDay(), 'no_show');
        $entry = $this->notifiedEntry($patient, $doctor, $this->slot());

        $this->actingAs($patientUser)->post(route('waitlist.bookNow', $entry))
            ->assertRedirect(route('dashboard'))
            ->assertSessionHasErrors('scheduled_at');

        $this->assertSame(1, Appointment::count());
        $this->assertSame('notified', $entry->fresh()->status);
    }
}
