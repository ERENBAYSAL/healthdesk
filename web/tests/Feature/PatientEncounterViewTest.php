<?php

namespace Tests\Feature;

use App\Models\Doctor;
use App\Models\Encounter;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesClinicData;
use Tests\TestCase;

class PatientEncounterViewTest extends TestCase
{
    use CreatesClinicData, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        app()->setLocale('tr');
    }

    private function note(Patient $patient, Doctor $doctor, string $tag): Encounter
    {
        $appointment = $this->makeAppointment($patient, $doctor, 'completed');

        return Encounter::create([
            'appointment_id' => $appointment->id,
            'patient_id' => $patient->id,
            'doctor_id' => $doctor->id,
            'chief_complaint' => "Sikayet-{$tag}",
            'findings' => "Bulgu-{$tag}",
            'diagnosis' => "Tani-{$tag}",
            'plan' => "Plan-{$tag}",
        ]);
    }

    public function test_a_patient_reads_their_own_notes_with_the_doctors_name(): void
    {
        $doctor = $this->makeDoctor(User::factory()->create(['role' => 'doctor', 'name' => 'Dr. Notlu Doktor']));
        $patientUser = $this->makeUser('patient');
        $this->note($this->makePatient($patientUser), $doctor, 'X');

        $this->actingAs($patientUser)->get(route('medical-records'))
            ->assertOk()
            ->assertSee('Dr. Notlu Doktor')
            ->assertSee('Sikayet-X')
            ->assertSee('Bulgu-X')
            ->assertSee('Tani-X')
            ->assertSee('Plan-X');
    }

    public function test_a_patient_never_sees_another_patients_notes(): void
    {
        $doctor = $this->makeDoctor($this->makeUser('doctor'));
        $patientUser = $this->makeUser('patient');
        $own = $this->makePatient($patientUser);
        $other = $this->makePatient($this->makeUser('patient'));
        $this->note($own, $doctor, 'MINE');
        $this->note($other, $doctor, 'OTHER');

        $this->actingAs($patientUser)->get(route('medical-records'))
            ->assertOk()
            ->assertSee('Tani-MINE')
            ->assertDontSee('Sikayet-OTHER')
            ->assertDontSee('Tani-OTHER')
            ->assertDontSee('Plan-OTHER');
    }

    public function test_the_empty_state_is_shown_when_there_are_no_notes(): void
    {
        $patientUser = $this->makeUser('patient');
        $this->makePatient($patientUser);

        $this->actingAs($patientUser)->get(route('medical-records'))
            ->assertOk()
            ->assertSee(trans('records.no_encounters', [], 'tr'));
    }

    public function test_doctors_and_admins_cannot_open_the_page(): void
    {
        $doctorUser = $this->makeUser('doctor');
        $this->makeDoctor($doctorUser);

        $this->actingAs($doctorUser)->get(route('medical-records'))->assertForbidden();
        $this->actingAs($this->makeUser('admin'))->get(route('medical-records'))->assertForbidden();
    }

    public function test_the_sidebar_count_includes_new_notes_until_the_page_is_opened(): void
    {
        $doctor = $this->makeDoctor($this->makeUser('doctor'));
        $patientUser = $this->makeUser('patient');
        $this->note($this->makePatient($patientUser), $doctor, 'N');

        $this->actingAs($patientUser)->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('medicalRecordsNotificationCount', 1);

        $this->get(route('medical-records'))->assertOk();

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('medicalRecordsNotificationCount', 0);
    }
}
