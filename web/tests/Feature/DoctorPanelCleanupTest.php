<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesClinicData;
use Tests\TestCase;

class DoctorPanelCleanupTest extends TestCase
{
    use CreatesClinicData, RefreshDatabase;

    public function test_a_completed_appointment_without_a_prescription_shows_no_missing_actions_box(): void
    {
        $doctorUser = $this->makeUser('doctor');
        $doctor = $this->makeDoctor($doctorUser);
        $this->makeAppointment($this->makePatient($this->makeUser('patient')), $doctor, 'completed');

        $this->withSession(['locale' => 'tr'])->actingAs($doctorUser)->get(route('dashboard'))->assertOk()
            ->assertDontSee('Eksik İşlemler')
            ->assertDontSee('incomplete_tasks_title');
    }

    public function test_the_missing_actions_text_is_gone_from_every_language(): void
    {
        foreach (['tr', 'en', 'de', 'fr', 'ru', 'ar', 'es', 'it', 'zh', 'ja'] as $locale) {
            $texts = require lang_path($locale . '/dashboard.php');

            $this->assertArrayNotHasKey('incomplete_tasks_title', $texts, $locale);
        }
    }
}
