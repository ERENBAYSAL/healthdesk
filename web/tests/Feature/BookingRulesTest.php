<?php

namespace Tests\Feature;

use App\Models\Appointment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreatesClinicData;
use Tests\TestCase;

class BookingRulesTest extends TestCase
{
    use CreatesClinicData, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
    }

    private function monday(): Carbon
    {
        return now()->next(Carbon::MONDAY)->startOfDay();
    }

    private function book($patientUser, $doctor, Carbon $at)
    {
        return $this->actingAs($patientUser)->post(route('appointments.store'), [
            'doctor_id' => $doctor->id,
            'scheduled_at' => $at->format('Y-m-d\TH:i'),
        ]);
    }

    public function test_web_booking_requires_a_slot_on_the_grid(): void
    {
        $doctor = $this->makeDoctor($this->makeUser('doctor'));
        $patientUser = $this->makeUser('patient');
        $this->makePatient($patientUser);
        $day = $this->monday();

        $this->book($patientUser, $doctor, $day->copy()->setTime(8, 7))->assertSessionHasErrors('scheduled_at');
        $this->assertSame(0, Appointment::count());

        $this->book($patientUser, $doctor, $day->copy()->setTime(8, 30))->assertRedirect(route('dashboard'));
        $this->assertSame(1, Appointment::count());
    }

    public function test_a_patient_cannot_hold_two_active_appointments_at_the_same_time(): void
    {
        $doctorA = $this->makeDoctor($this->makeUser('doctor'));
        $doctorB = $this->makeDoctor($this->makeUser('doctor'), 'Dahiliye');
        $patientUser = $this->makeUser('patient');
        $this->makePatient($patientUser);
        $otherUser = $this->makeUser('patient');
        $this->makePatient($otherUser);
        $at = $this->monday()->setTime(10, 0);

        $this->book($patientUser, $doctorA, $at)->assertRedirect(route('dashboard'));
        $this->book($patientUser, $doctorB, $at)->assertSessionHasErrors('scheduled_at');
        $this->assertSame(1, Appointment::count());

        $this->book($otherUser, $doctorB, $at)->assertRedirect(route('dashboard'));
        $this->assertSame(2, Appointment::count());
    }

    public function test_recent_no_show_blocks_booking_for_seven_days_then_expires(): void
    {
        $doctor = $this->makeDoctor($this->makeUser('doctor'));
        $patientUser = $this->makeUser('patient');
        $patient = $this->makePatient($patientUser);
        Appointment::create([
            'patient_id' => $patient->id,
            'doctor_id' => $doctor->id,
            'scheduled_at' => now()->subDay(),
            'status' => 'no_show',
        ]);

        $this->book($patientUser, $doctor, $this->monday()->setTime(10, 0))->assertSessionHasErrors('scheduled_at');
        $this->assertSame(1, Appointment::count());

        $this->travel(8)->days();
        $this->book($patientUser, $doctor, $this->monday()->setTime(10, 0))->assertRedirect(route('dashboard'));
        $this->assertSame(2, Appointment::count());
    }

    public function test_api_rejects_weekends_and_hours_outside_the_clinic(): void
    {
        $doctor = $this->makeDoctor($this->makeUser('doctor'));
        $patientUser = $this->makeUser('patient');
        $this->makePatient($patientUser);
        Sanctum::actingAs($patientUser);

        $saturday = $this->monday()->addDays(5)->setTime(10, 0);
        $this->postJson('/api/appointments', ['doctor_id' => $doctor->id, 'scheduled_at' => $saturday->format('Y-m-d H:i:s')])->assertStatus(422);

        $early = $this->monday()->setTime(7, 30);
        $this->postJson('/api/appointments', ['doctor_id' => $doctor->id, 'scheduled_at' => $early->format('Y-m-d H:i:s')])->assertStatus(422);

        $late = $this->monday()->setTime(18, 0);
        $this->postJson('/api/appointments', ['doctor_id' => $doctor->id, 'scheduled_at' => $late->format('Y-m-d H:i:s')])->assertStatus(422);

        $this->assertSame(0, Appointment::count());
    }

    public function test_api_rejects_off_grid_times_and_accepts_grid_times(): void
    {
        $doctor = $this->makeDoctor($this->makeUser('doctor'));
        $patientUser = $this->makeUser('patient');
        $this->makePatient($patientUser);
        Sanctum::actingAs($patientUser);
        $day = $this->monday();

        $this->postJson('/api/appointments', ['doctor_id' => $doctor->id, 'scheduled_at' => $day->copy()->setTime(8, 7)->format('Y-m-d H:i:s')])->assertStatus(422);
        $this->assertSame(0, Appointment::count());

        $this->postJson('/api/appointments', ['doctor_id' => $doctor->id, 'scheduled_at' => $day->copy()->setTime(8, 0)->format('Y-m-d H:i:s')])->assertStatus(201);
        $this->assertSame('08:00', Appointment::firstOrFail()->scheduled_at->format('H:i'));
    }

    public function test_api_converts_utc_times_to_the_clinic_time_zone(): void
    {
        $doctor = $this->makeDoctor($this->makeUser('doctor'));
        $patientUser = $this->makeUser('patient');
        $this->makePatient($patientUser);
        Sanctum::actingAs($patientUser);

        $local = $this->monday()->setTime(9, 0);
        $utc = $local->copy()->utc()->format('Y-m-d\TH:i:s\Z');

        $this->postJson('/api/appointments', ['doctor_id' => $doctor->id, 'scheduled_at' => $utc])->assertStatus(201);
        $this->assertSame('09:00', Appointment::firstOrFail()->scheduled_at->format('H:i'));
    }

    public function test_api_blocks_patient_overlap_and_reports_doctor_conflicts(): void
    {
        $doctorA = $this->makeDoctor($this->makeUser('doctor'));
        $doctorB = $this->makeDoctor($this->makeUser('doctor'), 'Dahiliye');
        $patientUser = $this->makeUser('patient');
        $this->makePatient($patientUser);
        $otherUser = $this->makeUser('patient');
        $this->makePatient($otherUser);
        $at = $this->monday()->setTime(10, 0)->format('Y-m-d H:i:s');

        Sanctum::actingAs($patientUser);
        $this->postJson('/api/appointments', ['doctor_id' => $doctorA->id, 'scheduled_at' => $at])->assertStatus(201);
        $this->postJson('/api/appointments', ['doctor_id' => $doctorB->id, 'scheduled_at' => $at])->assertStatus(422);

        Sanctum::actingAs($otherUser);
        $this->postJson('/api/appointments', ['doctor_id' => $doctorA->id, 'scheduled_at' => $at])->assertStatus(409);
        $this->assertSame(1, Appointment::count());
    }

    public function test_api_applies_the_no_show_block(): void
    {
        $doctor = $this->makeDoctor($this->makeUser('doctor'));
        $patientUser = $this->makeUser('patient');
        $patient = $this->makePatient($patientUser);
        Appointment::create(['patient_id' => $patient->id, 'doctor_id' => $doctor->id, 'scheduled_at' => now()->subDay(), 'status' => 'no_show']);

        Sanctum::actingAs($patientUser);
        $this->postJson('/api/appointments', ['doctor_id' => $doctor->id, 'scheduled_at' => $this->monday()->setTime(10, 0)->format('Y-m-d H:i:s')])->assertStatus(422);
        $this->assertSame(1, Appointment::count());
    }
}
