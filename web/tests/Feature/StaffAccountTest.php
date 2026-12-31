<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\Concerns\CreatesClinicData;
use Tests\TestCase;

class StaffAccountTest extends TestCase
{
    use CreatesClinicData, RefreshDatabase;

    private const PASSWORD = 'Zx7Qm2Kp9Lw';

    private const LOCALES = ['tr', 'en', 'de', 'fr', 'ru', 'ar', 'es', 'it', 'zh', 'ja'];

    protected function setUp(): void
    {
        parent::setUp();
        app()->setLocale('tr');
    }

    public function test_an_admin_creates_a_staff_account(): void
    {
        $this->actingAs($this->makeUser('admin'))
            ->post(route('admin.staff.store'), ['name' => 'Elif Personel', 'email' => '  Elif@Example.COM ', 'password' => self::PASSWORD])
            ->assertRedirect(route('admin.staff.index'));

        $staff = User::where('email', 'elif@example.com')->firstOrFail();
        $this->assertSame('staff', $staff->role);
        $this->assertTrue(Hash::check(self::PASSWORD, $staff->password));
    }

    public function test_invalid_staff_data_is_rejected(): void
    {
        $admin = $this->makeUser('admin');
        $existing = $this->makeUser('patient');

        $this->actingAs($admin)->from(route('admin.staff.index'))
            ->post(route('admin.staff.store'), ['name' => 'X Y', 'email' => $existing->email, 'password' => self::PASSWORD])
            ->assertSessionHasErrors('email');

        $this->actingAs($admin)->from(route('admin.staff.index'))
            ->post(route('admin.staff.store'), ['name' => 'X Y', 'email' => 'yeni@example.com', 'password' => 'zayif'])
            ->assertSessionHasErrors('password');

        $this->assertSame(0, User::where('role', 'staff')->count());
    }

    public function test_only_admins_can_manage_staff(): void
    {
        $target = $this->makeUser('staff');

        foreach (['patient', 'doctor', 'staff'] as $role) {
            $this->actingAs($this->makeUser($role));
            $this->get(route('admin.staff.index'))->assertForbidden();
            $this->post(route('admin.staff.store'), ['name' => 'X Y', 'email' => 'x@example.com', 'password' => self::PASSWORD])->assertForbidden();
            $this->delete(route('admin.staff.destroy', $target))->assertForbidden();
        }

        $this->assertNotSoftDeleted('users', ['id' => $target->id]);
        $this->assertNull(User::where('email', 'x@example.com')->first());
    }

    public function test_an_admin_removes_staff_but_not_other_roles(): void
    {
        $admin = $this->makeUser('admin');
        $member = $this->makeUser('staff');
        $doctor = $this->makeUser('doctor');

        $this->actingAs($admin)->delete(route('admin.staff.destroy', $member))
            ->assertRedirect(route('admin.staff.index'));
        $this->assertSoftDeleted('users', ['id' => $member->id]);

        $this->actingAs($admin)->delete(route('admin.staff.destroy', $doctor))->assertNotFound();
        $this->assertNotSoftDeleted('users', ['id' => $doctor->id]);
    }

    public function test_staff_cannot_open_admin_doctor_or_patient_pages(): void
    {
        $this->actingAs($this->makeUser('staff'));

        $pages = [
            'admin.dashboard', 'admin.patients', 'admin.doctors', 'admin.appointments', 'admin.payments',
            'admin.trash', 'admin.audit-log.index', 'admin.time-offs.index', 'admin.staff.index',
            'doctor.calendar', 'doctor.records', 'doctor.profile.show', 'doctor.appointments',
            'patient.visits', 'appointments.book', 'medical-records', 'triage.create', 'patient.profile.show',
        ];

        foreach ($pages as $name) {
            $this->get(route($name))->assertForbidden();
        }
    }

    public function test_staff_land_on_their_own_home_and_guests_cannot_open_it(): void
    {
        $this->actingAs($this->makeUser('staff'))->get(route('dashboard'))->assertRedirect(route('staff.home'));

        auth()->logout();
        $this->get(route('staff.home'))->assertRedirect(route('login'));
    }

    public function test_the_staff_home_lists_only_todays_appointments(): void
    {
        $doctor = $this->makeDoctor($this->makeUser('doctor'));
        $today = $this->makePatient(User::factory()->create(['role' => 'patient', 'name' => 'Bugun Hastasi']));
        $later = $this->makePatient(User::factory()->create(['role' => 'patient', 'name' => 'Yarin Hastasi']));

        Appointment::create(['patient_id' => $today->id, 'doctor_id' => $doctor->id, 'scheduled_at' => now()->setTime(10, 0), 'status' => 'confirmed']);
        Appointment::create(['patient_id' => $later->id, 'doctor_id' => $doctor->id, 'scheduled_at' => now()->addDay()->setTime(10, 0), 'status' => 'confirmed']);

        $this->withSession(['locale' => 'tr'])->actingAs($this->makeUser('staff'))
            ->get(route('staff.home'))
            ->assertOk()
            ->assertSee('Bugun Hastasi')
            ->assertDontSee('Yarin Hastasi');
    }

    public function test_the_staff_home_shows_an_empty_state(): void
    {
        $this->withSession(['locale' => 'tr'])->actingAs($this->makeUser('staff'))
            ->get(route('staff.home'))
            ->assertOk()
            ->assertSee(__('staff.no_today'));
    }

    public function test_staff_cannot_delete_their_own_account_through_the_profile(): void
    {
        $staff = User::factory()->create(['role' => 'staff', 'password' => self::PASSWORD]);

        $this->actingAs($staff)->delete(route('profile.destroy'), ['password' => self::PASSWORD])->assertForbidden();

        $this->assertNotSoftDeleted('users', ['id' => $staff->id]);
    }

    public function test_every_language_has_the_staff_texts(): void
    {
        $expected = array_keys(require lang_path('tr/staff.php'));
        sort($expected);
        $this->assertNotEmpty($expected);

        foreach (self::LOCALES as $locale) {
            $texts = require lang_path($locale . '/staff.php');
            $found = array_keys($texts);
            sort($found);
            $this->assertSame($expected, $found, $locale);

            $nav = require lang_path($locale . '/nav.php');
            $this->assertNotSame('', trim((string) ($nav['staff'] ?? '')), "{$locale} nav.staff");
            $this->assertNotSame('', trim((string) ($nav['role_staff'] ?? '')), "{$locale} nav.role_staff");
        }
    }
}
