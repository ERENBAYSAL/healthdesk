<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreatesClinicData;
use Tests\TestCase;

class AppointmentApiRulesTest extends TestCase
{
    use CreatesClinicData, RefreshDatabase;

    public function test_api_enforces_status_transitions_for_doctors(): void
    {
        $docUser = $this->makeUser('doctor');
        $doctor = $this->makeDoctor($docUser);
        $appointment = $this->makeAppointment($this->makePatient($this->makeUser('patient')), $doctor);
        $url = "/api/appointments/{$appointment->id}";

        Sanctum::actingAs($docUser);
        $this->patchJson($url, ['status' => 'completed'])->assertStatus(422);
        $this->assertSame('confirmed', $appointment->fresh()->status);

        $this->travelTo($appointment->scheduled_at->copy()->addMinutes(5));
        $this->patchJson($url, ['status' => 'completed'])->assertStatus(200);
        $this->patchJson($url, ['status' => 'confirmed'])->assertStatus(422);
        $this->assertSame('completed', $appointment->fresh()->status);
    }

    public function test_api_patient_cannot_cancel_a_started_appointment(): void
    {
        $patientUser = $this->makeUser('patient');
        $appointment = $this->makeAppointment($this->makePatient($patientUser), $this->makeDoctor($this->makeUser('doctor')));
        $this->travelTo($appointment->scheduled_at->copy()->addMinutes(1));

        Sanctum::actingAs($patientUser);
        $this->patchJson("/api/appointments/{$appointment->id}", ['status' => 'cancelled'])->assertStatus(422);
        $this->assertSame('confirmed', $appointment->fresh()->status);
    }

    public function test_admin_can_still_correct_any_status(): void
    {
        $appointment = $this->makeAppointment(
            $this->makePatient($this->makeUser('patient')),
            $this->makeDoctor($this->makeUser('doctor')),
            'completed'
        );

        Sanctum::actingAs($this->makeUser('admin'));
        $this->patchJson("/api/appointments/{$appointment->id}", ['status' => 'confirmed'])->assertStatus(200);
        $this->assertSame('confirmed', $appointment->fresh()->status);
    }
}
