<?php

namespace Tests\Feature\Api;

use App\Models\LabResult;
use App\Models\Prescription;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreatesClinicData;
use Tests\TestCase;

class ApiResponseLeakTest extends TestCase
{
    use CreatesClinicData, RefreshDatabase;

    public function test_the_prescription_list_does_not_expose_the_doctors_email(): void
    {
        $patientUser = $this->makeUser('patient');
        $patient = $this->makePatient($patientUser);
        $doctorUser = $this->makeUser('doctor');
        $doctor = $this->makeDoctor($doctorUser);
        $appointment = $this->makeAppointment($patient, $doctor, 'completed');

        $prescription = Prescription::create(['appointment_id' => $appointment->id, 'notes' => 'Tok karnina']);
        $prescription->items()->create(['medicine_name' => 'Aspirin', 'dosage' => '1x1']);

        Sanctum::actingAs($patientUser);
        $response = $this->getJson('/api/prescriptions')->assertOk();

        $this->assertStringNotContainsString($doctorUser->email, $response->getContent());
        $response->assertJsonPath('0.appointment.doctor.user.name', $doctorUser->name)
            ->assertJsonPath('0.items.0.medicine_name', 'Aspirin');
    }

    public function test_the_lab_result_list_does_not_expose_storage_paths(): void
    {
        $patientUser = $this->makeUser('patient');
        $patient = $this->makePatient($patientUser);
        $doctor = $this->makeDoctor($this->makeUser('doctor'));
        $appointment = $this->makeAppointment($patient, $doctor, 'completed');

        LabResult::create([
            'patient_id' => $patient->id,
            'doctor_id' => $doctor->id,
            'appointment_id' => $appointment->id,
            'test_name' => 'Hemogram',
            'result' => 'Normal',
            'tested_at' => now()->toDateString(),
            'file_path' => 'lab-reports/secret.pdf',
            'file_original_name' => 'rapor.pdf',
        ]);

        Sanctum::actingAs($patientUser);
        $response = $this->getJson('/api/lab-results')->assertOk();

        $response->assertJsonPath('0.test_name', 'Hemogram')
            ->assertJsonMissingPath('0.file_path')
            ->assertJsonMissingPath('0.image_path');
        $this->assertStringNotContainsString('secret.pdf', $response->getContent());
    }

    public function test_a_patient_only_sees_their_own_prescriptions_and_lab_results(): void
    {
        $owner = $this->makePatient($this->makeUser('patient'));
        $doctor = $this->makeDoctor($this->makeUser('doctor'));
        $appointment = $this->makeAppointment($owner, $doctor, 'completed');

        $prescription = Prescription::create(['appointment_id' => $appointment->id, 'notes' => 'Sadece sahibi gorur']);
        $prescription->items()->create(['medicine_name' => 'Aspirin', 'dosage' => '1x1']);
        LabResult::create([
            'patient_id' => $owner->id,
            'doctor_id' => $doctor->id,
            'appointment_id' => $appointment->id,
            'test_name' => 'Hemogram',
            'result' => 'Normal',
            'tested_at' => now()->toDateString(),
        ]);

        $strangerUser = $this->makeUser('patient');
        $this->makePatient($strangerUser);

        Sanctum::actingAs($strangerUser);
        $this->getJson('/api/prescriptions')->assertOk()->assertExactJson([]);
        $this->getJson('/api/lab-results')->assertOk()->assertExactJson([]);
    }
}
