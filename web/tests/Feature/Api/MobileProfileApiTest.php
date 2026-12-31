<?php

namespace Tests\Feature\Api;

use App\Models\Patient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreatesClinicData;
use Tests\TestCase;

class MobileProfileApiTest extends TestCase
{
    use CreatesClinicData, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withHeader('Accept-Language', 'tr');
    }

    private function payload(array $override = []): array
    {
        return array_merge([
            'tc_no' => '12345678901',
            'birth_date' => '1990-05-20',
            'phone' => '5551112233',
            'address' => 'Istanbul',
            'gender' => 'female',
            'blood_type' => 'A+',
            'chronic_conditions' => 'Astim',
            'past_surgeries' => 'Yok',
            'family_history' => 'Yok',
            'current_medications' => 'Ventolin',
            'height_cm' => 168,
            'weight_kg' => 61,
            'emergency_contact_name' => 'Ayse',
            'emergency_contact_phone' => '5559998877',
            'reminder_preference' => 'email',
            'organ_donor' => true,
        ], $override);
    }

    public function test_the_full_profile_is_saved_and_read_back(): void
    {
        $user = $this->makeUser('patient');
        Sanctum::actingAs($user);

        $this->postJson('/api/patient/profile', $this->payload())->assertStatus(201);

        $patient = Patient::where('user_id', $user->id)->firstOrFail();
        $this->assertSame('female', $patient->gender);
        $this->assertSame('A+', $patient->blood_type);
        $this->assertSame('Astim', $patient->chronic_conditions);
        $this->assertSame(168, (int) $patient->height_cm);
        $this->assertSame(61, (int) $patient->weight_kg);
        $this->assertSame('Ayse', $patient->emergency_contact_name);
        $this->assertSame('email', $patient->reminder_preference);
        $this->assertTrue($patient->organ_donor);

        $this->getJson('/api/patient/profile')->assertOk()
            ->assertJsonPath('blood_type', 'A+')
            ->assertJsonPath('height_cm', 168)
            ->assertJsonPath('organ_donor', true);
    }

    public function test_saving_again_updates_the_same_record_and_keeps_fields_that_were_not_sent(): void
    {
        $user = $this->makeUser('patient');
        Sanctum::actingAs($user);

        $this->postJson('/api/patient/profile', $this->payload())->assertStatus(201);
        $this->postJson('/api/patient/profile', ['tc_no' => '12345678901', 'birth_date' => '1990-05-20', 'phone' => '5550000000', 'height_cm' => 170])->assertStatus(201);

        $this->assertSame(1, Patient::count());

        $patient = Patient::firstOrFail();
        $this->assertSame('5550000000', $patient->phone);
        $this->assertSame(170, (int) $patient->height_cm);
        $this->assertSame('A+', $patient->blood_type);
        $this->assertSame('Astim', $patient->chronic_conditions);
        $this->assertTrue($patient->organ_donor);
    }

    public function test_invalid_values_are_rejected(): void
    {
        Sanctum::actingAs($this->makeUser('patient'));

        $this->postJson('/api/patient/profile', $this->payload(['gender' => 'x', 'height_cm' => 400, 'weight_kg' => -1, 'reminder_preference' => 'push']))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['gender', 'height_cm', 'weight_kg', 'reminder_preference']);

        $this->postJson('/api/patient/profile', $this->payload(['tc_no' => '123']))->assertStatus(422)->assertJsonValidationErrors('tc_no');
        $this->postJson('/api/patient/profile', $this->payload(['birth_date' => now()->addDay()->toDateString()]))->assertStatus(422)->assertJsonValidationErrors('birth_date');

        $this->assertSame(0, Patient::count());
    }

    public function test_the_sgk_flag_cannot_be_set_by_the_patient(): void
    {
        Sanctum::actingAs($this->makeUser('patient'));

        $this->postJson('/api/patient/profile', $this->payload(['has_sgk' => true]))->assertStatus(201);

        $this->assertFalse((bool) Patient::firstOrFail()->has_sgk);
    }

    public function test_the_national_id_must_stay_unique(): void
    {
        $this->makePatient($this->makeUser('patient'))->forceFill(['tc_no' => '12345678901'])->save();

        Sanctum::actingAs($this->makeUser('patient'));

        $this->postJson('/api/patient/profile', $this->payload())->assertStatus(422)->assertJsonValidationErrors('tc_no');
    }

    public function test_organ_donor_can_be_switched_off(): void
    {
        Sanctum::actingAs($this->makeUser('patient'));

        $this->postJson('/api/patient/profile', $this->payload(['organ_donor' => true]))->assertStatus(201);
        $this->postJson('/api/patient/profile', $this->payload(['organ_donor' => false]))->assertStatus(201);

        $this->assertFalse(Patient::firstOrFail()->organ_donor);
    }

    public function test_only_patients_can_save_a_patient_profile(): void
    {
        Sanctum::actingAs($this->makeUser('doctor'));
        $this->postJson('/api/patient/profile', $this->payload())->assertStatus(403);

        Sanctum::actingAs($this->makeUser('admin'));
        $this->postJson('/api/patient/profile', $this->payload())->assertStatus(403);

        $this->assertSame(0, Patient::count());
    }
}
