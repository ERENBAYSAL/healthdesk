<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Invoice;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\Concerns\CreatesClinicData;
use Tests\TestCase;

class AccountDeletionTest extends TestCase
{
    use CreatesClinicData, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        app()->setLocale('tr');
    }

    private function deleteAccount(User $user, string $password = 'password')
    {
        return $this->actingAs($user)->from(route('profile.edit'))
            ->delete(route('profile.destroy'), ['password' => $password]);
    }

    private function blocked(int $count): string
    {
        return trans('flash.delete_blocked_upcoming', ['count' => $count], 'tr');
    }

    public function test_a_patient_with_upcoming_active_appointments_cannot_delete_the_account(): void
    {
        $doctor = $this->makeDoctor($this->makeUser('doctor'));
        $patientUser = $this->makeUser('patient');
        $patient = $this->makePatient($patientUser);
        $this->makeAppointment($patient, $doctor, 'confirmed');
        $this->makeAppointment($patient, $doctor, 'pending');

        $this->deleteAccount($patientUser)
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHasErrors(['password' => $this->blocked(2)], null, 'userDeletion');

        $this->assertNotNull(User::find($patientUser->id));
        $this->assertNotNull(Patient::find($patient->id));
    }

    public function test_the_refusal_is_visible_on_the_profile_page(): void
    {
        $doctor = $this->makeDoctor($this->makeUser('doctor'));
        $patientUser = $this->makeUser('patient');
        $this->makeAppointment($this->makePatient($patientUser), $doctor, 'confirmed');

        $this->actingAs($patientUser)->from(route('profile.edit'))->followingRedirects()
            ->delete(route('profile.destroy'), ['password' => 'password'])
            ->assertOk()
            ->assertSee($this->blocked(1));
    }

    public function test_without_upcoming_appointments_the_account_and_the_patient_record_are_soft_deleted(): void
    {
        $doctor = $this->makeDoctor($this->makeUser('doctor'));
        $patientUser = $this->makeUser('patient');
        $patient = $this->makePatient($patientUser);
        Appointment::create(['patient_id' => $patient->id, 'doctor_id' => $doctor->id, 'scheduled_at' => now()->subDay(), 'status' => 'confirmed']);
        $this->makeAppointment($patient, $doctor, 'cancelled');

        $this->deleteAccount($patientUser)->assertRedirect('/');

        $this->assertSoftDeleted($patientUser);
        $this->assertSoftDeleted($patient);
    }

    public function test_a_wrong_password_deletes_nothing(): void
    {
        $patientUser = $this->makeUser('patient');
        $patient = $this->makePatient($patientUser);

        $this->deleteAccount($patientUser, 'yanlis-parola')->assertSessionHasErrors('password', null, 'userDeletion');

        $this->assertNotNull(User::find($patientUser->id));
        $this->assertNotNull(Patient::find($patient->id));
    }

    public function test_doctors_and_admins_cannot_delete_their_own_account(): void
    {
        $doctorUser = $this->makeUser('doctor');
        $this->makeDoctor($doctorUser);
        $adminUser = $this->makeUser('admin');

        $this->deleteAccount($doctorUser)->assertForbidden();
        $this->deleteAccount($adminUser)->assertForbidden();

        $this->assertNotNull(User::find($doctorUser->id));
        $this->assertNotNull(User::find($adminUser->id));
    }

    public function test_pages_keep_working_after_a_patient_with_history_deletes_the_account(): void
    {
        $docUser = $this->makeUser('doctor');
        $doctor = $this->makeDoctor($docUser);
        $patientUser = $this->makeUser('patient');
        $patient = $this->makePatient($patientUser);

        $appointment = Appointment::create(['patient_id' => $patient->id, 'doctor_id' => $doctor->id, 'scheduled_at' => now()->subDays(3), 'status' => 'completed']);
        Invoice::create(['appointment_id' => $appointment->id, 'amount' => 100, 'sgk_covered_amount' => 0, 'patient_payable_amount' => 100, 'status' => 'paid', 'card_last_four' => '4242', 'paid_at' => now()]);

        $this->deleteAccount($patientUser)->assertRedirect('/');

        $admin = $this->makeUser('admin');
        $pages = [
            'doktor paneli' => [$docUser, 'dashboard'],
            'yonetici randevular' => [$admin, 'admin.appointments'],
            'yonetici hastalar' => [$admin, 'admin.patients'],
            'yonetici cop kutusu' => [$admin, 'admin.trash'],
            'yonetici odemeler' => [$admin, 'admin.payments'],
        ];

        foreach ($pages as $label => [$user, $route]) {
            $status = $this->actingAs($user->fresh())->get(route($route))->getStatusCode();
            $this->assertSame(200, $status, "{$label} silinmis hasta verisiyle {$status} dondurdu");
        }
    }

    public function test_the_unused_admin_form_pages_are_gone_and_the_used_routes_remain(): void
    {
        foreach (['admin.doctors.create', 'admin.patients.create', 'admin.doctors.edit', 'admin.patients.edit'] as $name) {
            $this->assertFalse(Route::has($name), "{$name} rotasi hala duruyor");
        }

        foreach (['admin.doctors.store', 'admin.patients.store', 'admin.doctors.update', 'admin.patients.update', 'admin.appointments.edit'] as $name) {
            $this->assertTrue(Route::has($name), "{$name} rotasi silinmemeliydi");
        }

        foreach (['create-doctor', 'create-patient', 'edit-doctor', 'edit-patient'] as $view) {
            $this->assertFileDoesNotExist(resource_path("views/admin/{$view}.blade.php"));
        }
    }
}
