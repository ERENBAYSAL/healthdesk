<?php

namespace Tests\Feature;

use App\Models\Doctor;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\Concerns\CreatesClinicData;
use Tests\TestCase;

class AdminAccountTest extends TestCase
{
    use CreatesClinicData, RefreshDatabase;

    private const STRONG = 'Zx7Qm2Kp9Lw';

    private function doctorPayload(array $override = []): array
    {
        return array_merge([
            'name' => 'Dr. Yeni Doktor',
            'email' => 'yeni.doktor@example.com',
            'password' => self::STRONG,
            'specialty' => 'Nöroloji',
        ], $override);
    }

    private function patientPayload(array $override = []): array
    {
        return array_merge([
            'name' => 'Yeni Hasta',
            'email' => 'hasta@example.com',
            'password' => self::STRONG,
            'tc_no' => '12345678901',
            'birth_date' => '1990-05-05',
            'phone' => '5551234567',
        ], $override);
    }

    public function test_admin_creates_a_doctor_with_account_and_profile(): void
    {
        $admin = $this->makeUser('admin');

        $this->actingAs($admin)
            ->post(route('admin.doctors.store'), $this->doctorPayload(['email' => 'Yeni.Doktor@Example.com']))
            ->assertRedirect(route('admin.doctors'));

        $user = User::where('email', 'yeni.doktor@example.com')->firstOrFail();
        $this->assertSame('doctor', $user->role);
        $this->assertTrue(Hash::check(self::STRONG, $user->password));
        $this->assertSame('Nöroloji', $user->doctor->specialty);
    }

    public function test_doctor_creation_rejects_weak_passwords_and_unknown_specialties(): void
    {
        $admin = $this->makeUser('admin');
        $this->actingAs($admin);

        $this->post(route('admin.doctors.store'), $this->doctorPayload(['password' => '123456']))->assertSessionHasErrors('password');
        $this->post(route('admin.doctors.store'), $this->doctorPayload(['password' => 'password1']))->assertSessionHasErrors('password');
        $this->post(route('admin.doctors.store'), $this->doctorPayload(['specialty' => 'Hacker']))->assertSessionHasErrors('specialty');

        $this->assertSame(1, User::count());
        $this->assertSame(0, Doctor::count());
    }

    public function test_doctor_creation_is_atomic(): void
    {
        $admin = $this->makeUser('admin');
        Doctor::creating(function () {
            throw new \RuntimeException('boom');
        });

        $this->actingAs($admin)
            ->post(route('admin.doctors.store'), $this->doctorPayload(['email' => 'atomik@example.com']))
            ->assertStatus(500);

        $this->assertSame(0, User::where('email', 'atomik@example.com')->count());
    }

    public function test_admin_creates_a_patient_with_account_and_profile(): void
    {
        $admin = $this->makeUser('admin');

        $this->actingAs($admin)
            ->post(route('admin.patients.store'), $this->patientPayload())
            ->assertRedirect(route('admin.patients'));

        $user = User::where('email', 'hasta@example.com')->firstOrFail();
        $this->assertSame('patient', $user->role);
        $this->assertSame('12345678901', $user->patient->tc_no);
    }

    public function test_patient_creation_validates_inputs(): void
    {
        $admin = $this->makeUser('admin');
        $this->actingAs($admin);

        $bad = [
            ['tc_no' => 'abcdefghijk'],
            ['tc_no' => '1234567890'],
            ['birth_date' => now()->addDay()->toDateString()],
            ['password' => '12345678'],
            ['email' => 'not-an-email'],
        ];

        foreach ($bad as $override) {
            $this->post(route('admin.patients.store'), $this->patientPayload($override))
                ->assertSessionHasErrors(array_key_first($override));
        }

        $this->assertSame(0, Patient::count());
        $this->assertSame(1, User::count());
    }

    public function test_admin_can_reset_a_password_only_with_a_strong_one(): void
    {
        $admin = $this->makeUser('admin');
        $doctorUser = $this->makeUser('doctor');
        $doctor = $this->makeDoctor($doctorUser);
        $url = route('admin.doctors.update', $doctor);
        $base = ['name' => 'Dr. Guncel', 'email' => $doctorUser->email, 'specialty' => 'Kardiyoloji'];

        $this->actingAs($admin)->patch($url, $base + ['new_password' => 'abc'])->assertSessionHasErrors('new_password');
        $this->assertTrue(Hash::check('password', $doctorUser->fresh()->password));

        $this->patch($url, $base + ['new_password' => self::STRONG])->assertRedirect(route('admin.doctors'));
        $this->assertTrue(Hash::check(self::STRONG, $doctorUser->fresh()->password));
        $this->assertSame('Dr. Guncel', $doctorUser->fresh()->name);

        $this->patch($url, $base + ['new_password' => ''])->assertRedirect(route('admin.doctors'));
        $this->assertTrue(Hash::check(self::STRONG, $doctorUser->fresh()->password));
    }

    public function test_update_rejects_unknown_specialty_and_changes_nothing(): void
    {
        $admin = $this->makeUser('admin');
        $doctorUser = $this->makeUser('doctor');
        $doctor = $this->makeDoctor($doctorUser);
        $originalName = $doctorUser->name;

        $this->actingAs($admin)
            ->patch(route('admin.doctors.update', $doctor), ['name' => 'Degisti Doktor', 'email' => $doctorUser->email, 'specialty' => 'Hacker'])
            ->assertSessionHasErrors('specialty');

        $this->assertSame('Kardiyoloji', $doctor->fresh()->specialty);
        $this->assertSame($originalName, $doctorUser->fresh()->name);
    }

    public function test_doctor_form_modal_offers_specialties_and_preselects_the_current_one(): void
    {
        $admin = $this->makeUser('admin');
        $this->makeDoctor(User::factory()->create(['role' => 'doctor']), 'Nöroloji');

        $this->actingAs($admin)->get(route('admin.doctors'))
            ->assertOk()
            ->assertSee('<select class="hd-input" name="specialty" required>', false)
            ->assertSee('value="Nöroloji" selected', false);
    }
}
