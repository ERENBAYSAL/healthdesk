<?php

namespace Tests\Feature\Api;

use App\Models\Patient;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\PersonalAccessToken;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreatesClinicData;
use Tests\TestCase;

class AccountDeletionApiTest extends TestCase
{
    use CreatesClinicData, RefreshDatabase;

    private const PASSWORD = 'Zx7Qm2Kp9Lw';

    protected function setUp(): void
    {
        parent::setUp();
        $this->withHeader('Accept-Language', 'tr');
    }

    /** @return array{0: User, 1: Patient} */
    private function patientWithPassword(): array
    {
        $user = User::factory()->create(['role' => 'patient', 'password' => self::PASSWORD]);

        return [$user, $this->makePatient($user)];
    }

    public function test_a_patient_can_delete_the_account(): void
    {
        [$user, $patient] = $this->patientWithPassword();
        $token = $user->createToken('t')->plainTextToken;

        $this->withToken($token)
            ->deleteJson('/api/account', ['password' => self::PASSWORD])
            ->assertOk()
            ->assertJson(['deleted' => true]);

        $this->assertSoftDeleted('users', ['id' => $user->id]);
        $this->assertSoftDeleted('patients', ['id' => $patient->id]);
        $this->assertSame(0, PersonalAccessToken::where('tokenable_id', $user->id)->count());
    }

    public function test_a_wrong_password_is_rejected_and_nothing_is_deleted(): void
    {
        [$user] = $this->patientWithPassword();
        Sanctum::actingAs($user);

        $this->deleteJson('/api/account', ['password' => 'Yanlis123x'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('password');

        $this->assertNotSoftDeleted('users', ['id' => $user->id]);
    }

    public function test_the_password_is_required(): void
    {
        [$user] = $this->patientWithPassword();
        Sanctum::actingAs($user);

        $this->deleteJson('/api/account')->assertStatus(422)->assertJsonValidationErrors('password');

        $this->assertNotSoftDeleted('users', ['id' => $user->id]);
    }

    public function test_upcoming_appointments_block_the_deletion(): void
    {
        [$user, $patient] = $this->patientWithPassword();
        $doctor = $this->makeDoctor($this->makeUser('doctor'));
        $this->makeAppointment($patient, $doctor, 'confirmed');
        Sanctum::actingAs($user);

        $this->deleteJson('/api/account', ['password' => self::PASSWORD])
            ->assertStatus(422)
            ->assertJsonStructure(['message']);

        $this->assertNotSoftDeleted('users', ['id' => $user->id]);
        $this->assertNotSoftDeleted('patients', ['id' => $patient->id]);
    }

    public function test_cancelled_appointments_do_not_block_the_deletion(): void
    {
        [$user, $patient] = $this->patientWithPassword();
        $doctor = $this->makeDoctor($this->makeUser('doctor'));
        $this->makeAppointment($patient, $doctor, 'cancelled');
        Sanctum::actingAs($user);

        $this->deleteJson('/api/account', ['password' => self::PASSWORD])->assertOk();

        $this->assertSoftDeleted('users', ['id' => $user->id]);
    }

    public function test_doctors_and_admins_cannot_delete_through_the_api(): void
    {
        $doctor = User::factory()->create(['role' => 'doctor', 'password' => self::PASSWORD]);
        Sanctum::actingAs($doctor);
        $this->deleteJson('/api/account', ['password' => self::PASSWORD])->assertStatus(403);

        $admin = User::factory()->create(['role' => 'admin', 'password' => self::PASSWORD]);
        Sanctum::actingAs($admin);
        $this->deleteJson('/api/account', ['password' => self::PASSWORD])->assertStatus(403);

        $this->assertNotSoftDeleted('users', ['id' => $doctor->id]);
        $this->assertNotSoftDeleted('users', ['id' => $admin->id]);
    }

    public function test_guests_cannot_delete(): void
    {
        $this->deleteJson('/api/account', ['password' => self::PASSWORD])->assertStatus(401);
    }
}
