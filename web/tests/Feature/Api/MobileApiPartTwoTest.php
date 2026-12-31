<?php

namespace Tests\Feature\Api;

use App\Http\Middleware\ApiLocale;
use App\Mail\PaymentReceivedMail;
use App\Mail\TemporaryPasswordMail;
use App\Models\Appointment;
use App\Models\AuditLog;
use App\Models\Encounter;
use App\Models\Invoice;
use App\Models\LabResult;
use App\Models\Prescription;
use App\Models\TemporaryPassword;
use App\Models\User;
use App\Notifications\AppNotification;
use App\Support\TemporaryPasswords;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\PersonalAccessToken;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreatesClinicData;
use Tests\TestCase;

class MobileApiPartTwoTest extends TestCase
{
    use CreatesClinicData, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        Storage::fake('local');
        $this->withHeader('Accept-Language', 'tr');
    }

    private function patientUser(): User
    {
        $user = $this->makeUser('patient');
        $this->makePatient($user);

        return $user->fresh();
    }

    private function visit(User $patientUser, string $status = 'completed'): Appointment
    {
        return $this->makeAppointment($patientUser->patient, $this->makeDoctor($this->makeUser('doctor')), $status);
    }

    private function notify(User $user, string $name = 'Dr. Deneme'): void
    {
        $user->notify(new AppNotification('appointment_cancelled', ['name' => $name, 'date' => '01.01.2027 10:00'], '/dashboard'));
    }

    private function unpaidInvoice(User $patientUser, bool $sgk = false): Invoice
    {
        $patientUser->patient->forceFill(['has_sgk' => $sgk])->save();

        return Invoice::create([
            'appointment_id' => $this->visit($patientUser)->id,
            'amount' => 450,
            'sgk_covered_amount' => 0,
            'patient_payable_amount' => 450,
            'status' => 'unpaid',
        ]);
    }

    private function card(array $override = []): array
    {
        return array_merge([
            'card_number' => '4242 4242 4242 4242',
            'card_holder' => 'Test Kisi',
            'expiry' => now()->addYears(2)->format('m/y'),
            'cvv' => '123',
        ], $override);
    }

    public function test_the_new_endpoints_require_a_token(): void
    {
        foreach ([
            ['getJson', '/api/notifications'],
            ['postJson', '/api/notifications/read-all'],
            ['getJson', '/api/medical-records'],
            ['postJson', '/api/invoices/1/payment'],
            ['getJson', '/api/invoices/1/pdf'],
            ['getJson', '/api/prescriptions/1/pdf'],
            ['getJson', '/api/lab-results/1/file'],
            ['postJson', '/api/password/change'],
        ] as [$method, $url]) {
            $this->{$method}($url)->assertStatus(401);
        }
    }

    public function test_notifications_are_listed_translated_with_the_unread_count(): void
    {
        $user = $this->patientUser();
        $this->notify($user, 'Dr. Bir');
        $this->notify($user, 'Dr. Iki');
        $user->notifications()->first()->markAsRead();

        Sanctum::actingAs($user);
        $response = $this->getJson('/api/notifications')->assertOk();

        $this->assertSame(1, $response->json('unread_count'));
        $this->assertCount(2, $response->json('data'));

        $turkish = implode(' ', array_column($response->json('data'), 'message'));
        $german = implode(' ', array_column($this->withHeader('Accept-Language', 'de')->getJson('/api/notifications')->json('data'), 'message'));

        foreach (['Dr. Bir', 'Dr. Iki'] as $name) {
            $this->assertStringContainsString(trans('notifications.appointment_cancelled', ['name' => $name, 'date' => '01.01.2027 10:00'], 'tr'), $turkish);
            $this->assertStringContainsString(trans('notifications.appointment_cancelled', ['name' => $name, 'date' => '01.01.2027 10:00'], 'de'), $german);
        }
    }

    public function test_a_notification_can_be_marked_read_and_all_can_be_cleared(): void
    {
        $user = $this->patientUser();

        for ($i = 0; $i < 3; $i++) {
            $this->notify($user);
        }

        Sanctum::actingAs($user);
        $id = $user->notifications()->firstOrFail()->id;

        $this->postJson("/api/notifications/{$id}/read")->assertOk()->assertJsonPath('unread_count', 2);
        $this->postJson('/api/notifications/read-all')->assertOk()->assertJsonPath('unread_count', 0);

        $this->assertSame(0, $user->unreadNotifications()->count());
    }

    public function test_someone_elses_notification_cannot_be_touched(): void
    {
        $owner = $this->patientUser();
        $other = $this->patientUser();
        $this->notify($owner);
        $id = $owner->notifications()->firstOrFail()->id;

        Sanctum::actingAs($other);
        $this->postJson("/api/notifications/{$id}/read")->assertStatus(404);

        $this->assertSame(1, $owner->unreadNotifications()->count());
    }

    public function test_the_notification_list_is_paginated(): void
    {
        $user = $this->patientUser();

        for ($i = 0; $i < 25; $i++) {
            $this->notify($user);
        }

        Sanctum::actingAs($user);

        $first = $this->getJson('/api/notifications')->assertOk();
        $this->assertCount(20, $first->json('data'));
        $this->assertSame(2, $first->json('last_page'));
        $this->assertCount(5, $this->getJson('/api/notifications?page=2')->json('data'));
    }

    public function test_a_patient_gets_only_their_own_records_in_a_clean_shape(): void
    {
        $mine = $this->patientUser();
        $other = $this->patientUser();
        $doctor = $this->makeDoctor(User::factory()->create(['role' => 'doctor', 'name' => 'Dr. Kayit', 'email' => 'dr.kayit@example.com']), 'Kardiyoloji');
        $mineAppointment = $this->makeAppointment($mine->patient, $doctor, 'completed');
        $otherAppointment = $this->makeAppointment($other->patient, $doctor, 'completed');

        Encounter::unguarded(fn () => Encounter::create(['appointment_id' => $mineAppointment->id, 'patient_id' => $mine->patient->id, 'doctor_id' => $doctor->id, 'chief_complaint' => 'Benim sikayetim', 'diagnosis' => 'Benim tanim']));
        Encounter::unguarded(fn () => Encounter::create(['appointment_id' => $otherAppointment->id, 'patient_id' => $other->patient->id, 'doctor_id' => $doctor->id, 'chief_complaint' => 'Baskasinin sikayeti', 'diagnosis' => 'Baskasinin tanisi']));

        $prescription = Prescription::create(['appointment_id' => $mineAppointment->id, 'notes' => 'Not']);
        $prescription->items()->create(['medicine_name' => 'Parol', 'dosage' => 'Gunde 2']);
        $secret = Prescription::create(['appointment_id' => $otherAppointment->id]);
        $secret->items()->create(['medicine_name' => 'GizliIlac', 'dosage' => '1']);

        LabResult::create(['patient_id' => $mine->patient->id, 'doctor_id' => $doctor->id, 'appointment_id' => $mineAppointment->id, 'test_name' => 'EKG', 'result' => 'Normal', 'tested_at' => now()->toDateString()]);
        LabResult::create(['patient_id' => $other->patient->id, 'doctor_id' => $doctor->id, 'appointment_id' => $otherAppointment->id, 'test_name' => 'GizliTetkik', 'result' => 'x', 'tested_at' => now()->toDateString()]);

        Invoice::create(['appointment_id' => $mineAppointment->id, 'amount' => 450, 'sgk_covered_amount' => 0, 'patient_payable_amount' => 450, 'status' => 'unpaid']);
        Invoice::create(['appointment_id' => $otherAppointment->id, 'amount' => 999, 'sgk_covered_amount' => 0, 'patient_payable_amount' => 999, 'status' => 'unpaid']);

        Sanctum::actingAs($mine);
        $json = $this->getJson('/api/medical-records')->assertOk();

        foreach (['encounters', 'prescriptions', 'lab_results', 'invoices'] as $section) {
            $this->assertCount(1, $json->json($section), $section);
        }

        $this->assertSame('Benim tanim', $json->json('encounters.0.diagnosis'));
        $this->assertSame('Dr. Kayit', $json->json('encounters.0.doctor_name'));
        $this->assertSame(trans('specialties.Kardiyoloji', [], 'tr'), $json->json('encounters.0.specialty_label'));
        $this->assertSame('Parol', $json->json('prescriptions.0.items.0.medicine_name'));
        $this->assertStringEndsWith("/api/prescriptions/{$prescription->id}/pdf", $json->json('prescriptions.0.pdf_url'));
        $this->assertSame('EKG', $json->json('lab_results.0.test_name'));
        $this->assertFalse($json->json('lab_results.0.has_file'));
        $this->assertTrue($json->json('invoices.0.can_pay'));
        $this->assertSame(450.0, (float) $json->json('invoices.0.amount'));

        $dump = json_encode($json->json());

        foreach (['Baskasinin', 'GizliIlac', 'GizliTetkik', 'dr.kayit@example.com'] as $leak) {
            $this->assertStringNotContainsString($leak, $dump);
        }
    }

    public function test_other_roles_and_patients_without_a_profile_get_clear_errors(): void
    {
        Sanctum::actingAs($this->makeUser('admin'));
        $this->getJson('/api/medical-records')->assertStatus(403);

        Sanctum::actingAs($this->makeUser('doctor'));
        $this->getJson('/api/medical-records')->assertStatus(403);

        Sanctum::actingAs($this->makeUser('patient'));
        $this->getJson('/api/medical-records')->assertStatus(422);
    }

    public function test_the_owner_downloads_the_pdfs_and_the_lab_file(): void
    {
        $mine = $this->patientUser();
        $appointment = $this->visit($mine);

        $prescription = Prescription::create(['appointment_id' => $appointment->id]);
        $prescription->items()->create(['medicine_name' => 'Parol', 'dosage' => 'Gunde 2']);
        $invoice = Invoice::create(['appointment_id' => $appointment->id, 'amount' => 450, 'sgk_covered_amount' => 0, 'patient_payable_amount' => 450, 'status' => 'unpaid']);

        Storage::disk('local')->put('lab-reports/rapor.pdf', 'PDF-ICERIK');
        $lab = LabResult::create(['patient_id' => $mine->patient->id, 'doctor_id' => $appointment->doctor_id, 'appointment_id' => $appointment->id, 'test_name' => 'MR', 'result' => 'Normal', 'tested_at' => now()->toDateString()]);
        $lab->forceFill(['file_path' => 'lab-reports/rapor.pdf', 'file_original_name' => 'rapor.pdf'])->save();

        Sanctum::actingAs($mine);

        foreach (["/api/prescriptions/{$prescription->id}/pdf", "/api/invoices/{$invoice->id}/pdf"] as $url) {
            $response = $this->get($url)->assertOk();

            $this->assertStringContainsString('application/pdf', (string) $response->headers->get('content-type'), $url);
            $this->assertStringStartsWith('%PDF', (string) $response->getContent(), $url);
        }

        $this->assertSame('PDF-ICERIK', $this->get("/api/lab-results/{$lab->id}/file")->assertOk()->streamedContent());
    }

    public function test_other_patients_cannot_download_them(): void
    {
        $mine = $this->patientUser();
        $appointment = $this->visit($mine);

        $prescription = Prescription::create(['appointment_id' => $appointment->id]);
        $prescription->items()->create(['medicine_name' => 'Parol', 'dosage' => 'Gunde 2']);
        $invoice = Invoice::create(['appointment_id' => $appointment->id, 'amount' => 450, 'sgk_covered_amount' => 0, 'patient_payable_amount' => 450, 'status' => 'unpaid']);

        Storage::disk('local')->put('lab-reports/rapor.pdf', 'PDF-ICERIK');
        $lab = LabResult::create(['patient_id' => $mine->patient->id, 'doctor_id' => $appointment->doctor_id, 'appointment_id' => $appointment->id, 'test_name' => 'MR', 'result' => 'Normal', 'tested_at' => now()->toDateString()]);
        $lab->forceFill(['file_path' => 'lab-reports/rapor.pdf', 'file_original_name' => 'rapor.pdf'])->save();

        Sanctum::actingAs($this->patientUser());

        $this->get("/api/prescriptions/{$prescription->id}/pdf")->assertForbidden();
        $this->get("/api/invoices/{$invoice->id}/pdf")->assertForbidden();
        $this->get("/api/lab-results/{$lab->id}/file")->assertForbidden();
    }

    public function test_the_invoice_list_hides_the_doctors_email_and_adds_helpers(): void
    {
        $mine = $this->patientUser();
        $doctor = $this->makeDoctor(User::factory()->create(['role' => 'doctor', 'name' => 'Dr. Fatura', 'email' => 'dr.fatura@example.com']));
        $appointment = $this->makeAppointment($mine->patient, $doctor, 'completed');
        $invoice = Invoice::create(['appointment_id' => $appointment->id, 'amount' => 450, 'sgk_covered_amount' => 0, 'patient_payable_amount' => 450, 'status' => 'unpaid']);

        Sanctum::actingAs($mine);
        $response = $this->getJson('/api/invoices')->assertOk();

        $this->assertTrue($response->json('0.can_pay'));
        $this->assertStringEndsWith("/api/invoices/{$invoice->id}/pdf", $response->json('0.pdf_url'));
        $this->assertSame('Dr. Fatura', $response->json('0.appointment.doctor.user.name'));
        $this->assertStringNotContainsString('dr.fatura@example.com', json_encode($response->json()));
    }

    public function test_a_valid_card_pays_the_invoice_once_and_never_stores_the_number(): void
    {
        $user = $this->patientUser();
        $invoice = $this->unpaidInvoice($user, true);

        Sanctum::actingAs($user);
        $this->postJson("/api/invoices/{$invoice->id}/payment", $this->card())
            ->assertOk()
            ->assertJsonPath('status', 'paid')
            ->assertJsonPath('card_last_four', '4242');

        $paid = $invoice->fresh();
        $this->assertSame('paid', $paid->status);
        $this->assertNotNull($paid->paid_at);
        $this->assertSame(315.0, (float) $paid->sgk_covered_amount);
        $this->assertSame(135.0, (float) $paid->patient_payable_amount);
        $this->assertStringNotContainsString('4242424242424242', json_encode($paid->toArray()));

        Mail::assertQueued(PaymentReceivedMail::class, 1);

        $log = AuditLog::where('subject_type', 'invoice')->where('action', 'updated')->latest('id')->firstOrFail();
        $this->assertSame($user->id, (int) $log->user_id);
        $this->assertSame(['status' => ['unpaid', 'paid']], $log->changes);
    }

    public function test_invalid_card_details_are_rejected(): void
    {
        $user = $this->patientUser();
        $invoice = $this->unpaidInvoice($user);
        Sanctum::actingAs($user);

        $this->postJson("/api/invoices/{$invoice->id}/payment", $this->card(['card_number' => '1234 5678 1234 5678']))->assertStatus(422)->assertJsonValidationErrors('card_number');
        $this->postJson("/api/invoices/{$invoice->id}/payment", $this->card(['expiry' => '01/20']))->assertStatus(422)->assertJsonValidationErrors('expiry');
        $this->postJson("/api/invoices/{$invoice->id}/payment", $this->card(['cvv' => '12']))->assertStatus(422)->assertJsonValidationErrors('cvv');
        $this->postJson("/api/invoices/{$invoice->id}/payment", [])->assertStatus(422);

        $this->assertSame('unpaid', $invoice->fresh()->status);
        Mail::assertNothingQueued();
    }

    public function test_only_the_owner_can_pay(): void
    {
        $owner = $this->patientUser();
        $invoice = $this->unpaidInvoice($owner);

        foreach ([$this->patientUser(), $this->makeUser('doctor'), $this->makeUser('admin')] as $intruder) {
            Sanctum::actingAs($intruder);
            $this->postJson("/api/invoices/{$invoice->id}/payment", $this->card())->assertStatus(403);
        }

        $this->assertSame('unpaid', $invoice->fresh()->status);
    }

    public function test_paying_twice_is_refused(): void
    {
        $user = $this->patientUser();
        $invoice = $this->unpaidInvoice($user);
        Sanctum::actingAs($user);

        $this->postJson("/api/invoices/{$invoice->id}/payment", $this->card())->assertOk();
        $this->postJson("/api/invoices/{$invoice->id}/payment", $this->card())->assertStatus(409);

        Mail::assertQueued(PaymentReceivedMail::class, 1);
    }

    public function test_forgot_password_answers_the_same_for_known_and_unknown_addresses(): void
    {
        $user = User::factory()->create(['role' => 'patient', 'password' => Hash::make('EskiParola7x')]);
        $expected = trans('auth.temp_sent', [], 'tr');

        $this->postJson('/api/password/forgot', ['email' => $user->email])->assertOk()->assertJsonPath('message', $expected);
        $this->postJson('/api/password/forgot', ['email' => 'kimse@example.com'])->assertOk()->assertJsonPath('message', $expected);
        $this->postJson('/api/password/forgot', ['email' => 'gecersiz'])->assertStatus(422);

        Mail::assertSent(TemporaryPasswordMail::class, 1);
    }

    public function test_forgot_password_is_rate_limited(): void
    {
        for ($i = 0; $i < 3; $i++) {
            $this->postJson('/api/password/forgot', ['email' => 'kimse@example.com'])->assertOk();
        }

        $this->postJson('/api/password/forgot', ['email' => 'kimse@example.com'])->assertStatus(429);
    }

    public function test_the_temporary_password_logs_in_and_asks_for_a_change(): void
    {
        $user = User::factory()->create(['role' => 'patient', 'password' => Hash::make('EskiParola7x')]);

        $this->postJson('/api/password/forgot', ['email' => $user->email])->assertOk();
        $temporary = Mail::sent(TemporaryPasswordMail::class)->last()->password;

        $this->postJson('/api/login', ['email' => $user->email, 'password' => 'EskiParola7x'])
            ->assertOk()->assertJsonPath('must_change_password', false);

        $this->postJson('/api/login', ['email' => $user->email, 'password' => $temporary])
            ->assertOk()->assertJsonPath('must_change_password', true)->assertJsonStructure(['token', 'user']);

        $this->postJson('/api/login', ['email' => $user->email, 'password' => 'EskiParola7x'])->assertStatus(401);
        $this->postJson('/api/login', ['email' => $user->email, 'password' => $temporary])->assertOk();
    }

    public function test_changing_the_password_checks_the_current_one_the_rules_and_revokes_other_tokens(): void
    {
        $user = User::factory()->create(['role' => 'patient', 'password' => Hash::make('EskiParola7x')]);
        TemporaryPasswords::issue($user);

        $tokenA = $user->createToken('a')->plainTextToken;
        $tokenB = $user->createToken('b')->plainTextToken;
        $change = fn (array $payload) => $this->withToken($tokenA)->postJson('/api/password/change', $payload);

        $change(['current_password' => 'yanlis', 'password' => 'YeniParola8x', 'password_confirmation' => 'YeniParola8x'])
            ->assertStatus(422)->assertJsonValidationErrors('current_password');
        $change(['current_password' => 'EskiParola7x', 'password' => 'abc', 'password_confirmation' => 'abc'])
            ->assertStatus(422)->assertJsonValidationErrors('password');
        $change(['current_password' => 'EskiParola7x', 'password' => 'YeniParola8x', 'password_confirmation' => 'Baska1Parola'])
            ->assertStatus(422)->assertJsonValidationErrors('password');

        $this->assertTrue(Hash::check('EskiParola7x', $user->fresh()->password));

        $change(['current_password' => 'EskiParola7x', 'password' => 'YeniParola8x', 'password_confirmation' => 'YeniParola8x'])
            ->assertOk()->assertJsonPath('updated', true);

        $this->assertTrue(Hash::check('YeniParola8x', $user->fresh()->password));
        $this->assertSame(0, TemporaryPassword::where('user_id', $user->id)->count());
        $this->assertNull(PersonalAccessToken::findToken($tokenB));
        $this->assertNotNull(PersonalAccessToken::findToken($tokenA));
    }

    public function test_the_mobile_language_files_are_exported(): void
    {
        $dir = sys_get_temp_dir() . '/hd-l10n-' . uniqid();

        $this->artisan('mobile:export-lang', ['--to' => $dir])->assertSuccessful();

        foreach (ApiLocale::SUPPORTED as $locale) {
            $file = "{$dir}/{$locale}.json";
            $this->assertFileExists($file, $locale);

            $json = json_decode(file_get_contents($file), true, 512, JSON_THROW_ON_ERROR);

            $this->assertSame(trans('nav.panel', [], $locale), $json['nav.panel'], $locale);
            $this->assertSame(trans('specialties.Kardiyoloji', [], $locale), $json['specialties.Kardiyoloji'], $locale);
            $this->assertArrayHasKey('notifications.appointment_new', $json, $locale);
            $this->assertArrayNotHasKey('admin.panel_title', $json, $locale);
        }

        $turkish = json_decode(file_get_contents("{$dir}/tr.json"), true);

        $this->assertStringContainsString(':name', $turkish['notifications.appointment_new']);
        $this->assertArrayHasKey('legal.privacy_sections.0.title', $turkish);
        $this->assertStringContainsString('ğ', file_get_contents("{$dir}/tr.json"));

        File::deleteDirectory($dir);
    }
}
