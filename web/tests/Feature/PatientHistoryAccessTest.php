<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesClinicData;
use Tests\TestCase;

class PatientHistoryAccessTest extends TestCase
{
    use CreatesClinicData, RefreshDatabase;

    public function test_doctor_needs_a_confirmed_or_completed_appointment_to_open_a_history(): void
    {
        $docUser = $this->makeUser('doctor');
        $doctor = $this->makeDoctor($docUser);
        $patient = $this->makePatient($this->makeUser('patient'));
        $url = route('doctor.patient-history', $patient);

        foreach (['cancelled', 'no_show', 'pending'] as $status) {
            $this->makeAppointment($patient, $doctor, $status);
        }
        $this->actingAs($docUser)->get($url)->assertForbidden();

        $this->makeAppointment($patient, $doctor, 'completed');
        $this->actingAs($docUser)->get($url)->assertOk();
    }

    public function test_a_confirmed_appointment_is_enough(): void
    {
        $docUser = $this->makeUser('doctor');
        $doctor = $this->makeDoctor($docUser);
        $patient = $this->makePatient($this->makeUser('patient'));
        $this->makeAppointment($patient, $doctor, 'confirmed');

        $this->actingAs($docUser)->get(route('doctor.patient-history', $patient))->assertOk();
    }

    public function test_another_doctor_and_the_patient_cannot_open_the_history(): void
    {
        $doctor = $this->makeDoctor($this->makeUser('doctor'));
        $otherDocUser = $this->makeUser('doctor');
        $this->makeDoctor($otherDocUser);
        $patientUser = $this->makeUser('patient');
        $patient = $this->makePatient($patientUser);
        $this->makeAppointment($patient, $doctor, 'completed');
        $url = route('doctor.patient-history', $patient);

        $this->actingAs($otherDocUser)->get($url)->assertForbidden();
        $this->actingAs($patientUser)->get($url)->assertForbidden();
    }
}
