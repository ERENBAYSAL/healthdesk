<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesClinicData;
use Tests\TestCase;

class ProfileCenteredTest extends TestCase
{
    use CreatesClinicData, RefreshDatabase;

    public function test_the_profile_page_is_centered_for_every_role(): void
    {
        $patient = $this->makeUser('patient');
        $this->makePatient($patient);
        $doctor = $this->makeUser('doctor');
        $this->makeDoctor($doctor);

        foreach ([$patient, $doctor, $this->makeUser('admin')] as $user) {
            $this->withSession(['locale' => 'tr'])->actingAs($user->fresh())->get(route('profile.edit'))->assertOk()
                ->assertSee('max-w-2xl mx-auto space-y-6', false);
        }
    }
}
