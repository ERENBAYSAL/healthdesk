<?php

namespace Tests\Feature;

use App\Models\TriageResult;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesClinicData;
use Tests\TestCase;

class TriageCategoryDisplayTest extends TestCase
{
    use CreatesClinicData, RefreshDatabase;

    public function test_the_category_name_follows_the_display_language_not_the_stored_one(): void
    {
        $result = new TriageResult(['category_key' => 'chest', 'category_label' => 'Problemas oculares']);

        app()->setLocale('tr');
        $this->assertSame(trans('triage.categories.chest.label', [], 'tr'), $result->category_name);

        app()->setLocale('en');
        $this->assertSame(trans('triage.categories.chest.label', [], 'en'), $result->category_name);
        $this->assertNotSame('Problemas oculares', $result->category_name);
    }

    public function test_an_unknown_key_falls_back_to_the_stored_label(): void
    {
        $result = new TriageResult(['category_key' => 'removed_category', 'category_label' => 'Eski etiket']);

        $this->assertSame('Eski etiket', $result->category_name);
    }

    public function test_the_doctors_patient_history_shows_the_translated_category(): void
    {
        $docUser = $this->makeUser('doctor');
        $doctor = $this->makeDoctor($docUser);
        $patient = $this->makePatient($this->makeUser('patient'));
        $this->makeAppointment($patient, $doctor, 'confirmed');

        TriageResult::create([
            'patient_id' => $patient->id,
            'category_key' => 'chest',
            'category_label' => 'Problemas oculares',
            'specialty' => 'Kardiyoloji',
            'urgency_level' => 'moderate',
            'duration' => 'new',
            'severity' => 'moderate',
            'answers' => ['q1' => 'yes'],
        ]);

        $tr = trans('triage.categories.chest.label', [], 'tr');
        $en = trans('triage.categories.chest.label', [], 'en');
        $this->assertNotSame($tr, $en);

        $this->withSession(['locale' => 'tr'])->actingAs($docUser)->get(route('doctor.patient-history', $patient))
            ->assertOk()
            ->assertSee($tr)
            ->assertDontSee('Problemas oculares');

        $this->withSession(['locale' => 'en'])->actingAs($docUser->fresh())->get(route('doctor.patient-history', $patient))
            ->assertOk()
            ->assertSee($en)
            ->assertDontSee($tr);
    }
}
