<?php

namespace Tests\Feature;

use App\Models\TriageResult;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\Concerns\CreatesClinicData;
use Tests\TestCase;

class TriageAlertLanguageTest extends TestCase
{
    use CreatesClinicData, RefreshDatabase;

    public function test_the_category_follows_the_viewers_language_not_the_one_stored_with_the_result(): void
    {
        Mail::fake();
        $patientUser = User::factory()->create(['role' => 'patient', 'name' => 'Hasta Dil']);
        $patient = $this->makePatient($patientUser);
        $admin = $this->makeUser('admin');

        TriageResult::create([
            'patient_id' => $patient->id,
            'category_key' => 'chest',
            'category_label' => 'Problemas oculares',
            'specialty' => 'Kardiyoloji',
            'urgency_level' => 'critical',
            'duration' => 'new',
            'severity' => 'severe',
            'answers' => ['q1' => 'yes'],
        ]);

        $tr = trans('triage.categories.chest.label', [], 'tr');
        $en = trans('triage.categories.chest.label', [], 'en');
        $this->assertNotSame($tr, $en, 'Test icin iki dilde farkli etiket gerekir');

        $this->withSession(['locale' => 'tr'])->actingAs($admin)->get(route('notifications.index'))
            ->assertOk()
            ->assertSee($tr)
            ->assertDontSee('Problemas oculares');

        $this->withSession(['locale' => 'en'])->actingAs($admin->fresh())->get(route('notifications.index'))
            ->assertOk()
            ->assertSee($en)
            ->assertDontSee($tr);
    }
}
