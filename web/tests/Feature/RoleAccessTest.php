<?php

namespace Tests\Feature;

use App\Models\Doctor;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class RoleAccessTest extends TestCase
{
    use RefreshDatabase;

    private int $seq = 0;

    private const PATIENT_PAGES = ['patient.visits', 'appointments.book', 'medical-records', 'triage.create',
        'patient.profile.show', 'patient.profile.create', 'patient.profile.edit'];

    private const DOCTOR_PAGES = ['doctor.calendar', 'doctor.records', 'doctor.profile.show',
        'doctor.profile.create', 'doctor.profile.edit'];

    private function user(string $role): User
    {
        return User::factory()->create(['role' => $role]);
    }

    private function patientFor(User $user): Patient
    {
        $this->seq++;
        $data = [
            'user_id' => $user->id,
            'tc_no' => (string) (20000000000 + $this->seq),
            'birth_date' => '1990-01-01',
            'phone' => '5550000000',
            'organ_donor' => false,
            'has_sgk' => false,
        ];
        $col = collect(Schema::getColumns('patients'))->firstWhere('name', 'reminder_preference');
        if ($col && ! $col['nullable'] && ($col['default'] ?? null) === null) {
            $data['reminder_preference'] = 'email';
        }

        return Patient::create($data);
    }

    private function doctorFor(User $user, string $specialty = 'Kardiyoloji'): Doctor
    {
        return Doctor::create(['user_id' => $user->id, 'specialty' => $specialty]);
    }

    public function test_doctors_and_admins_cannot_open_patient_pages(): void
    {
        foreach (['doctor', 'admin'] as $role) {
            $this->actingAs($this->user($role));
            foreach (self::PATIENT_PAGES as $name) {
                $this->get(route($name))->assertForbidden();
            }
        }
    }

    public function test_patients_and_admins_cannot_open_doctor_pages(): void
    {
        foreach (['patient', 'admin'] as $role) {
            $this->actingAs($this->user($role));
            foreach (self::DOCTOR_PAGES as $name) {
                $this->get(route($name))->assertForbidden();
            }
        }
    }

    public function test_guests_are_sent_to_the_login_page(): void
    {
        foreach (array_merge(self::PATIENT_PAGES, self::DOCTOR_PAGES) as $name) {
            $this->get(route($name))->assertRedirect(route('login'));
        }
    }

    public function test_wrong_role_cannot_write(): void
    {
        $this->actingAs($this->user('patient'));
        $this->post(route('doctor.profile.store'), ['specialty' => 'Kardiyoloji'])->assertForbidden();
        $this->assertSame(0, Doctor::count());

        $this->actingAs($this->user('doctor'));
        $this->post(route('patient.profile.store'), ['tc_no' => '12345678901', 'birth_date' => '1990-01-01', 'phone' => '5550000000'])->assertForbidden();
        $this->assertSame(0, Patient::count());
    }

    public function test_each_role_can_open_its_own_pages(): void
    {
        $patientUser = $this->user('patient');
        $this->patientFor($patientUser);
        $this->actingAs($patientUser);
        foreach (['patient.visits', 'appointments.book', 'medical-records', 'triage.create'] as $name) {
            $this->get(route($name))->assertSuccessful();
        }

        $doctorUser = $this->user('doctor');
        $this->doctorFor($doctorUser);
        $this->actingAs($doctorUser);
        foreach (['doctor.calendar', 'doctor.profile.show'] as $name) {
            $this->get(route($name))->assertSuccessful();
        }
    }

    public function test_doctor_profile_creation_validates_specialty_and_never_duplicates(): void
    {
        $user = $this->user('doctor');
        $this->actingAs($user);

        $this->post(route('doctor.profile.store'), ['specialty' => 'Hacker'])->assertSessionHasErrors('specialty');
        $this->assertSame(0, Doctor::count());

        $this->post(route('doctor.profile.store'), ['specialty' => 'Kardiyoloji'])->assertRedirect(route('dashboard'));
        $this->assertSame(1, Doctor::count());

        $this->post(route('doctor.profile.store'), ['specialty' => 'Nöroloji'])->assertRedirect(route('dashboard'));
        $this->assertSame(1, Doctor::count());
        $this->assertSame('Nöroloji', Doctor::firstOrFail()->specialty);
    }

    public function test_doctor_profile_update_validates_specialty(): void
    {
        $user = $this->user('doctor');
        $doctor = $this->doctorFor($user);
        $this->actingAs($user);

        $this->patch(route('doctor.profile.update'), ['specialty' => 'Hacker'])->assertSessionHasErrors('specialty');
        $this->assertSame('Kardiyoloji', $doctor->fresh()->specialty);

        $this->patch(route('doctor.profile.update'), ['specialty' => 'Dahiliye'])->assertRedirect(route('doctor.profile.show'));
        $this->assertSame('Dahiliye', $doctor->fresh()->specialty);
    }
}
