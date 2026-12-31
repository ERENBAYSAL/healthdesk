<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesClinicData;
use Tests\TestCase;

class MobileFixesTest extends TestCase
{
    use CreatesClinicData, RefreshDatabase;

    public function test_the_assistant_panel_never_gets_wider_than_the_screen(): void
    {
        $user = $this->makeUser('patient');
        $this->makePatient($user);

        $this->withSession(['locale' => 'tr'])->actingAs($user)->get(route('dashboard'))->assertOk()
            ->assertSee('width: 340px; max-width: calc(100vw - 2rem)', false);
    }

    public function test_the_patient_identity_row_stacks_on_phones(): void
    {
        $docUser = $this->makeUser('doctor');
        $doctor = $this->makeDoctor($docUser);
        $patient = $this->makePatient($this->makeUser('patient'));
        $this->makeAppointment($patient, $doctor, 'confirmed');

        $this->withSession(['locale' => 'tr'])->actingAs($docUser)->get(route('doctor.patient-history', $patient))->assertOk()
            ->assertSee('grid grid-cols-1 sm:grid-cols-3 gap-4 text-sm', false);
    }
}
