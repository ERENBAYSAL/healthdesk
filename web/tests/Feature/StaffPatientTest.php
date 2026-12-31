<?php

namespace Tests\Feature;

use App\Mail\TemporaryPasswordMail;
use App\Models\AuditLog;
use App\Models\Patient;
use App\Models\TemporaryPassword;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\Concerns\CreatesClinicData;
use Tests\TestCase;

class StaffPatientTest extends TestCase
{
    use CreatesClinicData, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        app()->setLocale('tr');
    }

    private function staff(): User
    {
        return $this->makeUser('staff');
    }

    private function payload(array $override = []): array
    {
        return array_merge([
            'name' => 'Ayse Hasta',
            'email' => 'ayse.hasta@example.com',
            'tc_no' => '12345678901',
            'birth_date' => '1990-05-20',
            'phone' => '05551112233',
        ], $override);
    }

    public function test_staff_can_list_and_search_patients(): void
    {
        $this->makePatient(User::factory()->create(['role' => 'patient', 'name' => 'Aranan Kisi']));
        $other = $this->makePatient(User::factory()->create(['role' => 'patient', 'name' => 'Baska Kisi']));
        $staff = $this->staff();

        $this->withSession(['locale' => 'tr'])->actingAs($staff)
            ->get(route('staff.patients.index'))
            ->assertOk()->assertSee('Aranan Kisi')->assertSee('Baska Kisi');

        $this->withSession(['locale' => 'tr'])->actingAs($staff)
            ->get(route('staff.patients.index', ['search' => 'Aranan']))
            ->assertOk()->assertSee('Aranan Kisi')->assertDontSee('Baska Kisi');

        $this->withSession(['locale' => 'tr'])->actingAs($staff)
            ->get(route('staff.patients.index', ['search' => $other->tc_no]))
            ->assertOk()->assertSee('Baska Kisi')->assertDontSee('Aranan Kisi');
    }

    public function test_staff_create_a_patient_who_gets_a_temporary_password(): void
    {
        $staff = $this->staff();

        $this->actingAs($staff)->post(route('staff.patients.store'), $this->payload())
            ->assertRedirect(route('staff.patients.index'));

        $user = User::where('email', 'ayse.hasta@example.com')->firstOrFail();
        $this->assertSame('patient', $user->role);

        $patient = Patient::where('user_id', $user->id)->firstOrFail();
        $this->assertSame('12345678901', $patient->tc_no);
        $this->assertFalse((bool) $patient->has_sgk);

        $record = TemporaryPassword::where('user_id', $user->id)->firstOrFail();
        $this->assertTrue($record->expires_at->isFuture());

        $mails = Mail::sent(TemporaryPasswordMail::class)->merge(Mail::queued(TemporaryPasswordMail::class));
        $this->assertSame(1, $mails->filter(fn ($mail) => $mail->hasTo('ayse.hasta@example.com'))->count());

        $log = AuditLog::where('subject_type', 'patient')->where('action', 'created')->where('subject_id', $patient->id)->first();
        $this->assertNotNull($log);
        $this->assertSame('staff', $log->actor_role);
        $this->assertSame($staff->id, (int) $log->user_id);
    }

    public function test_duplicate_tc_or_email_is_rejected(): void
    {
        $existingUser = User::factory()->create(['role' => 'patient']);
        $existing = $this->makePatient($existingUser);
        $staff = $this->staff();

        $this->actingAs($staff)->from(route('staff.patients.index'))
            ->post(route('staff.patients.store'), $this->payload(['tc_no' => $existing->tc_no]))
            ->assertSessionHasErrors('tc_no');

        $this->actingAs($staff)->from(route('staff.patients.index'))
            ->post(route('staff.patients.store'), $this->payload(['email' => $existingUser->email]))
            ->assertSessionHasErrors('email');

        $this->actingAs($staff)->from(route('staff.patients.index'))
            ->post(route('staff.patients.store'), $this->payload(['tc_no' => '123']))
            ->assertSessionHasErrors('tc_no');

        $this->assertSame(1, Patient::count());
        $this->assertNull(User::where('email', 'ayse.hasta@example.com')->first());
    }

    public function test_staff_update_basic_fields_and_the_sgk_flag(): void
    {
        $user = User::factory()->create(['role' => 'patient', 'name' => 'Eski Ad']);
        $patient = $this->makePatient($user);
        $staff = $this->staff();

        $this->actingAs($staff)->patch(route('staff.patients.update', $patient), [
            'name' => 'Yeni Ad', 'tc_no' => '12345678901', 'birth_date' => '1985-02-03', 'phone' => '05550001122', 'has_sgk' => '1',
        ])->assertRedirect(route('staff.patients.index'));

        $patient->refresh();
        $this->assertSame('Yeni Ad', $user->fresh()->name);
        $this->assertSame('12345678901', $patient->tc_no);
        $this->assertSame('05550001122', $patient->phone);
        $this->assertTrue((bool) $patient->has_sgk);

        $log = AuditLog::where('subject_type', 'patient')->where('action', 'updated')->where('subject_id', $patient->id)->latest('id')->first();
        $this->assertNotNull($log);
        $this->assertSame('staff', $log->actor_role);
        $this->assertSame(['0', '1'], $log->changes['has_sgk']);

        $this->actingAs($staff)->patch(route('staff.patients.update', $patient), [
            'name' => 'Yeni Ad', 'tc_no' => '12345678901', 'birth_date' => '1985-02-03', 'phone' => '05550001122',
        ])->assertRedirect(route('staff.patients.index'));

        $this->assertFalse((bool) $patient->fresh()->has_sgk);

        $second = AuditLog::where('subject_type', 'patient')->where('action', 'updated')->where('subject_id', $patient->id)->latest('id')->first();
        $this->assertSame(['1', '0'], $second->changes['has_sgk']);
    }

    public function test_staff_cannot_change_the_email_or_password_of_a_patient(): void
    {
        $user = User::factory()->create(['role' => 'patient', 'email' => 'sabit@example.com']);
        $patient = $this->makePatient($user);
        $hash = $user->fresh()->password;

        $this->actingAs($this->staff())->patch(route('staff.patients.update', $patient), [
            'name' => 'Ad Soyad', 'tc_no' => $patient->tc_no, 'birth_date' => '1990-01-01', 'phone' => '05550000000',
            'email' => 'ele.gecirme@example.com', 'password' => 'Zx7Qm2Kp9Lw', 'new_password' => 'Zx7Qm2Kp9Lw',
        ])->assertRedirect();

        $fresh = $user->fresh();
        $this->assertSame('sabit@example.com', $fresh->email);
        $this->assertSame($hash, $fresh->password);
    }

    public function test_only_staff_can_use_the_staff_patient_pages(): void
    {
        $patient = $this->makePatient(User::factory()->create(['role' => 'patient']));
        $update = ['name' => 'X Y', 'tc_no' => '12345678901', 'birth_date' => '1990-01-01', 'phone' => '0555'];

        foreach (['patient', 'doctor', 'admin'] as $role) {
            $this->actingAs($this->makeUser($role));
            $this->get(route('staff.patients.index'))->assertForbidden();
            $this->post(route('staff.patients.store'), $this->payload())->assertForbidden();
            $this->patch(route('staff.patients.update', $patient), $update)->assertForbidden();
        }

        $this->assertNull(User::where('email', 'ayse.hasta@example.com')->first());
        $this->assertNotSame('X Y', $patient->user->fresh()->name);

        auth()->logout();
        $this->get(route('staff.patients.index'))->assertRedirect(route('login'));
    }

    public function test_every_language_has_the_temporary_password_hint(): void
    {
        foreach (['tr', 'en', 'de', 'fr', 'ru', 'ar', 'es', 'it', 'zh', 'ja'] as $locale) {
            $texts = require lang_path($locale . '/staff.php');
            $this->assertNotSame('', trim((string) ($texts['temp_password_hint'] ?? '')), $locale);
        }
    }
}
