<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\AuditLog;
use App\Models\Invoice;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreatesClinicData;
use Tests\TestCase;

class AuditLogTest extends TestCase
{
    use CreatesClinicData, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        Storage::fake('local');
        Storage::fake('public');
        app()->setLocale('tr');
    }

    private function logs(string $subject, ?string $action = null)
    {
        return AuditLog::where('subject_type', $subject)
            ->when($action, fn ($query, $value) => $query->where('action', $value))
            ->orderBy('id')
            ->get();
    }

    public function test_a_web_booking_is_recorded_with_the_patient_as_actor(): void
    {
        $doctor = $this->makeDoctor($this->makeUser('doctor'));
        $patientUser = $this->makeUser('patient');
        $this->makePatient($patientUser);
        $slot = now()->next(Carbon::MONDAY)->startOfDay()->setTime(10, 0);

        $this->actingAs($patientUser)->post(route('appointments.store'), [
            'doctor_id' => $doctor->id,
            'scheduled_at' => $slot->format('Y-m-d\TH:i'),
        ])->assertRedirect(route('dashboard'));

        $appointment = Appointment::firstOrFail();
        $logs = $this->logs('appointment', 'created');

        $this->assertCount(1, $logs);
        $log = $logs->first();
        $this->assertSame($appointment->id, (int) $log->subject_id);
        $this->assertSame($patientUser->id, (int) $log->user_id);
        $this->assertSame('patient', $log->actor_role);
        $this->assertNotNull($log->ip);
    }

    public function test_status_changes_record_old_and_new_values_but_reminder_updates_are_ignored(): void
    {
        $docUser = $this->makeUser('doctor');
        $doctor = $this->makeDoctor($docUser);
        $patient = $this->makePatient($this->makeUser('patient'));
        $appointment = $this->makeAppointment($patient, $doctor, 'confirmed');

        $appointment->update(['reminder_sent' => true]);
        $this->assertCount(0, $this->logs('appointment', 'updated'));

        $this->travelTo($appointment->scheduled_at->copy()->addMinutes(5));
        $this->actingAs($docUser)->patch(route('appointments.updateStatus', $appointment), ['status' => 'completed'])
            ->assertRedirect(route('dashboard'));

        $logs = $this->logs('appointment', 'updated');
        $this->assertCount(1, $logs);
        $this->assertSame(['status' => ['confirmed', 'completed']], $logs->first()->changes);
        $this->assertSame($docUser->id, (int) $logs->first()->user_id);
        $this->assertSame('doctor', $logs->first()->actor_role);
    }

    public function test_clinical_records_are_recorded_with_the_doctor_as_actor(): void
    {
        $docUser = $this->makeUser('doctor');
        $doctor = $this->makeDoctor($docUser);
        $patient = $this->makePatient($this->makeUser('patient'));
        $appointment = $this->makeAppointment($patient, $doctor, 'completed');
        $this->actingAs($docUser);

        $this->post(route('prescriptions.store', $appointment), ['medicine_name' => ['Parol'], 'dosage' => ['Gunde 2']])->assertRedirect(route('dashboard'));
        $this->post(route('lab-results.store', $appointment), ['test_name' => 'EKG', 'result' => 'Normal', 'tested_at' => now()->toDateString()])->assertRedirect(route('dashboard'));
        $this->put(route('encounters.save', $appointment), ['chief_complaint' => 'x', 'diagnosis' => 'y'])->assertRedirect(route('dashboard'));

        foreach (['prescription', 'lab_result', 'encounter'] as $subject) {
            $logs = $this->logs($subject);
            $this->assertCount(1, $logs, $subject);
            $this->assertSame('created', $logs->first()->action, $subject);
            $this->assertSame($docUser->id, (int) $logs->first()->user_id, $subject);
        }
    }

    public function test_editing_an_examination_note_records_only_the_field_names(): void
    {
        $docUser = $this->makeUser('doctor');
        $doctor = $this->makeDoctor($docUser);
        $patient = $this->makePatient($this->makeUser('patient'));
        $appointment = $this->makeAppointment($patient, $doctor, 'completed');
        $this->actingAs($docUser);

        $this->put(route('encounters.save', $appointment), ['chief_complaint' => 'x', 'diagnosis' => 'y']);
        $this->put(route('encounters.save', $appointment), ['chief_complaint' => 'x', 'diagnosis' => 'z']);

        $logs = $this->logs('encounter', 'updated');
        $this->assertCount(1, $logs);
        $this->assertSame(['diagnosis' => true], $logs->first()->changes);
    }

    public function test_clinical_text_never_reaches_the_audit_log(): void
    {
        $docUser = $this->makeUser('doctor');
        $doctor = $this->makeDoctor($docUser);
        $patient = $this->makePatient($this->makeUser('patient'));
        $appointment = $this->makeAppointment($patient, $doctor, 'completed');
        $this->actingAs($docUser);

        $this->post(route('prescriptions.store', $appointment), ['medicine_name' => ['GizliIlac789'], 'dosage' => ['1']]);
        $this->put(route('encounters.save', $appointment), ['chief_complaint' => 'GizliSikayet456', 'diagnosis' => 'GizliTani123']);
        $this->put(route('encounters.save', $appointment), ['chief_complaint' => 'GizliSikayet456', 'diagnosis' => 'GizliTani999']);

        $this->assertGreaterThan(0, AuditLog::count());
        $dump = json_encode(AuditLog::all()->toArray(), JSON_UNESCAPED_UNICODE);

        foreach (['GizliIlac789', 'GizliSikayet456', 'GizliTani123', 'GizliTani999'] as $secret) {
            $this->assertStringNotContainsString($secret, $dump);
        }
    }

    public function test_a_payment_is_recorded_once_with_the_patient_as_actor(): void
    {
        $patientUser = $this->makeUser('patient');
        $patient = $this->makePatient($patientUser);
        $doctor = $this->makeDoctor($this->makeUser('doctor'));
        $appointment = $this->makeAppointment($patient, $doctor, 'completed');
        $invoice = Invoice::create(['appointment_id' => $appointment->id, 'amount' => 450, 'sgk_covered_amount' => 0, 'patient_payable_amount' => 450, 'status' => 'unpaid']);

        $url = route('payments.store', $invoice);
        $card = ['card_number' => '4242 4242 4242 4242', 'card_holder' => 'Test Kisi', 'expiry' => now()->addYears(2)->format('m/y'), 'cvv' => '123'];

        $this->actingAs($patientUser)->post($url, $card)->assertRedirect(route('patient.visits'));
        $this->post($url, $card)->assertRedirect(route('patient.visits'));

        $logs = $this->logs('invoice', 'updated');
        $this->assertCount(1, $logs);
        $this->assertSame(['status' => ['unpaid', 'paid']], $logs->first()->changes);
        $this->assertSame($patientUser->id, (int) $logs->first()->user_id);
    }

    public function test_admin_deletions_and_restores_are_recorded(): void
    {
        $admin = $this->makeUser('admin');
        $patientUser = $this->makeUser('patient');
        $patient = $this->makePatient($patientUser);

        $this->actingAs($admin)->delete(route('admin.patients.destroy', $patient))->assertRedirect(route('admin.patients'));

        foreach (['patient', 'user'] as $subject) {
            $logs = $this->logs($subject, 'deleted');
            $this->assertCount(1, $logs, $subject);
            $this->assertSame($admin->id, (int) $logs->first()->user_id, $subject);
            $this->assertSame('admin', $logs->first()->actor_role, $subject);
        }

        $this->patch(route('admin.patients.restore', $patient->id))->assertRedirect(route('admin.trash'));

        $this->assertCount(1, $this->logs('patient', 'restored'));
        $this->assertCount(1, $this->logs('user', 'restored'));
    }

    public function test_a_password_reset_by_an_admin_records_only_the_field_name(): void
    {
        $admin = $this->makeUser('admin');
        $doctorUser = $this->makeUser('doctor');
        $doctor = $this->makeDoctor($doctorUser);

        $this->actingAs($admin)->patch(route('admin.doctors.update', $doctor), [
            'name' => $doctorUser->name,
            'email' => $doctorUser->email,
            'specialty' => 'Kardiyoloji',
            'new_password' => 'Zx7Qm2Kp9Lw',
        ])->assertRedirect(route('admin.doctors'));

        $logs = $this->logs('user', 'updated');
        $this->assertCount(1, $logs);
        $this->assertSame(['password' => true], $logs->first()->changes);

        $dump = json_encode(AuditLog::all()->toArray());
        $this->assertStringNotContainsString('Zx7Qm2Kp9Lw', $dump);
        $this->assertStringNotContainsString('$2y$', $dump);
    }

    public function test_role_changes_record_old_and_new_values(): void
    {
        $user = $this->makeUser('patient');
        $user->update(['role' => 'admin']);

        $logs = $this->logs('user', 'updated');
        $this->assertCount(1, $logs);
        $this->assertSame(['role' => ['patient', 'admin']], $logs->first()->changes);
    }

    public function test_api_requests_are_recorded_with_the_token_owner(): void
    {
        $patientUser = $this->makeUser('patient');
        $patient = $this->makePatient($patientUser);
        $doctor = $this->makeDoctor($this->makeUser('doctor'));
        $appointment = $this->makeAppointment($patient, $doctor, 'confirmed');

        Sanctum::actingAs($patientUser);
        $this->patchJson("/api/appointments/{$appointment->id}", ['status' => 'cancelled'])->assertOk();

        $logs = $this->logs('appointment', 'updated');
        $this->assertCount(1, $logs);
        $this->assertSame($patientUser->id, (int) $logs->first()->user_id);
        $this->assertSame('patient', $logs->first()->actor_role);
        $this->assertSame(['status' => ['confirmed', 'cancelled']], $logs->first()->changes);
    }

    public function test_changes_without_a_signed_in_user_are_recorded_as_system(): void
    {
        $doctor = $this->makeDoctor($this->makeUser('doctor'));
        $patient = $this->makePatient($this->makeUser('patient'));
        $appointment = $this->makeAppointment($patient, $doctor, 'confirmed');

        $appointment->update(['status' => 'cancelled']);

        $log = $this->logs('appointment', 'updated')->first();
        $this->assertNotNull($log);
        $this->assertNull($log->user_id);
        $this->assertNull($log->actor_role);
    }

    public function test_audit_entries_cannot_be_changed_or_removed(): void
    {
        $log = AuditLog::create(['action' => 'created', 'subject_type' => 'appointment', 'subject_id' => 1]);

        foreach ([fn () => $log->update(['action' => 'deleted']), fn () => $log->delete()] as $attempt) {
            try {
                $attempt();
                $this->fail('Denetim kaydi degistirilebildi ya da silinebildi.');
            } catch (\LogicException) {
                $this->addToAssertionCount(1);
            }
        }

        $this->assertSame('created', $log->fresh()->action);
        $this->assertSame(1, AuditLog::count());
    }

    public function test_a_failing_audit_write_never_breaks_the_main_action(): void
    {
        Log::spy();
        AuditLog::creating(function () {
            throw new \RuntimeException('audit down');
        });

        $doctor = $this->makeDoctor($this->makeUser('doctor'));
        $patient = $this->makePatient($this->makeUser('patient'));
        $appointment = $this->makeAppointment($patient, $doctor, 'confirmed');

        $this->assertNotNull(Appointment::find($appointment->id));
        $this->assertSame(0, AuditLog::count());
        Log::shouldHaveReceived('error');
    }

    public function test_only_admins_can_open_the_audit_log_page(): void
    {
        $this->get(route('admin.audit-log.index'))->assertRedirect(route('login'));

        foreach (['patient', 'doctor'] as $role) {
            $this->actingAs($this->makeUser($role))->get(route('admin.audit-log.index'))->assertForbidden();
        }

        $this->actingAs($this->makeUser('admin'))->get(route('admin.audit-log.index'))->assertOk();
    }

    public function test_the_page_lists_entries_filters_and_paginates(): void
    {
        $admin = $this->makeUser('admin');

        for ($i = 1; $i <= 27; $i++) {
            AuditLog::create(['action' => 'created', 'subject_type' => 'appointment', 'subject_id' => $i]);
        }
        AuditLog::create(['action' => 'deleted', 'subject_type' => 'patient', 'subject_id' => 99]);
        AuditLog::create(['action' => 'updated', 'subject_type' => 'invoice', 'subject_id' => 5, 'changes' => ['status' => ['unpaid', 'paid']]]);

        $this->actingAs($admin);

        $this->get(route('admin.audit-log.index'))->assertOk()
            ->assertViewHas('logs', fn ($logs) => $logs->count() === 25 && $logs->total() === 29);
        $this->get(route('admin.audit-log.index', ['page' => 2]))
            ->assertViewHas('logs', fn ($logs) => $logs->count() === 4);
        $this->get(route('admin.audit-log.index', ['action' => 'deleted']))
            ->assertViewHas('logs', fn ($logs) => $logs->total() === 1);
        $this->get(route('admin.audit-log.index', ['subject' => 'appointment']))
            ->assertViewHas('logs', fn ($logs) => $logs->total() === 27);
        $this->get(route('admin.audit-log.index', ['action' => 'updated', 'subject' => 'invoice']))
            ->assertOk()
            ->assertSee('Durum: Ödenmedi → Ödendi');
    }

    public function test_details_are_shown_in_plain_language(): void
    {
        $rows = [
            [['status' => ['confirmed', 'cancelled']], 'Durum: Onaylandı → İptal Edildi'],
            [['scheduled_at' => ['2026-12-01 09:00:00', '2026-12-02 10:30:00']], 'Randevu saati: 01.12.2026 09:00 → 02.12.2026 10:30'],
            [['role' => 'staff'], 'Rol: Personel'],
            [['has_sgk' => ['0', '1']], 'SGK: Yok → Var'],
            [['password' => true], 'Şifre'],
            [['bilinmeyen_alan' => true], 'bilinmeyen_alan'],
        ];

        foreach ($rows as $i => [$changes]) {
            AuditLog::create(['action' => 'updated', 'subject_type' => 'user', 'subject_id' => $i + 1, 'changes' => $changes]);
        }

        $page = $this->actingAs($this->makeUser('admin'))->get(route('admin.audit-log.index'))->assertOk()->assertDontSee('confirmed →');

        foreach ($rows as [, $text]) {
            $page->assertSee($text);
        }
    }

    public function test_an_invalid_filter_is_rejected(): void
    {
        $this->actingAs($this->makeUser('admin'))
            ->get(route('admin.audit-log.index', ['action' => 'hack']))
            ->assertSessionHasErrors('action');
    }

    public function test_the_audit_translations_exist_in_every_language(): void
    {
        $keys = ['title', 'time', 'actor', 'role', 'action', 'record', 'details', 'none', 'system', 'filter', 'all_actions', 'all_records',
            'action_created', 'action_updated', 'action_deleted', 'action_restored',
            'subject_appointment', 'subject_prescription', 'subject_invoice', 'subject_lab_result', 'subject_encounter', 'subject_review', 'subject_user', 'subject_patient', 'subject_doctor', 'subject_time_off',
            'role_admin', 'role_doctor', 'role_patient'];
        $missing = [];

        foreach (['tr', 'en', 'de', 'fr', 'ru', 'ar', 'es', 'it', 'zh', 'ja'] as $locale) {
            foreach ($keys as $key) {
                if (! Lang::hasForLocale("audit.{$key}", $locale)) {
                    $missing[] = "{$locale}:{$key}";
                }
            }
        }

        $this->assertSame([], $missing, 'Eksik ceviri: ' . implode(', ', $missing));
    }

    public function test_the_admin_sidebar_links_to_the_audit_log(): void
    {
        $this->actingAs($this->makeUser('admin'))->get(route('admin.patients'))
            ->assertOk()
            ->assertSee(route('admin.audit-log.index'), false);
    }
}
