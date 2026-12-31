<?php

namespace Tests\Feature;

use App\Casts\HealthText;
use App\Models\Encounter;
use App\Models\LabResult;
use App\Models\Measurement;
use App\Models\Patient;
use App\Models\Prescription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\CreatesClinicData;
use Tests\TestCase;

class HealthDataProtectionTest extends TestCase
{
    use CreatesClinicData, RefreshDatabase;

    private Patient $patient;

    protected function setUp(): void
    {
        parent::setUp();
        app()->setLocale('tr');
        $this->patient = $this->makePatient(User::factory()->create(['role' => 'patient', 'name' => 'Ayşe Nur Deneme']));
    }

    private function record(): void
    {
        $doctor = $this->makeDoctor(User::factory()->create(['role' => 'doctor', 'name' => 'Dr. Can Hekim']));
        $visit = $this->makeAppointment($this->patient, $doctor, 'completed');
        $this->patient->update(['chronic_conditions' => 'Penisilin alerjisi', 'gender' => 'female']);
        Encounter::create(['appointment_id' => $visit->id, 'patient_id' => $this->patient->id, 'doctor_id' => $doctor->id, 'chief_complaint' => 'Öksürük', 'diagnosis' => 'Bronşit']);
        Prescription::create(['appointment_id' => $visit->id, 'notes' => 'Bol su'])->items()->create(['medicine_name' => 'Parol', 'dosage' => 'Günde 2']);
        LabResult::create(['patient_id' => $this->patient->id, 'doctor_id' => $doctor->id, 'test_name' => 'TSH', 'result' => '2.1 mIU/L', 'tested_at' => '2026-12-01']);
        Measurement::create(['patient_id' => $this->patient->id, 'type' => 'pressure', 'value' => 128, 'value2' => 82, 'measured_at' => '2026-12-02 08:30']);
    }

    public function test_health_texts_are_stored_encrypted_and_read_as_plain_text(): void
    {
        $this->record();

        foreach ([['patients', 'chronic_conditions', 'Penisilin'], ['encounters', 'diagnosis', 'Bronşit'], ['prescriptions', 'notes', 'Bol su'], ['prescription_items', 'medicine_name', 'Parol'], ['lab_results', 'result', '2.1']] as [$table, $column, $plain]) {
            $stored = (string) DB::table($table)->value($column);
            $this->assertTrue(HealthText::isSealed($stored), "{$table}.{$column}");
            $this->assertStringNotContainsString($plain, $stored);
        }

        $this->assertSame('Penisilin alerjisi', $this->patient->fresh()->chronic_conditions);
        $this->assertSame('Bronşit', Encounter::first()->diagnosis);
    }

    public function test_saving_the_same_text_again_is_not_a_change(): void
    {
        $this->patient->update(['chronic_conditions' => 'Astım']);
        $patient = $this->patient->fresh();

        $patient->fill(['chronic_conditions' => 'Astım']);
        $this->assertFalse($patient->isDirty());
        $patient->fill(['chronic_conditions' => 'Astım ve alerji']);
        $this->assertTrue($patient->isDirty('chronic_conditions'));
    }

    public function test_the_migration_encrypts_old_rows_once_and_can_be_undone(): void
    {
        DB::table('patients')->where('id', $this->patient->id)->update(['chronic_conditions' => 'Eski kayıt']);
        $this->assertSame('Eski kayıt', $this->patient->fresh()->chronic_conditions, 'Sifrelenmemis eski kayit okunabilmeli');

        $migration = require database_path('migrations/2026_12_31_230000_encrypt_health_records.php');
        $stored = fn () => (string) DB::table('patients')->where('id', $this->patient->id)->value('chronic_conditions');

        $migration->up();
        $sealed = $stored();
        $this->assertTrue(HealthText::isSealed($sealed));
        $migration->up();
        $this->assertSame($sealed, $stored());
        $this->assertSame('Eski kayıt', $this->patient->fresh()->chronic_conditions);
        $migration->down();
        $this->assertSame('Eski kayıt', $stored());
    }

    public function test_a_patient_downloads_only_their_own_records_as_fhir(): void
    {
        $this->record();
        $other = $this->makePatient(User::factory()->create(['role' => 'patient', 'name' => 'Baska Hasta']));
        LabResult::create(['patient_id' => $other->id, 'test_name' => 'Gizli Tahlil', 'result' => '9', 'tested_at' => '2026-12-01']);

        $response = $this->actingAs($this->patient->user)->get(route('medical-records.fhir'))->assertOk();
        $this->assertStringContainsString('application/fhir+json', (string) $response->headers->get('content-type'));
        $bundle = $response->json();
        $resources = collect($bundle['entry'])->pluck('resource');

        $this->assertSame(['Bundle', 'collection'], [$bundle['resourceType'], $bundle['type']]);
        $this->assertSame(['Patient' => 1, 'Condition' => 2, 'Practitioner' => 1, 'Encounter' => 1, 'MedicationRequest' => 1, 'Observation' => 2], $resources->countBy('resourceType')->all());
        $this->assertSame(['text' => 'Ayşe Nur Deneme', 'family' => 'Deneme', 'given' => ['Ayşe', 'Nur']], $resources->firstWhere('resourceType', 'Patient')['name'][0]);
        $this->assertSame(82, (int) $resources->firstWhere('id', 'home-1')['component'][1]['valueQuantity']['value']);
        $this->assertStringNotContainsString('Gizli Tahlil', $response->getContent());

        // Bundle icindeki her baglanti yine Bundle icindeki bir kayda gider.
        $known = $resources->map(fn ($r) => $r['resourceType'] . '/' . $r['id']);
        preg_match_all('/"reference": "([^"]+)"/', $response->getContent(), $references);
        $this->assertSame([], array_values(array_diff($references[1], $known->all())));

        foreach (['doctor', 'staff', 'admin'] as $role) {
            $this->actingAs($this->makeUser($role))->get(route('medical-records.fhir'))->assertForbidden();
        }
    }
}
