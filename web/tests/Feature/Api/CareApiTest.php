<?php

namespace Tests\Feature\Api;

use App\Http\Middleware\ApiActiveProfile;
use App\Models\Measurement;
use App\Models\Patient;
use App\Models\TriageResult;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreatesClinicData;
use Tests\TestCase;

class CareApiTest extends TestCase
{
    use CreatesClinicData, RefreshDatabase;

    private User $user;

    private Patient $patient;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2027-03-09 11:00');
        $this->user = $this->makeUser('patient');
        $this->patient = $this->makePatient($this->user);
        Sanctum::actingAs($this->user);
        $this->withHeader('Accept-Language', 'tr');
    }

    private function addChild(string $birth = '2020-05-01'): int
    {
        return $this->postJson('/api/family', ['name' => 'Elif Kaya', 'tc_no' => '12345678901', 'birth_date' => $birth, 'guardian_confirm' => true])
            ->assertCreated()->json('0.id');
    }

    public function test_measurements_are_added_listed_and_deleted(): void
    {
        $id = $this->postJson('/api/tracking', ['type' => 'pressure', 'value' => 185, 'value2' => 95, 'measured_at' => '2027-03-09T10:30:00+03:00'])
            ->assertCreated()->assertJsonPath('label', '185/95 mmHg')
            ->assertJsonPath('warning', fn ($text) => str_contains($text, '112'))->json('id');

        $this->postJson('/api/tracking', ['type' => 'pressure', 'value' => 120, 'measured_at' => '2027-03-09T10:30:00+03:00'])
            ->assertUnprocessable()->assertJsonValidationErrors('value2');
        $this->getJson('/api/tracking')->assertOk()->assertJsonCount(1, 'measurements')->assertJsonPath('pressure_reference', '< 140/90 mmHg');

        $other = Measurement::create(['patient_id' => $this->makePatient($this->makeUser('patient'))->id, 'type' => 'weight', 'value' => 70, 'measured_at' => now()]);
        $this->deleteJson("/api/tracking/{$other->id}")->assertForbidden();
        $this->deleteJson("/api/tracking/{$id}")->assertOk();
        $this->assertSame(1, Measurement::count());
    }

    public function test_a_medicine_is_added_taken_changed_and_finished(): void
    {
        $body = ['name' => 'Amlodipin 5 mg', 'dosage' => 'Sabah', 'times' => ['21:00', '09:00'], 'starts_on' => '2027-03-09'];
        $plan = $this->postJson('/api/medications', $body)->assertCreated()
            ->assertJsonPath('plans.0.times', ['09:00', '21:00'])->assertJsonPath('today.0.taken', false)->json('plans.0.id');

        $this->patchJson("/api/medications/{$plan}/take", ['time' => '09:00', 'taken' => true])->assertOk()->assertJsonPath('today.0.taken', true)->assertJsonPath('week.6.taken', 1);
        $this->patchJson("/api/medications/{$plan}/take", ['time' => '10:00', 'taken' => true])->assertUnprocessable();
        $this->patchJson("/api/medications/{$plan}", ['times' => ['08:00']] + $body)->assertOk()->assertJsonPath('plans.0.times', ['08:00']);

        $stranger = $this->makeUser('patient');
        $this->makePatient($stranger);
        Sanctum::actingAs($stranger);
        $this->patchJson("/api/medications/{$plan}/finish")->assertForbidden();

        Sanctum::actingAs($this->user);
        $this->patchJson("/api/medications/{$plan}/finish")->assertOk()->assertJsonCount(0, 'plans');
    }

    public function test_a_guardian_acts_for_their_own_child_only(): void
    {
        $child = $this->addChild();
        $doctor = $this->makeDoctor($this->makeUser('doctor'));
        $as = fn (int $id) => $this->withHeader(ApiActiveProfile::HEADER, (string) $id);

        $as($child)->postJson('/api/appointments', ['doctor_id' => $doctor->id, 'scheduled_at' => '2027-03-10T10:00:00+03:00'])->assertCreated()->assertJsonPath('patient_id', $child);
        $as($child)->getJson('/api/appointments')->assertOk()->assertJsonCount(1);
        $as($child)->getJson('/api/patient/profile')->assertOk()->assertJsonPath('name', 'Elif Kaya')->assertJsonPath('is_minor', true);
        $as($child)->getJson('/api/tracking')->assertOk()->assertJsonPath('pressure_reference', null);
        $as($this->patient->id)->getJson('/api/appointments')->assertOk()->assertJsonCount(0);
        $as($child)->deleteJson("/api/family/{$child}")->assertUnprocessable();

        $stranger = $this->makePatient($this->makeUser('patient'));
        $as($stranger->id)->getJson('/api/medical-records')->assertForbidden();

        // 18 yasini doldurunca velisi adina islem yapamaz.
        $this->travelTo('2039-01-01 10:00');
        $as($child)->getJson('/api/appointments')->assertForbidden();
    }

    public function test_a_child_without_visits_can_be_removed_and_adults_cannot_be_added(): void
    {
        $child = $this->addChild();
        $this->postJson('/api/family', ['name' => 'Yetiskin', 'tc_no' => '12345678902', 'birth_date' => '2000-01-01', 'guardian_confirm' => true])->assertUnprocessable()->assertJsonValidationErrors('birth_date');
        $this->deleteJson("/api/family/{$child}")->assertOk()->assertJsonCount(0);
    }

    public function test_sharing_is_changed_for_one_doctor_and_for_new_ones(): void
    {
        $doctor = $this->makeDoctor($this->makeUser('doctor'));
        $this->patchJson("/api/sharing/{$doctor->id}", ['allowed' => false])->assertNotFound();
        $this->makeAppointment($this->patient, $doctor);

        $this->getJson('/api/sharing')->assertOk()->assertJsonPath('doctors.0.allowed', true);
        $this->patchJson("/api/sharing/{$doctor->id}", ['allowed' => false])->assertOk()->assertJsonPath('doctors.0.allowed', false);
        $this->patchJson('/api/sharing', ['allowed' => false])->assertOk()->assertJsonPath('share_by_default', false);
    }

    public function test_the_quick_assessment_gives_the_same_answer_as_the_web(): void
    {
        $this->getJson('/api/triage')->assertOk()->assertJsonCount(9)->assertJsonPath('0.key', 'chest')->assertJsonCount(6, '0.questions');
        $this->postJson('/api/triage', ['category' => 'chest', 'answers' => ['radiates' => 'yes', 'cough' => 'no'], 'duration' => 'week_plus', 'severity' => 'mild'])
            ->assertCreated()->assertJsonPath('urgency', 'critical')->assertJsonPath('specialty', 'Kardiyoloji')->assertJsonCount(4, 'steps');
        $this->postJson('/api/triage', ['category' => 'yok', 'answers' => ['x' => 'yes'], 'duration' => 'new', 'severity' => 'mild'])->assertUnprocessable();
        $this->assertSame($this->patient->id, TriageResult::sole()->patient_id);
    }

    public function test_attendance_is_confirmed_only_for_tomorrows_own_visit(): void
    {
        $doctor = $this->makeDoctor($this->makeUser('doctor'));
        $visit = $this->makeAppointment($this->patient, $doctor);
        $visit->update(['scheduled_at' => '2027-03-10 10:00', 'status' => 'confirmed']);
        $this->getJson('/api/appointments')->assertOk()->assertJsonPath('0.attendance_open', true);
        $this->postJson("/api/appointments/{$visit->id}/attendance")->assertOk();
        $this->assertNotNull($visit->fresh()->attendance_confirmed_at);

        $visit->update(['scheduled_at' => '2027-03-20 10:00']);
        $this->postJson("/api/appointments/{$visit->id}/attendance")->assertUnprocessable();
    }

    public function test_only_patients_can_use_these_endpoints(): void
    {
        Sanctum::actingAs($this->makeUser('doctor'));

        foreach (['tracking', 'medications', 'family', 'sharing', 'triage'] as $path) {
            $this->getJson("/api/{$path}")->assertForbidden();
        }
    }
}
